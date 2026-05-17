<?php

namespace App\Entity;

use App\Enum\ModePaiement;
use App\Enum\StatutCommande;
use App\Enum\StatutPaiement;
use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
class Commande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private ?string $reference = null;

    #[ORM\Column(enumType: StatutCommande::class)]
    private StatutCommande $statut = StatutCommande::EN_ATTENTE;

    #[ORM\Column(enumType: ModePaiement::class, nullable: true)]
    private ?ModePaiement $modePaiement = null;

    #[ORM\Column(enumType: StatutPaiement::class)]
    private StatutPaiement $paiementStatut = StatutPaiement::EN_ATTENTE;

    // ── PayPal ────────────────────────────────────────────────────────────
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $paypalOrderId = null;  // ← remplacé stripeSessionId

    /** Token unique envoyé par email pour confirmer la commande */
    #[ORM\Column(length: 64, nullable: true, unique: true)]
    private ?string $confirmationToken = null;

    /** La commande a-t-elle été confirmée via le lien email ? */
    #[ORM\Column]
    private bool $confirmeParEmail = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $adresseLivraison = null;

    #[ORM\Column(type: 'float')]
    private float $total = 0.0;

    #[ORM\Column]
    private \DateTime $createdAt;

    #[ORM\Column]
    private \DateTime $updatedAt;

    #[ORM\ManyToOne(inversedBy: 'commandes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\OneToMany(mappedBy: 'commande', targetEntity: LigneCommande::class, cascade: ['persist', 'remove'])]
    private Collection $lignes;

    #[ORM\OneToOne(mappedBy: 'commande', targetEntity: Paiement::class, cascade: ['persist', 'remove'])]
    private ?Paiement $paiement = null;

    public function __construct()
    {
        $this->lignes    = new ArrayCollection();
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
        $this->reference = $this->genererReference();
    }

    public function calculerTotal(): float
    {
        $total = 0.0;
        foreach ($this->lignes as $ligne) {
            $total += $ligne->getSousTotal();
        }
        $this->total = $total;
        return $this->total;
    }

    public function valider(): void
    {
        $this->statut    = StatutCommande::EN_COURS;
        $this->updatedAt = new \DateTime();
    }

    public function genererReference(): string
    {
        return 'CMD-' . strtoupper(substr(uniqid('', true), -8));
    }

    public function getLignes(): Collection { return $this->lignes; }

    public function addLigne(LigneCommande $l): static
    {
        if (!$this->lignes->contains($l)) {
            $this->lignes->add($l);
            $l->setCommande($this);
        }
        return $this;
    }

    public function removeLigne(LigneCommande $l): static
    {
        if ($this->lignes->removeElement($l)) {
            if ($l->getCommande() === $this) $l->setCommande(null);
        }
        return $this;
    }

    public function getId(): ?int                             { return $this->id; }
    public function getReference(): ?string                  { return $this->reference; }
    public function setReference(string $r): static          { $this->reference = $r; return $this; }
    public function getStatut(): StatutCommande              { return $this->statut; }
    public function setStatut(StatutCommande $s): static     { $this->statut = $s; $this->updatedAt = new \DateTime(); return $this; }
    public function getModePaiement(): ?ModePaiement         { return $this->modePaiement; }
    public function setModePaiement(?ModePaiement $m): static { $this->modePaiement = $m; return $this; }
    public function getPaiementStatut(): StatutPaiement      { return $this->paiementStatut; }
    public function setPaiementStatut(StatutPaiement $s): static { $this->paiementStatut = $s; return $this; }
    public function getPaypalOrderId(): ?string              { return $this->paypalOrderId; }
    public function setPaypalOrderId(?string $p): static     { $this->paypalOrderId = $p; return $this; }
    public function getConfirmationToken(): ?string          { return $this->confirmationToken; }
    public function setConfirmationToken(?string $t): static { $this->confirmationToken = $t; return $this; }
    public function isConfirmeParEmail(): bool               { return $this->confirmeParEmail; }
    public function setConfirmeParEmail(bool $v): static     { $this->confirmeParEmail = $v; return $this; }
    public function getAdresseLivraison(): ?string           { return $this->adresseLivraison; }
    public function setAdresseLivraison(?string $a): static  { $this->adresseLivraison = $a; return $this; }
    public function getTotal(): float                        { return $this->total; }
    public function setTotal(float $t): static               { $this->total = $t; return $this; }
    public function getCreatedAt(): \DateTime                { return $this->createdAt; }
    public function getUpdatedAt(): \DateTime                { return $this->updatedAt; }
    public function getUser(): ?User                         { return $this->user; }
    public function setUser(?User $u): static                { $this->user = $u; return $this; }
    public function getPaiement(): ?Paiement                 { return $this->paiement; }
    public function setPaiement(?Paiement $p): static        { $this->paiement = $p; return $this; }
}