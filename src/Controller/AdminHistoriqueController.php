<?php

namespace App\Controller;

use App\Enum\StatutCommande;
use App\Enum\StatutPaiement;
use App\Repository\CommandeRepository;
use App\Repository\ProduitRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin', name: 'admin_')]
#[IsGranted('ROLE_ADMIN')]
class AdminHistoriqueController extends AbstractController
{
    // ══════════════════════════════════════════════════════════════════════
    //  HISTORIQUE DES COMMANDES
    // ══════════════════════════════════════════════════════════════════════
    #[Route('/historique', name: 'historique', methods: ['GET'])]
    public function historique(
        Request                $request,
        EntityManagerInterface $em,
    ): Response {
        $statut    = $request->query->get('statut', '');
        $dateDebut = $request->query->get('date_debut', '');
        $dateFin   = $request->query->get('date_fin', '');
        $recherche = trim($request->query->get('q', ''));

        $conn = $em->getConnection();

        // ── SQL natif : évite les conflits Doctrine OneToOne Paiement ──
        $sql    = 'SELECT c.id, c.reference, c.statut, c.total,
                          c.created_at, c.mode_paiement,
                          u.email AS user_email
                   FROM commande c
                   LEFT JOIN user u ON c.user_id = u.id
                   WHERE 1=1';
        $params = [];

        if ($statut) {
            $sql .= ' AND c.statut = :statut';
            $params['statut'] = $statut;
        }
        if ($dateDebut) {
            $sql .= ' AND c.created_at >= :debut';
            $params['debut'] = $dateDebut . ' 00:00:00';
        }
        if ($dateFin) {
            $sql .= ' AND c.created_at <= :fin';
            $params['fin'] = $dateFin . ' 23:59:59';
        }
        if ($recherche) {
            $sql .= ' AND (c.reference LIKE :q OR u.email LIKE :q)';
            $params['q'] = '%' . $recherche . '%';
        }

        $sql .= ' ORDER BY c.created_at DESC';

        $commandes = $conn->executeQuery($sql, $params)->fetchAllAssociative();

        // Charger les lignes de chaque commande séparément
        foreach ($commandes as &$cmd) {
            $cmd['lignes'] = $conn->executeQuery(
                'SELECT nom_produit, quantite, prix_unitaire
                 FROM ligne_commande
                 WHERE commande_id = :id',
                ['id' => $cmd['id']]
            )->fetchAllAssociative();
        }
        unset($cmd);

        $totalFiltre = array_sum(array_column($commandes, 'total'));

        return $this->render('admin/historique/index.html.twig', [
            'commandes'   => $commandes,
            'totalFiltre' => $totalFiltre,
            'statuts'     => StatutCommande::cases(),
            'filtres'     => [
                'statut'    => $statut,
                'dateDebut' => $dateDebut,
                'dateFin'   => $dateFin,
                'recherche' => $recherche,
            ],
        ]);
    }

    // ══════════════════════════════════════════════════════════════════════
    //  EXPORT PDF DES STATISTIQUES
    // ══════════════════════════════════════════════════════════════════════
    #[Route('/statistiques/export-pdf', name: 'stats_export_pdf', methods: ['GET'])]
    public function exportStatsPdf(
        CommandeRepository     $commandeRepo,
        ProduitRepository      $produitRepo,
        UserRepository         $userRepo,
        EntityManagerInterface $em,
    ): Response {
        $totalProduits   = $produitRepo->count([]);
        $totalClients    = $userRepo->count([]);
        $ventesParMois   = $commandeRepo->getVentesParMois();
        $totauxParStatut = $commandeRepo->getTotauxParStatut();

        $ca = $em->createQuery(
            'SELECT SUM(c.total) FROM App\Entity\Commande c WHERE c.paiementStatut = :statut'
        )->setParameter('statut', StatutPaiement::PAYE)->getSingleScalarResult() ?? 0;

        $commandesParStatut = [];
        foreach (StatutCommande::cases() as $statut) {
            $commandesParStatut[$statut->value] = $commandeRepo->count(['statut' => $statut]);
        }
        $totalCommandes = array_sum($commandesParStatut);

        // Top 5 produits — utilise prixUnitaire * quantite (pas sousTotal qui n'est pas un champ DB)
        $topProduits = $em->createQuery(
            'SELECT p.nom,
                    SUM(l.quantite) as nbVendus,
                    SUM(l.prixUnitaire * l.quantite) as ca
             FROM App\Entity\LigneCommande l
             JOIN l.produit p
             GROUP BY p.id
             ORDER BY nbVendus DESC'
        )->setMaxResults(5)->getResult();

        $produitsRupture = $produitRepo->findBy(['stock' => 0]);

        $html = $this->renderView('admin/statistiques/pdf.html.twig', [
            'totalProduits'      => $totalProduits,
            'totalClients'       => $totalClients,
            'chiffreAffaires'    => $ca,
            'totalCommandes'     => $totalCommandes,
            'commandesParStatut' => $commandesParStatut,
            'ventesParMois'      => $ventesParMois,
            'totauxParStatut'    => $totauxParStatut,
            'topProduits'        => $topProduits,
            'produitsRupture'    => $produitsRupture,
            'dateGeneration'     => new \DateTime(),
        ]);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response(
            $dompdf->output(),
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="statistiques-sympet-' . date('Y-m-d') . '.pdf"',
            ]
        );
    }
}
