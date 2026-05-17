<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

class PanierController extends AbstractController
{
    #[Route('/panier', name: 'app_panier')]
    public function index(SessionInterface  $session,ProduitRepository $produitRepo): Response {
        $panierSession = $session->get('panier', []);
        $lignes=[];
        $total = 0;
        $nbArticles = 0;
 $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        foreach ($panierSession as $id => $quantite) {
            $produit = $produitRepo->find($id);
            $sousTotal = $produit->getPrix() * $quantite;
            $total += $sousTotal;
            $nbArticles += $quantite;
            $lignes[] = ['produit'=> $produit, 'quantite'  => $quantite,'sousTotal' => $sousTotal,];
        }
        return $this->render('panier/index.html.twig', ['lignes' => $lignes,'total'=> $total,'nbArticles' => $nbArticles,]);
    }

    #[Route('/panier/ajouter/{id}', name: 'app_panier_ajouter', methods: ['POST'])]
    public function ajouter(int $id, SessionInterface $session, ProduitRepository $produitRepo): Response {
        $produit = $produitRepo->find($id);
        if (!$produit) {
            $this->addFlash('error', 'Produit introuvable.');
            return $this->redirectToRoute('list_produit');
        }
        if (!$produit->isEnStock()) {
            $this->addFlash('error', 'Ce produit est en rupture de stock.');
            return $this->redirectToRoute('list_produit');
        }
        $panier = $session->get('panier', []);
        if (isset($panier[$id])) {
            $panier[$id]++;
        } else {
            $panier[$id] = 1;
        }

        $session->set('panier', $panier);
        $this->addFlash('success', '"' . $produit->getNom() . '" ajouté au panier !');
        return $this->redirectToRoute('list_produit');
    }

    #[Route('/panier/modifier/{id}', name: 'app_panier_modifier', methods: ['POST'])]
    public function modifier(int $id, Request $request, SessionInterface $session): Response {
        $quantite =(int) $request->request->get('quantite');
        $panier= $session->get('panier', []);
        if ($quantite <= 0) {
            unset($panier[$id]);
        } else {
            $panier[$id] = $quantite;
        }
        $session->set('panier', $panier);
        return $this->redirectToRoute('app_panier');
    }

    #[Route('/panier/supprimer/{id}', name: 'app_panier_supprimer', methods: ['POST'])]
    public function supprimer(int $id, SessionInterface $session): Response {
        $panier = $session->get('panier', []);
        unset($panier[$id]);
        $session->set('panier', $panier);
        $this->addFlash('success', 'Article retiré du panier');
        return $this->redirectToRoute('app_panier');
    }

    #[Route('/panier/vider', name: 'app_panier_vider', methods: ['POST'])]
    public function vider(SessionInterface $session): Response
    {
        $session->remove('panier');
        $this->addFlash('success', 'Panier vidé');
        return $this->redirectToRoute('app_panier');
    }
}