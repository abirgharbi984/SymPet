<?php

namespace App\Entity;

use App\Enum\StatutPaiement;
use App\Repository\PaiementRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PaiementRepository::class)]
class Paiement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'float')]
    private float $montant = 0.0;

    #[ORM\Column(length: 10)]
    private string $devise = 'DT';

    #[ORM\Column(enumType: StatutPaiement::class)]
    private StatutPaiement $statut = StatutPaiement::EN_ATTENTE;

    // ── PayPal ────────────────────────────────────────────────────────────
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $paypalOrderId = null;

    #[ORM\Column]
    private \DateTime $createdAt;

    #[ORM\OneToOne(inversedBy: 'paiement', targetEntity: Commande::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Commande $commande = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    public function confirmerPaiement(): void { $this->statut = StatutPaiement::PAYE; }
    public function rembourser(): void        { $this->statut = StatutPaiement::REMBOURSE; }

    public function getId(): ?int                        { return $this->id; }
    public function getMontant(): float                  { return $this->montant; }
    public function setMontant(float $m): static         { $this->montant = $m; return $this; }
    public function getDevise(): string                  { return $this->devise; }
    public function setDevise(string $d): static         { $this->devise = $d; return $this; }
    public function getStatut(): StatutPaiement          { return $this->statut; }
    public function setStatut(StatutPaiement $s): static { $this->statut = $s; return $this; }
    public function getPaypalOrderId(): ?string          { return $this->paypalOrderId; }
    public function setPaypalOrderId(?string $p): static { $this->paypalOrderId = $p; return $this; }
    public function getCreatedAt(): \DateTime            { return $this->createdAt; }
    public function getCommande(): ?Commande             { return $this->commande; }
    public function setCommande(?Commande $c): static    { $this->commande = $c; return $this; }
}