<?php

namespace App\Twig;

use App\Repository\NotificationRepository;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

/**
 * Injecte automatiquement le compteur de notifications non lues
 * dans toutes les vues Twig sous la variable `nbNotifsNonLues`.
 */
class NotificationExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private NotificationRepository $notifRepo,
    ) {}

    public function getGlobals(): array
    {
        return [
            'nbNotifsNonLues' => $this->notifRepo->compterNonLues(),
        ];
    }
}