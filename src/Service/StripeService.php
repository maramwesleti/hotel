<?php

namespace App\Service;

use App\Entity\Paiement;
use App\Entity\Reservation;
use App\Enum\StatutPaiement;
use App\Enum\StatutReservation;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeService
{
    private StripeClient $stripe;

    public function __construct(
        string $stripeSecretKey,
        private string $stripeWebhookSecret,
        private EntityManagerInterface $em,
    ) {
        $this->stripe = new StripeClient($stripeSecretKey);
    }

    public function creerSessionCheckout(Reservation $reservation, Paiement $paiement, string $successUrl, string $cancelUrl): Session
    {
        $description = sprintf(
            'Chambre %s : du %s au %s',
            $reservation->getChambre()->getNumero(),
            $reservation->getDateArrivee()->format('d/m/Y'),
            $reservation->getDateDepart()->format('d/m/Y'),
        );

        return $this->stripe->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $reservation->getUser()->getEmail(),
            'client_reference_id' => (string) $reservation->getId(),
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $paiement->getDevise(),
                    // Stripe attend le montant en centimes
                    'unit_amount' => (int) round($paiement->getMontant() * 100),
                    'product_data' => ['name' => $description],
                ],
            ]],
            'metadata' => [
                'reservation_id' => (string) $reservation->getId(),
                'paiement_id' => (string) $paiement->getId(),
            ],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ]);
    }

    // Interroge directement Stripe : source fiable, contrairement au navigateur
    public function recupererSession(string $sessionId): Session
    {
        return $this->stripe->checkout->sessions->retrieve($sessionId);
    }

    // Vérifie la signature du webhook : lève une exception si le message ne vient pas de Stripe
    public function construireEvenement(string $payload, string $signature): Event
    {
        return Webhook::constructEvent($payload, $signature, $this->stripeWebhookSecret);
    }

    /**
     * Applique l'état d'une session Stripe à notre base.
     * Idempotent : peut être appelée plusieurs fois (webhook + page de succès) sans effet double.
     */
    public function appliquerSession(Session $session): void
    {
        $paiement = $this->em->getRepository(Paiement::class)->findOneBy(['stripeSessionId' => $session->id]);

        if (!$paiement || in_array($paiement->getStatut(), [StatutPaiement::REUSSI, StatutPaiement::REMBOURSE], true)) {
            return;
        }

        if ($session->payment_status === 'paid') {
            $paiement->setStatut(StatutPaiement::REUSSI);
            $paiement->setStripePaymentIntentId(is_string($session->payment_intent) ? $session->payment_intent : null);

            $reservation = $paiement->getReservation();
            if ($reservation->getStatut() === StatutReservation::EN_ATTENTE) {
                $reservation->setStatut(StatutReservation::CONFIRMEE);
            }
        } elseif ($session->status === 'expired') {
            $paiement->setStatut(StatutPaiement::ECHOUE);
        } else {
            return;
        }

        $this->em->flush();
    }
        /** Rembourse intégralement le paiement. L'appelant doit faire le flush. */
    public function rembourser(Paiement $paiement): void
    {
        $this->stripe->refunds->create(
            ['payment_intent' => $paiement->getStripePaymentIntentId()],
            // Clé d'idempotence : un double clic ne peut pas rembourser deux fois
            ['idempotency_key' => 'refund_paiement_' . $paiement->getId()]
        );

        $paiement->setStatut(StatutPaiement::REMBOURSE);
    }
}