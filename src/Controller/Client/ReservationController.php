<?php

namespace App\Controller\Client;

use App\Entity\Chambre;
use App\Entity\Reservation;
use App\Enum\StatutReservation;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class ReservationController extends AbstractController
{
    #[Route('/reservation/nouvelle/{id}', name: 'app_reservation_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(Chambre $chambre, Request $request, EntityManagerInterface $em, ReservationRepository $reservations): Response
    {
        if (!$chambre->isDisponible()) {
            throw $this->createNotFoundException();
        }

        $reservation = new Reservation();
        $reservation->setChambre($chambre);
        $reservation->setUser($this->getUser());

        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // RG1 : la chambre ne doit pas être déjà occupée sur cette période
            $conflits = $reservations->countChevauchements(
                $chambre,
                $reservation->getDateArrivee(),
                $reservation->getDateDepart()
            );

            if ($conflits > 0) {
                $form->get('dateArrivee')->addError(new FormError('Cette chambre est déjà réservée sur tout ou partie de cette période.'));
            } else {
                // RG4 : le prix est calculé côté serveur
                $reservation->calculerPrixTotal();
                $reservation->setStatut(StatutReservation::EN_ATTENTE);

                $em->persist($reservation);
                $em->flush();

                $this->addFlash('success', 'Votre réservation a été enregistrée.');

                return $this->redirectToRoute('app_reservation_show', ['id' => $reservation->getId()]);
            }
        }

        return $this->render('reservation/new.html.twig', [
            'chambre' => $chambre,
            'form' => $form,
        ]);
    }

    #[Route('/reservation/{id}', name: 'app_reservation_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        // Un client ne peut voir que SES réservations (protection contre l'accès à l'objet d'un autre)
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('reservation/show.html.twig', ['reservation' => $reservation]);
    }
    #[Route('/mes-reservations', name: 'app_mes_reservations', methods: ['GET'])]
public function mesReservations(ReservationRepository $repository): Response
{
    // Uniquement les réservations de l'utilisateur connecté
    return $this->render('reservation/index.html.twig', [
        'reservations' => $repository->findBy(['user' => $this->getUser()], ['dateCreation' => 'DESC']),
    ]);
}

#[Route('/reservation/{id}/annuler', name: 'app_reservation_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
public function cancel(Request $request, Reservation $reservation, EntityManagerInterface $em): Response
{
    if ($reservation->getUser() !== $this->getUser()) {
        throw $this->createAccessDeniedException();
    }

    if (!$this->isCsrfTokenValid('cancel' . $reservation->getId(), $request->getPayload()->getString('_token'))) {
        $this->addFlash('danger', 'Jeton de sécurité invalide.');

        return $this->redirectToRoute('app_mes_reservations');
    }

    if (!$reservation->peutEtreAnnulee()) {
        $this->addFlash('danger', 'Cette réservation ne peut plus être annulée.');

        return $this->redirectToRoute('app_mes_reservations');
    }

    $reservation->annuler();
    $em->flush();
    $this->addFlash('success', 'Réservation annulée.');

    return $this->redirectToRoute('app_mes_reservations');
}
}