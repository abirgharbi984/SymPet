<?php

namespace App\Controller;

use App\Entity\NotificationClient;
use App\Repository\NotificationClientRepository;
use App\Service\NotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/notifications', name: 'client_notif_')]
#[IsGranted('ROLE_USER')]
class ClientNotificationController extends AbstractController
{
    public function __construct(
        private NotificationClientRepository $notifRepo,
        private NotificationService          $notifService,  // ← service unifié
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        return $this->render('client/notifications/index.html.twig', [
            'notifications' => $this->notifRepo->findAllByUser($user),
            'nbNonLues'     => $this->notifRepo->compterNonLuesByUser($user),
        ]);
    }

    #[Route('/count', name: 'count', methods: ['GET'])]
    public function count(): JsonResponse
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        return $this->json(['count' => $this->notifRepo->compterNonLuesByUser($user)]);
    }

    #[Route('/{id}/lire', name: 'lire', methods: ['POST'])]
    public function lire(NotificationClient $notification): JsonResponse
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        $this->notifService->marquerLueClient($notification, $user);  // ← méthode renommée

        return $this->json([
            'success'   => true,
            'nbNonLues' => $this->notifRepo->compterNonLuesByUser($user),
        ]);
    }

    #[Route('/tout-lire', name: 'tout_lire', methods: ['POST'])]
    public function toutLire(): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        $this->notifService->marquerToutesLuesClient($user);  // ← méthode renommée

        return $this->redirectToRoute('client_notif_index');
    }
}