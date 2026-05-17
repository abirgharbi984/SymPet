<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/mot-de-passe', name: 'reset_password_')]
class ResetPasswordController extends AbstractController
{
    // ── Étape 1 : formulaire de demande (saisie de l'email) ───────────────
    #[Route('/oublie', name: 'request', methods: ['GET', 'POST'])]
    public function request(
        Request                $request,
        UserRepository         $userRepository,
        EntityManagerInterface $em,
        MailerInterface        $mailer,
    ): Response {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('reset_request', $request->request->get('_token'))) {
                $this->addFlash('danger', 'Token CSRF invalide.');
                return $this->redirectToRoute('reset_password_request');
            }

            $email = $request->request->get('email', '');
            $user  = $userRepository->findOneBy(['email' => $email]);

            // Toujours afficher le même message pour ne pas révéler l'existence du compte
            if ($user) {
                $token = bin2hex(random_bytes(32));

                $user->setResetToken($token);
                $user->setResetTokenExpiresAt(new \DateTimeImmutable('+1 hour'));
                $em->flush();

                $mail = (new TemplatedEmail())
                    ->from(new Address('admin.sympet@gmail.com', 'SymPet'))
                    ->to($user->getEmail())
                    ->subject('Réinitialisation de votre mot de passe SymPet')
                    ->htmlTemplate('security/reset_password_email.html.twig')
                    ->context(['token' => $token, 'user' => $user]);

                $mailer->send($mail);
            }

            $this->addFlash('success', 'Si un compte existe avec cet email, vous recevrez un lien de réinitialisation dans quelques minutes.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/reset_password_request.html.twig');
    }

    // ── Étape 2 : formulaire de nouveau mot de passe ──────────────────────
    #[Route('/reinitialiser/{token}', name: 'reset', methods: ['GET', 'POST'])]
    public function reset(
        string                      $token,
        Request                     $request,
        UserRepository              $userRepository,
        EntityManagerInterface      $em,
        UserPasswordHasherInterface $hasher,
    ): Response {
        $user = $userRepository->findOneBy(['resetToken' => $token]);

        if (!$user || !$user->isResetTokenValid()) {
            $this->addFlash('danger', 'Ce lien est invalide ou a expiré. Veuillez refaire une demande.');
            return $this->redirectToRoute('reset_password_request');
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('reset_password', $request->request->get('_token'))) {
                $this->addFlash('danger', 'Token CSRF invalide.');
                return $this->redirectToRoute('reset_password_reset', ['token' => $token]);
            }

            $newPassword    = $request->request->get('password', '');
            $confirmPassword = $request->request->get('confirm_password', '');

            if (strlen($newPassword) < 8) {
                $this->addFlash('danger', 'Le mot de passe doit contenir au moins 8 caractères.');
                return $this->redirectToRoute('reset_password_reset', ['token' => $token]);
            }

            if ($newPassword !== $confirmPassword) {
                $this->addFlash('danger', 'Les mots de passe ne correspondent pas.');
                return $this->redirectToRoute('reset_password_reset', ['token' => $token]);
            }

            $user->setPassword($hasher->hashPassword($user, $newPassword));
            $user->setResetToken(null);
            $user->setResetTokenExpiresAt(null);
            $em->flush();

            $this->addFlash('success', 'Mot de passe réinitialisé avec succès ! Vous pouvez vous connecter.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/reset_password_reset.html.twig', ['token' => $token]);
    }
}