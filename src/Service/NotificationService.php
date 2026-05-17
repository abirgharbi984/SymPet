<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\Notification;
use App\Entity\NotificationClient;
use App\Entity\Produit;
use App\Entity\User;
use App\Enum\TypeNotification;
use App\Enum\TypeNotificationClient;
use App\Repository\NotificationRepository;
use App\Repository\NotificationClientRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{
    public function __construct(private EntityManagerInterface $em,private NotificationRepository $notifAdminRepo,
        private NotificationClientRepository $notifClientRepo,private UserRepository $userRepository,) {}
    
    public function notifierRuptureStock(Produit $produit): void
    {
        $existante = $this->em->createQuery(
            "SELECT COUNT(n.id)
             FROM App\Entity\Notification n
             WHERE n.type = :type
               AND n.lu   = false
               AND JSON_EXTRACT(n.contexte, '$.produit_id') = :pid"
        )
            ->setParameter('type', TypeNotification::RUPTURE_STOCK->value)
            ->setParameter('pid', $produit->getId())
            ->getSingleScalarResult();

        if ((int) $existante > 0) {
            return;
        }

        $this->creerNotifAdmin(
            TypeNotification::RUPTURE_STOCK,
            sprintf('Le produit « %s » est en rupture de stock.', $produit->getNom()),
            ['produit_id' => $produit->getId(), 'produit_nom' => $produit->getNom()]
        );
    }

    public function notifierNouveauClient(User $user): void
    {
        $this->creerNotifAdmin(
            TypeNotification::NOUVEAU_CLIENT,
            sprintf('Nouveau client inscrit : %s', $user->getEmail()),
            ['user_id' => $user->getId(), 'user_email' => $user->getEmail()]
        );
    }

    public function notifierCommandeAnnulee(Commande $commande): void
    {
        $this->creerNotifAdmin(
            TypeNotification::COMMANDE_ANNULEE,
            sprintf(
                'La commande %s (%.2f DT) a été annulée par %s.',
                $commande->getReference(),
                $commande->getTotal(),
                $commande->getUser()->getEmail()
            ),
            [
                'commande_id' => $commande->getId(),
                'reference'   => $commande->getReference(),
                'user_email'  => $commande->getUser()->getEmail(),
                'total'       => $commande->getTotal(),
            ]
        );
    }

    public function marquerLueAdmin(Notification $notif): void
    {
        $notif->setLu(true);
        $this->em->flush();
    }

    public function marquerToutesLuesAdmin(): void
    {
        $this->em->createQuery(
            'UPDATE App\Entity\Notification n SET n.lu = true WHERE n.lu = false'
        )->execute();
    }

    public function notifierNouveauProduit(Produit $produit): void
    {
        $this->diffuserAuxClients(
            TypeNotificationClient::NOUVEAU_PRODUIT,
            sprintf('Nouveau produit disponible : « %s » à %.2f DT !', $produit->getNom(), $produit->getPrix()),
            (string) $produit->getId()   
        );
    }

    public function notifierPromo(Produit $produit): void
    {
        $this->diffuserAuxClients(
            TypeNotificationClient::PROMO,
            sprintf('Promotion sur « %s » : %.0f%% de réduction !', $produit->getNom(), $produit->getPromo()),
            (string) $produit->getId()   
        );
    }

    public function marquerLueClient(NotificationClient $notif, User $user): bool
    {
        if ($notif->getUser()->getId() !== $user->getId()) {
            return false;
        }

        $notif->setLu(true);
        $this->em->flush();
        return true;
    }

    public function marquerToutesLuesClient(User $user): void
    {
        $this->em->createQuery(
            'UPDATE App\Entity\NotificationClient n SET n.lu = true WHERE n.user = :user AND n.lu = false'
        )->setParameter('user', $user)->execute();
    }


    private function creerNotifAdmin(TypeNotification $type, string $message, ?array $contexte = null): void
    {
        $notif = new Notification($type, $message, $contexte);
        $this->em->persist($notif);
        $this->em->flush();
    }

    private function diffuserAuxClients(TypeNotificationClient $type, string $message, ?string $slug = null): void
    {
        $clients = $this->userRepository->createQueryBuilder('u')
            ->where('u.roles NOT LIKE :role')
            ->setParameter('role', '%ROLE_ADMIN%')
            ->getQuery()
            ->getResult();

        foreach ($clients as $client) {
            $this->em->persist(new NotificationClient($type, $message, $client, $slug));
        }

        $this->em->flush();
    }
}