<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\Paiement;
use App\Enum\ModePaiement;
use App\Enum\StatutPaiement;
use App\Form\PaiementType;
use App\Repository\CommandeRepository;
use App\Repository\ProduitRepository;
use App\Service\CommandeService;
use App\Service\NotificationService;
use App\Service\PayPalService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/commande', name: 'commande_')]
#[IsGranted('ROLE_USER')]
class CommandeController extends AbstractController
{
    public function __construct(
        private CommandeService        $commandeService,
        private PayPalService          $payPalService,
        private EntityManagerInterface $em,
        private CommandeRepository     $commandeRepository,
        private ProduitRepository      $produitRepository,
        private NotificationService    $notificationService,
    ) {}

    #[Route('/validation', name: 'validation', methods: ['GET'])]
    public function validation(Request $request): Response
    {
        $panier = $request->getSession()->get('panier', []);
        if (empty($panier)) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('app_panier');
        }
        $items = $this->buildCartItems($panier);
        $total = array_sum(array_map(fn($i) => $i['sousTotal'], $items));
        return $this->render('commande/validation.html.twig', ['items' => $items, 'total' => $total]);
    }

    #[Route('/passer', name: 'passer', methods: ['POST'])]
    public function passer(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('passer_commande', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }
        $panier = $request->getSession()->get('panier', []);
        if (empty($panier)) return $this->redirectToRoute('app_panier');

        /** @var \App\Entity\User $user */
        $user  = $this->getUser();
        $items = $this->buildCartItems($panier);

        try {
            $commande = $this->commandeService->creerDepuisPanier($items, $user);
        } catch (\RuntimeException $e) {
            $this->addFlash('danger', $e->getMessage());
            return $this->redirectToRoute('app_panier');
        }

        $request->getSession()->remove('panier');

        return $this->redirectToRoute('commande_attente', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/attente', name: 'attente', methods: ['GET'])]
    public function attente(Commande $commande): Response
    {
        $this->denyAccessUnlessGranted('COMMANDE_OWNER', $commande);
        if ($commande->isConfirmeParEmail()) {
            return $this->redirectToRoute('commande_paiement', ['id' => $commande->getId()]);
        }
        return $this->render('commande/attente.html.twig', ['commande' => $commande]);
    }

    #[Route('/{id}/statut-confirmation', name: 'statut_confirmation', methods: ['GET'])]
    public function statutConfirmation(Commande $commande): Response
    {
        $this->denyAccessUnlessGranted('COMMANDE_OWNER', $commande);
        return $this->json(['confirme' => $commande->isConfirmeParEmail()]);
    }

    #[Route('/confirmer/{token}', name: 'confirmer_par_token', methods: ['GET'])]
    public function confirmerParToken(string $token): Response
    {
        $commande = $this->commandeRepository->findOneBy(['confirmationToken' => $token]);
        if (!$commande) throw $this->createNotFoundException('Lien de confirmation invalide ou expiré.');
        if (!$commande->isConfirmeParEmail()) {
            $commande->setConfirmeParEmail(true);
            $this->em->flush();
        }
        return $this->render('commande/confirmer_token.html.twig', ['commande' => $commande]);
    }

    #[Route('/{id}/paiement', name: 'paiement', methods: ['GET', 'POST'])]
    public function paiement(Commande $commande, Request $request): Response
    {
        $this->denyAccessUnlessGranted('COMMANDE_OWNER', $commande);
        if (!$commande->isConfirmeParEmail()) {
            $this->addFlash('warning', 'Veuillez d\'abord confirmer votre commande via le lien reçu par email.');
            return $this->redirectToRoute('commande_attente', ['id' => $commande->getId()]);
        }

        $form = $this->createForm(PaiementType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var ModePaiement $mode */
            $mode = $form->get('modePaiement')->getData();

            if ($mode === ModePaiement::PAYPAL || $mode === ModePaiement::CARTE_BANCAIRE) {
                $ordre       = $this->payPalService->creerOrdre($commande);
                $approvalUrl = $this->payPalService->getApprovalUrl($ordre);
                $commande->setPaypalOrderId($ordre['id']);
                $commande->setModePaiement($mode);
                $paiement = new Paiement();
                $paiement->setMontant($commande->getTotal());
                $paiement->setPaypalOrderId($ordre['id']);
                $paiement->setCommande($commande);
                $commande->setPaiement($paiement);
                $this->em->persist($paiement);
                $this->em->flush();
                return $this->redirect($approvalUrl);
            }

            $this->commandeService->confirmerCommande($commande, ModePaiement::A_LA_LIVRAISON);
            $this->verifierRuptureStock($commande);

            return $this->redirectToRoute('commande_confirmee', ['id' => $commande->getId()]);
        }

        return $this->render('commande/paiement.html.twig', ['commande' => $commande, 'form' => $form]);
    }

    #[Route('/{id}/paypal/succes', name: 'paypal_succes', methods: ['GET'])]
    public function paypalSucces(Commande $commande, Request $request): Response
    {
        $this->denyAccessUnlessGranted('COMMANDE_OWNER', $commande);
        $orderId = $request->query->get('token');
        if ($orderId && $commande->getPaypalOrderId() === $orderId) {
            $ordre = $this->payPalService->captureOrdre($orderId);
            if ($ordre['status'] === 'COMPLETED' && $commande->getPaiementStatut() === StatutPaiement::EN_ATTENTE) {
                $this->commandeService->confirmerCommande($commande, $commande->getModePaiement() ?? ModePaiement::PAYPAL);
                $this->verifierRuptureStock($commande);
            }
        }
        return $this->redirectToRoute('commande_confirmee', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/paypal/annulation', name: 'paypal_annulation', methods: ['GET'])]
    public function paypalAnnulation(Commande $commande): Response
    {
        $this->denyAccessUnlessGranted('COMMANDE_OWNER', $commande);
        $this->addFlash('warning', 'Paiement PayPal annulé.');
        return $this->redirectToRoute('commande_paiement', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/confirmee', name: 'confirmee', methods: ['GET'])]
    public function confirmee(Commande $commande): Response
    {
        $this->denyAccessUnlessGranted('COMMANDE_OWNER', $commande);
        return $this->render('commande/confirmee.html.twig', ['commande' => $commande]);
    }

    #[Route('/{id}/detail', name: 'detail', methods: ['GET'])]
    public function detail(Commande $commande): Response
    {
        $this->denyAccessUnlessGranted('COMMANDE_OWNER', $commande);
        return $this->render('commande/detail.html.twig', ['commande' => $commande]);
    }

    #[Route('/historique', name: 'historique', methods: ['GET'])]
    public function historique(): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        return $this->render('commande/historique.html.twig', [
            'commandes' => $this->commandeRepository->findByUser($user),
        ]);
    }

    #[Route('/{id}/annuler', name: 'annuler', methods: ['POST'])]
    public function annuler(Commande $commande, Request $request): Response
    {
        $this->denyAccessUnlessGranted('COMMANDE_OWNER', $commande);

        if (!$this->isCsrfTokenValid('annuler_commande_' . $commande->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        if (!in_array($commande->getStatut(), [
            \App\Enum\StatutCommande::EN_ATTENTE,
            \App\Enum\StatutCommande::EXPEDIEE,
            \App\Enum\StatutCommande::EN_COURS,
        ])) {
            $this->addFlash('danger', 'Cette commande ne peut plus être annulée.');
            return $this->redirectToRoute('commande_detail', ['id' => $commande->getId()]);
        }

        $commande->setStatut(\App\Enum\StatutCommande::ANNULEE);

        // Restaurer le stock des produits
        $this->commandeService->restaurerStock($commande);

        $this->notificationService->notifierCommandeAnnulee($commande);

        $this->addFlash('success', 'Votre commande a bien été annulée.');
        return $this->redirectToRoute('commande_historique');
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function buildCartItems(array $panier): array
    {
        $items = [];
        foreach ($panier as $produitId => $quantite) {
            $produit = $this->produitRepository->find($produitId);
            if (!$produit) continue;
            $items[] = [
                'produit'   => $produit,
                'quantite'  => $quantite,
                'sousTotal' => $produit->getPrix() * $quantite,
            ];
        }
        return $items;
    }

    private function verifierRuptureStock(Commande $commande): void
    {
        foreach ($commande->getLignes() as $ligne) {
            $produit = $ligne->getProduit();
            if ($produit && $produit->getStock() <= 0) {
                $this->notificationService->notifierRuptureStock($produit);
            }
        }
    }
}