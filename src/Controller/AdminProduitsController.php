<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Form\ProduitType;
use App\Repository\ProduitRepository;
use App\Service\NotificationService;
use App\Service\PaginationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/produits', name: 'admin_')]
final class AdminProduitsController extends AbstractController
{
    public function __construct(
        private NotificationService $notificationService,
    ) {}

    #[Route(name: 'app_admin_produits_index', methods: ['GET'])]
    public function index(Request $request, ProduitRepository $produitRepository, PaginationService $pagination): Response
    {
        $page = (int) $request->query->get('page', 1);
        $qb   = $produitRepository->createQueryBuilder('p')->orderBy('p.id', 'ASC');
        $data = $pagination->paginer($qb, $page);

        return $this->render('admin_produits/index.html.twig', [
            'produits'   => $data['resultats'],
            'page'       => $data['page'],
            'totalPages' => $data['totalPages'],
            'total'      => $data['total'],
            'route'      => 'admin_app_admin_produits_index',
            'params'     => [],
        ]);
    }

    #[Route('/new', name: 'app_admin_produits_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $produit = new Produit();
        $form    = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($produit);
            $entityManager->flush();

            // ── Notif client : nouveau produit ─────────────────────────
            $this->notificationService->notifierNouveauProduit($produit);

            return $this->redirectToRoute('admin_app_admin_produits_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin_produits/new.html.twig', ['produit' => $produit, 'form' => $form]);
    }

    #[Route('/{id}', name: 'app_admin_produits_show', methods: ['GET'])]
    public function show(Produit $produit): Response
    {
        return $this->render('admin_produits/show.html.twig', ['produit' => $produit]);
    }

    #[Route('/{id}/edit', name: 'app_admin_produits_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Produit $produit, EntityManagerInterface $entityManager): Response
    {
        $anciennePromo = $produit->getPromo();

        $form = $this->createForm(ProduitType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            // ── Notif client : promo ajoutée ou modifiée ───────────────
            $nouvellePromo = $produit->getPromo();
            if ($nouvellePromo > 0 && $nouvellePromo !== $anciennePromo) {
                $this->notificationService->notifierPromo($produit);
            }

            return $this->redirectToRoute('admin_app_admin_produits_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin_produits/edit.html.twig', ['produit' => $produit, 'form' => $form]);
    }

    #[Route('/{id}', name: 'app_admin_produits_delete', methods: ['POST'])]
    public function delete(Request $request, Produit $produit, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $produit->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($produit);
            $entityManager->flush();
        }

        return $this->redirectToRoute('admin_app_admin_produits_index', [], Response::HTTP_SEE_OTHER);
    }
}