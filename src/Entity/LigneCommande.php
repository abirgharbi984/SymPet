<?php

namespace App\Entity;

use App\Repository\LigneCommandeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LigneCommandeRepository::class)]
class LigneCommande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Commande $commande = null;

    #[ORM\Column]
    private int $quantite = 1;

    #[ORM\Column(type: 'float')]
    private float $prixUnitaire = 0.0;

    #[ORM\Column(length: 255)]
    private string $nomProduit = '';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Produit $produit = null;

    public function getSousTotal(): float
    {
        return $this->prixUnitaire * $this->quantite;
    }

    public function getId(): ?int                { return $this->id; }
    public function getCommande(): ?Commande     { return $this->commande; }
    public function setCommande(?Commande $c): static { $this->commande = $c; return $this; }
    public function getQuantite(): int           { return $this->quantite; }
    public function setQuantite(int $q): static  { $this->quantite = $q; return $this; }
    public function getPrixUnitaire(): float     { return $this->prixUnitaire; }
    public function setPrixUnitaire(float $p): static { $this->prixUnitaire = $p; return $this; }
    public function getNomProduit(): string      { return $this->nomProduit; }
    public function setNomProduit(string $n): static { $this->nomProduit = $n; return $this; }
    public function getProduit(): ?Produit       { return $this->produit; }
    public function setProduit(?Produit $p): static
    {
        $this->produit      = $p;
        if ($p) {
            $this->nomProduit   = $p->getNom();
            $this->prixUnitaire = $p->getPrix();
        }
        return $this;
    }
}