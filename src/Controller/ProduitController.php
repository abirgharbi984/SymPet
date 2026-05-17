<?php

namespace App\Controller;

use App\Entity\Avis;
use App\Entity\User;
use App\Form\AvisType;
use App\Repository\AvisRepository;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\PaginationService;


final class ProduitController extends AbstractController
{

#[Route('/produit', name: 'list_produit')]
public function index(Request $request, ProduitRepository $rep, PaginationService $pagination): Response
{
    $terme = $request->query->get('q', '');
    $tri   = $request->query->get('tri', '');
    $page  = (int) $request->query->get('page', 1);

    $qb = $rep->createQueryBuilder('p')
        ->leftJoin('p.Categorie', 'c')
        ->addSelect('c');

    if ($terme) {
        $qb->where('p.nom LIKE :terme')
           ->orWhere('c.nom LIKE :terme')
           ->setParameter('terme', '%' . $terme . '%');
    }

    match ($tri) {
        'prix_asc'  => $qb->orderBy('p.prix', 'ASC'),
        'prix_desc' => $qb->orderBy('p.prix', 'DESC'),
        'promo'     => $qb->andWhere('p.promo > 0')->orderBy('p.promo', 'DESC'),
        default     => null,
    };

    $data = $pagination->paginer($qb, $page);

    return $this->render('produit/listProduit.html.twig', [
        'produits'    => $data['resultats'],
        'terme'       => $terme,
        'tri'         => $tri,
        'page'        => $data['page'],
        'totalPages'  => $data['totalPages'],
        'total'       => $data['total'],
        // paramètres à conserver dans les liens de pagination
        'route'       => 'list_produit',
        'params'      => ['q' => $terme, 'tri' => $tri],
    ]);
}
#[Route('/produit/{id}', name: 'detail_produit')]
public function detail(int $id, ProduitRepository $rep, AvisRepository $avisRepo, Request $request, EntityManagerInterface $em): Response
{
    $produit = $rep->find($id);

    if (!$produit) {
        throw $this->createNotFoundException('Produit introuvable');
    }

    $avis        = $avisRepo->findByProduit($id);
    $moyenneNote = $avisRepo->getMoyenneNote($id);

    // Formulaire d'avis (uniquement pour les utilisateurs connectés)
    $avisForm     = null;
    $dejaCommente = false;

    if ($this->getUser()) {
        /** @var User $user */
        $user         = $this->getUser();
        $dejaCommente = $avisRepo->hasUserAlreadyReviewed($id, $user->getId());

        if (!$dejaCommente) {
            $nouvelAvis = new Avis();
            $avisForm   = $this->createForm(AvisType::class, $nouvelAvis);
            $avisForm->handleRequest($request);

            if ($avisForm->isSubmitted() && $avisForm->isValid()) {
                $nouvelAvis->setUser($user);
                $nouvelAvis->setProduit($produit);
                $em->persist($nouvelAvis);
                $em->flush();
                $this->addFlash('success', 'Merci pour votre avis !');
                return $this->redirectToRoute('detail_produit', ['id' => $id]);
            }
        }
    }

    return $this->render('produit/detailProduit.html.twig', [
        'produit'      => $produit,
        'avis'         => $avis,
        'moyenneNote'  => $moyenneNote,
        'avisForm'     => $avisForm?->createView(),
        'dejaCommente' => $dejaCommente,
    ]);
}
}
