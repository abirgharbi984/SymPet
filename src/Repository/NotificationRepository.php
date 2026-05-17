<?php

namespace App\Repository;

use App\Entity\Notification;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Notification>
 */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    /** Toutes les notifications non lues, les plus récentes en premier */
    public function findNonLues(): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.lu = false')
            ->orderBy('n.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** Toutes les notifications (lues + non lues), les plus récentes en premier */
    public function findToutesRecentes(int $limite = 30): array
    {
        return $this->createQueryBuilder('n')
            ->orderBy('n.createdAt', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }

    /** Nombre de notifications non lues */
    public function compterNonLues(): int
    {
        return (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->where('n.lu = false')
            ->getQuery()
            ->getSingleScalarResult();
    }
}