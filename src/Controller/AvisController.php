<?php

namespace App\Controller;

use App\Entity\Avis;
use App\Entity\Reservation;
use App\Form\AvisType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class AvisController extends AbstractController
{
    #[Route('/avis/nouveau/{id}', name: 'app_avis_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // RG7 : séjour terminé, et un seul avis par réservation
        if (!$reservation->peutDonnerAvis()) {
$this->addFlash('warning', "Vous ne pouvez pas donner d'avis pour cette réservation.");

            return $this->redirectToRoute('app_mes_reservations');
        }

        $avis = new Avis();
        $avis->setReservation($reservation);

        $form = $this->createForm(AvisType::class, $avis);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($avis); // approved = false par défaut
            $em->flush();

            $this->addFlash('success', "Merci ! Votre avis sera publié après validation par l'hôtel.");

            return $this->redirectToRoute('app_mes_reservations');
        }

        return $this->render('avis/new.html.twig', [
            'reservation' => $reservation,
            'form' => $form,
        ]);
    }
}
