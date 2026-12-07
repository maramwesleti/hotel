<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/inscription', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em
    ): Response {
        // Un utilisateur déjà connecté n'a rien à faire ici
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);
        if ($form->isSubmitted() && !$form->isValid()) {
    return $this->render('registration/register.html.twig', [
    'registrationForm' => $form,
], new Response(null, $form->isSubmitted() ? 422 : 200));
}

if ($form->isSubmitted() && $form->isValid()) {
    $plainPassword = $form->get('plainPassword')->getData();
    $user->setPassword($hasher->hashPassword($user, $plainPassword));

    // Le rôle est fixé ici, côté serveur, jamais depuis le formulaire
    $user->setRoles(['ROLE_USER']);

    $em->persist($user);
    $em->flush();

            $this->addFlash('success', 'Compte créé avec succès. Vous pouvez vous connecter.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
    'registrationForm' => $form,
], new Response(null, $form->isSubmitted() ? 422 : 200));
    }
}

