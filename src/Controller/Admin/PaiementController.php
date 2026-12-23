<?php

namespace App\Controller\Admin;

use App\Entity\Paiement;
use App\Enum\StatutPaiement;
use App\Enum\StatutReservation;
use App\Repository\PaiementRepository;
use App\Service\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Exception\ApiErrorException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/paiements')]
#[IsGranted('ROLE_ADMIN')]
class PaiementController extends AbstractController
{
    #[Route('', name: 'admin_paiement_index', methods: ['GET'])]
    public function index(Request $request, PaiementRepository $repository): Response
    {
        $statut = StatutPaiement::tryFrom($request->query->getString('statut'));

        return $this->render('admin/paiement/index.html.twig', [
            'paiements' => $repository->findAdmin($statut),
            'statut' => $statut,
            'statuts' => StatutPaiement::cases(),
            'encaisse' => $repository->totalParStatut(StatutPaiement::REUSSI),
            'rembourse' => $repository->totalParStatut(StatutPaiement::REMBOURSE),
        ]);
    }

    #[Route('/{id}/rembourser', name: 'admin_paiement_refund', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function rembourser(Request $request, Paiement $paiement, StripeService $stripe, EntityManagerInterface $em): Response
    {
        $retour = $this->redirectToRoute('admin_paiement_index');

        if (!$this->isCsrfTokenValid('refund_' . $paiement->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide, remboursement refusé.');

            return $retour;
        }

        if ($paiement->getStatut() !== StatutPaiement::REUSSI || !$paiement->getStripePaymentIntentId()) {
            $this->addFlash('danger', 'Ce paiement ne peut pas être remboursé.');

            return $retour;
        }

        try {
            $stripe->rembourser($paiement);
        } catch (ApiErrorException) {
            $this->addFlash('danger', 'Stripe a refusé le remboursement. Réessayez ou utilisez le tableau de bord Stripe.');

            return $retour;
        }

        // Un client remboursé n'a plus de séjour à honorer
        $reservation = $paiement->getReservation();
        if (in_array($reservation->getStatut(), [StatutReservation::EN_ATTENTE, StatutReservation::CONFIRMEE], true)) {
            $reservation->annuler();
        }

        $em->flush();
        $this->addFlash('success', 'Paiement remboursé et réservation annulée.');

        return $retour;
    }
}