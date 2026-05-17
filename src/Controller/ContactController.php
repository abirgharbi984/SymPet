<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    // Page contact
    #[Route('/contact', name: 'app_contact', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('pages/contact.html.twig');
    }

    // Traitement du formulaire
    #[Route('/contact/submit', name: 'app_contact_submit', methods: ['POST'])]
    public function submit(Request $request): Response
    {
        // Récupération des données du formulaire
        $prenom = $request->request->get('prenom');
        $nom = $request->request->get('nom');
        $email = $request->request->get('email');
        $sujet = $request->request->get('sujet');
        $message = $request->request->get('message');

        // 👉 Ici normalement tu fais :
        // - enregistrement en base
        // - envoi email (Mailer Symfony)
        // - validation

        // Message de succès
        $this->addFlash('success', 'Votre message a été envoyé avec succès !');

        return $this->redirectToRoute('app_contact');
    }
}