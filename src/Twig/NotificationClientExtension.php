<?php

namespace App\Twig;

use App\Repository\NotificationClientRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

/**
 * Injecte automatiquement dans tous les templates Twig :
 * - nbNotifsClientNonLues : compteur pour la cloche client
 * - notifsClientRecentes  : les 5 dernières non lues (pour le dropdown navbar)
 */
class NotificationClientExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private NotificationClientRepository $notifClientRepo,
        private Security                     $security,
    ) {}

    public function getGlobals(): array
    {
        $user = $this->security->getUser();

        if (!$user || !$this->security->isGranted('ROLE_USER') || $this->security->isGranted('ROLE_ADMIN')) {
            return [
                'nbNotifsClientNonLues' => 0,
                'notifsClientRecentes'  => [],
            ];
        }

        $nonLues = $this->notifClientRepo->findNonLuesByUser($user);

        return [
            'nbNotifsClientNonLues' => count($nonLues),
            'notifsClientRecentes'  => array_slice($nonLues, 0, 5),
        ];
    }
}