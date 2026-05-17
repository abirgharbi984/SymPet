<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Paiement;
use App\Entity\User;
use App\Enum\ModePaiement;
use App\Enum\StatutCommande;
use App\Enum\StatutPaiement;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;


class CommandeService
{
    public function __construct(
        private EntityManagerInterface $em,
        private MailerInterface        $mailer,
        private UrlGeneratorInterface  $urlGenerator,
    ) {}

    /**
     * Crée une Commande depuis le panier (session array) + génère token + envoie email de confirmation.
     * $cartItems = [['produit' => Produit, 'quantite' => int], ...]
     */
    public function creerDepuisPanier(array $cartItems, User $user): Commande
    {
        // ── Vérifier le stock avant toute création ────────────────────────
        foreach ($cartItems as $item) {
            $produit = $item['produit'];
            $qte     = $item['quantite'];
            if ($produit->getStock() < $qte) {
                throw new \RuntimeException(
                    sprintf('Stock insuffisant pour "%s" (disponible : %d, demandé : %d).',
                        $produit->getNom(), $produit->getStock(), $qte)
                );
            }
        }

        $commande = new Commande();
        $commande->setUser($user);

        // Pré-remplir l'adresse de livraison depuis le profil utilisateur
        if ($user->getAdresse()) {
            $commande->setAdresseLivraison($user->getAdresse());
        }

        foreach ($cartItems as $item) {
            $produit = $item['produit'];
            $qte     = $item['quantite'];

            $ligne = new LigneCommande();
            $ligne->setProduit($produit);
            $ligne->setQuantite($qte);
            $ligne->setPrixUnitaire($produit->getPrix());
            $ligne->setNomProduit($produit->getNom());

            $commande->addLigne($ligne);
            $this->em->persist($ligne);

            // ── Décrémenter le stock ──────────────────────────────────────
            $produit->reduireStock($qte);
        }

        $commande->calculerTotal();

        // Générer le token de confirmation email
        $commande->setConfirmationToken(bin2hex(random_bytes(32)));

        $this->em->persist($commande);
        $this->em->flush();

        // Envoyer l'email avec le bouton de confirmation → paiement
        $this->envoyerEmailConfirmation($commande);

        return $commande;
    }

    /**
     * Confirme le paiement de la commande (appelé après paiement validé).
     */
    public function confirmerCommande(Commande $commande, ModePaiement $mode): void
    {
        $commande->setStatut(StatutCommande::EN_COURS);
        $commande->setModePaiement($mode);
        $commande->setPaiementStatut(StatutPaiement::PAYE);

        if (!$commande->getPaiement()) {
            $paiement = new Paiement();
            $paiement->setMontant($commande->getTotal());
            $paiement->setCommande($commande);
            $paiement->confirmerPaiement();
            $commande->setPaiement($paiement);
            $this->em->persist($paiement);
        } else {
            $commande->getPaiement()->confirmerPaiement();
        }

        $this->em->flush();
    }

    /**
     * Restaure le stock de tous les produits d'une commande annulée.
     */
    public function restaurerStock(Commande $commande): void
    {
        foreach ($commande->getLignes() as $ligne) {
            $produit = $ligne->getProduit();
            if ($produit) {
                $produit->setStock($produit->getStock() + $ligne->getQuantite());
            }
        }
        $this->em->flush();
    }

    private function envoyerEmailConfirmation(Commande $commande): void
    {
        $lienConfirmation = $this->urlGenerator->generate(
            'commande_confirmer_par_token',
            ['token' => $commande->getConfirmationToken()],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $email = (new TemplatedEmail())
            ->from(new Address('admin.sympet@gmail.com', 'SymPet'))
            ->to($commande->getUser()->getEmail())
            ->subject('🛒 Confirmez votre commande ' . $commande->getReference())
            ->htmlTemplate('email/confirmation_commande.html.twig')
            ->context([
                'commande'         => $commande,
                'lienConfirmation' => $lienConfirmation,
            ]);

        $this->mailer->send($email);
    }
}