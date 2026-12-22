<?php

namespace App\Controller;

use App\Entity\Paiement;
use App\Entity\Reservation;
use App\Enum\StatutPaiement;
use App\Enum\StatutReservation;
use App\Service\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PaiementController extends AbstractController
{
    #[Route('/paiement/reservation/{id}/payer', name: 'app_paiement_checkout', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function checkout(Request $request, Reservation $reservation, EntityManagerInterface $em, StripeService $stripe): Response
    {
        // Le client ne peut payer que SA réservation
        if ($reservation->getUser()?->getId() !== $this->getUser()?->getId()) {
            throw $this->createAccessDeniedException();
        }

        $retour = $this->redirectToRoute('app_reservation_show', ['id' => $reservation->getId()]);

        if (!$this->isCsrfTokenValid('pay_' . $reservation->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide, paiement refusé.');

            return $retour;
        }

        if ($reservation->getStatut() !== StatutReservation::EN_ATTENTE || $reservation->estPayee()) {
            $this->addFlash('warning', 'Cette réservation ne peut pas être payée.');

            return $retour;
        }

        $paiement = new Paiement();
        $paiement->setReservation($reservation);
        $paiement->setMontant($reservation->getPrixTotal()); // montant décidé par le serveur
        $paiement->setDevise('eur');
        $em->persist($paiement);
        $em->flush(); // pour obtenir l'identifiant du paiement

        try {
            $session = $stripe->creerSessionCheckout(
                $reservation,
                $paiement,
                $this->generateUrl('app_paiement_succes', ['id' => $paiement->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
                $this->generateUrl('app_paiement_annule', ['id' => $paiement->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
            );
        } catch (ApiErrorException) {
            $paiement->setStatut(StatutPaiement::ECHOUE);
            $em->flush();
            $this->addFlash('danger', 'Le service de paiement est momentanément indisponible. Réessayez plus tard.');

            return $retour;
        }

        $paiement->setStripeSessionId($session->id);
        $em->flush();

        return new RedirectResponse($session->url, 303);
    }

    #[Route('/paiement/succes/{id}', name: 'app_paiement_succes', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function succes(Paiement $paiement, StripeService $stripe): Response
    {
        $reservation = $paiement->getReservation();

        if ($reservation->getUser()?->getId() !== $this->getUser()?->getId()) {
            throw $this->createAccessDeniedException();
        }

        // Si le webhook n'est pas encore arrivé, on interroge directement Stripe
        if ($paiement->getStatut() === StatutPaiement::EN_ATTENTE && $paiement->getStripeSessionId()) {
            try {
                $stripe->appliquerSession($stripe->recupererSession($paiement->getStripeSessionId()));
            } catch (ApiErrorException) {
                // on affichera « en cours de confirmation »
            }
        }

        return $this->render('paiement/succes.html.twig', [
            'paiement' => $paiement,
            'reservation' => $reservation,
        ]);
    }

    #[Route('/paiement/annule/{id}', name: 'app_paiement_annule', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function annule(Paiement $paiement): Response
    {
        $reservation = $paiement->getReservation();

        if ($reservation->getUser()?->getId() !== $this->getUser()?->getId()) {
            throw $this->createAccessDeniedException();
        }

        $this->addFlash('warning', 'Paiement annulé. Votre réservation reste en attente, vous pouvez payer plus tard.');

        return $this->redirectToRoute('app_reservation_show', ['id' => $reservation->getId()]);
    }

    // Appelé par Stripe (route publique) : la sécurité repose sur la SIGNATURE, pas sur la session
    #[Route('/paiement/webhook', name: 'app_paiement_webhook', methods: ['POST'])]
    public function webhook(Request $request, StripeService $stripe): Response
    {
        try {
            $event = $stripe->construireEvenement(
                $request->getContent(),
                (string) $request->headers->get('Stripe-Signature')
            );
        } catch (\UnexpectedValueException | SignatureVerificationException) {
            return new Response('Signature invalide', Response::HTTP_BAD_REQUEST);
        }

        if (in_array($event->type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired'], true)) {
            $stripe->appliquerSession($event->data->object);
        }

        return new Response('OK');
    }
}