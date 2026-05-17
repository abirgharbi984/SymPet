<?php

namespace App\Repository;

use App\Entity\Commande;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commande>
 */
class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    /** @return Commande[] */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.lignes', 'l')->addSelect('l')
            ->leftJoin('c.paiement', 'p')->addSelect('p')
            ->andWhere('c.user = :user')
            ->setParameter('user', $user)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
    public function getVentesParMois(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        return $conn->executeQuery("
            SELECT DATE_FORMAT(created_at, '%Y-%m') AS mois,
                SUM(total)                        AS total,
                COUNT(id)                         AS nb
            FROM commande
            GROUP BY mois
            ORDER BY mois ASC
            LIMIT 12
        ")->fetchAllAssociative();
    }

    public function getTotauxParStatut(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        return $conn->executeQuery("
            SELECT statut, COUNT(id) AS nb, SUM(total) AS total
            FROM commande
            GROUP BY statut
        ")->fetchAllAssociative();
    }
}