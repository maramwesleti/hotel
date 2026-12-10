<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/clients')]
#[IsGranted('ROLE_ADMIN')]
class ClientController extends AbstractController
{
    #[Route('', name: 'admin_client_index', methods: ['GET'])]
    public function index(Request $request, UserRepository $repository): Response
    {
        $q = trim($request->query->getString('q'));

        return $this->render('admin/client/index.html.twig', [
            'clients' => $repository->searchClients($q),
            'q' => $q,
        ]);
    }

    #[Route('/{id}', name: 'admin_client_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(User $client): Response
    {
        // Cette page ne concerne que les clients, pas les administrateurs
        if (in_array('ROLE_ADMIN', $client->getRoles(), true)) {
            throw $this->createNotFoundException();
        }

        return $this->render('admin/client/show.html.twig', ['client' => $client]);
    }

    // Bloquer / débloquer : POST + jeton CSRF
    #[Route('/{id}/bloquer', name: 'admin_client_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggle(Request $request, User $client, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('toggle_client_' . $client->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide, action refusée.');

            return $this->redirectToRoute('admin_client_index');
        }

        if (in_array('ROLE_ADMIN', $client->getRoles(), true)) {
            $this->addFlash('danger', 'Impossible de bloquer un administrateur.');

            return $this->redirectToRoute('admin_client_index');
        }

        $client->setIsBlocked(!$client->isBlocked());
        $em->flush();

        $this->addFlash('success', $client->isBlocked() ? 'Client bloqué.' : 'Client débloqué.');

        return $this->redirectToRoute('admin_client_index');
    }
}