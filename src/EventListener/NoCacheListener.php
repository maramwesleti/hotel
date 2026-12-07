<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

// Empêche le navigateur de garder en cache les pages privées
// (sinon le bouton "retour" réaffiche la page après la déconnexion)
#[AsEventListener(event: KernelEvents::RESPONSE)]
class NoCacheListener
{
    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();

        if (preg_match('#^/(admin|compte|mes-reservations|reservation|avis|paiement)#', $path)) {
            $response = $event->getResponse();
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }
    }
}

