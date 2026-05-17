<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Repository\NotificationRepository;
use App\Service\NotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/notifications', name: 'admin_notif_')]
#[IsGranted('ROLE_ADMIN')]
class AdminNotificationController extends AbstractController
{
    public function __construct(
        private NotificationRepository $notifRepo,
        private NotificationService    $notifService,
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/notifications/index.html.twig', [
            'notifications' => $this->notifRepo->findToutesRecentes(50),
            'nbNonLues'     => $this->notifRepo->compterNonLues(),
        ]);
    }

    #[Route('/count', name: 'count', methods: ['GET'])]
    public function count(): JsonResponse
    {
        return $this->json(['count' => $this->notifRepo->compterNonLues()]);
    }

    #[Route('/{id}/lire', name: 'lire', methods: ['POST'])]
    public function lire(Notification $notification): JsonResponse
    {
        $this->notifService->marquerLueAdmin($notification);  // ← méthode renommée

        return $this->json(['success' => true, 'nbNonLues' => $this->notifRepo->compterNonLues()]);
    }

    #[Route('/tout-lire', name: 'tout_lire', methods: ['POST'])]
    public function toutLire(): Response
    {
        $this->notifService->marquerToutesLuesAdmin();  // ← méthode renommée

        $this->addFlash('success', 'Toutes les notifications ont été marquées comme lues.');

        return $this->redirectToRoute('admin_notif_index');
    }
}