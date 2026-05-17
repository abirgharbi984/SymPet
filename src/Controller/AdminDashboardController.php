<?php

namespace App\Controller;

use App\Enum\StatutCommande;
use App\Repository\CommandeRepository;
use App\Repository\ProduitRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin', name: 'admin_')]
#[IsGranted('ROLE_ADMIN')]
class AdminDashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'dashboard')]
    public function index(CommandeRepository $commandeRepo,ProduitRepository $produitRepo,UserRepository $userRepo,EntityManagerInterface $em): Response {
        $ventesParMois   = $commandeRepo->getVentesParMois();
        $totauxParStatut = $commandeRepo->getTotauxParStatut();
        $totalProduits  = $produitRepo->count([]);
        $totalClients= $userRepo->count([]);

        $ca = $em->createQuery(
            'SELECT SUM(c.total) FROM App\Entity\Commande c WHERE c.paiementStatut = :statut'
        )->setParameter('statut', \App\Enum\StatutPaiement::PAYE)->getSingleScalarResult() ?? 0;

        $commandesParStatut = [];
        foreach (StatutCommande::cases() as $statut) {
            $commandesParStatut[$statut->value] = $commandeRepo->count(['statut' => $statut]);
        }
        $totalCommandes = array_sum($commandesParStatut);
        $dernieresCommandes = $em->createQuery(
            'SELECT c FROM App\Entity\Commande c ORDER BY c.createdAt DESC'
        )->setMaxResults(5)->getResult();
        $produitsRupture = $produitRepo->findBy(['stock' => 0]);
        return $this->render('admin/dashboard.html.twig', [
            'totalProduits'=> $totalProduits,
            'totalClients'=> $totalClients,
            'chiffreAffaires'=> $ca,
            'totalCommandes'=> $totalCommandes,
            'commandesParStatut'=> $commandesParStatut,
            'dernieresCommandes'=> $dernieresCommandes,
            'produitsRupture'=> $produitsRupture,
            'ventesParMois'   => $ventesParMois,
            'totauxParStatut' => $totauxParStatut,
        ]);
    }
}