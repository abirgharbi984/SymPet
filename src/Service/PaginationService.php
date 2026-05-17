<?php
// src/Service/PaginationService.php

namespace App\Service;

use Doctrine\ORM\QueryBuilder;

class PaginationService
{
    private int $parPage;

    public function __construct(int $parPage = 8)
    {
        $this->parPage = $parPage;
    }

    public function paginer(QueryBuilder $qb, int $page): array
    {
        $total = (clone $qb)
            ->select('COUNT(DISTINCT ' . $qb->getRootAliases()[0] . '.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $totalPages = (int) ceil($total / $this->parPage);
        $page       = max(1, min($page, max(1, $totalPages)));

        $resultats = $qb
            ->setFirstResult(($page - 1) * $this->parPage)
            ->setMaxResults($this->parPage)
            ->getQuery()
            ->getResult();

        return [
            'resultats'   => $resultats,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'total'       => $total,
            'parPage'     => $this->parPage,
        ];
    }
}