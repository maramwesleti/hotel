<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Enum\StatutReservation;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/reservations')]
#[IsGranted('ROLE_ADMIN')]
class ReservationController extends AbstractController
{
    #[Route('', name: 'admin_reservation_index', methods: ['GET'])]
    public function index(Request $request, ReservationRepository $repository): Response
    {
        $q = trim($request->query->getString('q'));
        $statut = StatutReservation::tryFrom($request->query->getString('statut'));

        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $repository->searchAdmin($q, $statut),
            'q' => $q,
            'statut' => $statut,
            'statuts' => StatutReservation::cases(),
        ]);
    }

    #[Route('/{id}', name: 'admin_reservation_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        return $this->render('admin/reservation/show.html.twig', ['reservation' => $reservation]);
    }

    #[Route('/{id}/statut', name: 'admin_reservation_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changerStatut(Request $request, Reservation $reservation, EntityManagerInterface $em): Response
    {
        $retour = $this->redirectToRoute('admin_reservation_show', ['id' => $reservation->getId()]);

        if (!$this->isCsrfTokenValid('statut_reservation_' . $reservation->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide, action refusée.');

            return $retour;
        }

        $nouveau = StatutReservation::tryFrom($request->getPayload()->getString('statut'));

        // Seules les transitions prévues par l'enum sont acceptées
        if ($nouveau === null || !in_array($nouveau, $reservation->getStatut()->transitions(), true)) {
            $this->addFlash('danger', 'Changement de statut non autorisé.');

            return $retour;
        }

        $reservation->setStatut($nouveau);
        $em->flush();

        $this->addFlash('success', 'Statut mis à jour : ' . $nouveau->label() . '.');

        return $retour;
    }
}