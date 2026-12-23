<?php

namespace App\Controller\Admin;

use App\Entity\Avis;
use App\Repository\AvisRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/avis')]
#[IsGranted('ROLE_ADMIN')]
class AvisController extends AbstractController
{
    #[Route('', name: 'admin_avis_index', methods: ['GET'])]
    public function index(Request $request, AvisRepository $repository): Response
    {
        $filtre = $request->query->getString('filtre', 'attente');
        if (!in_array($filtre, ['attente', 'publies', 'tous'], true)) {
            $filtre = 'attente';
        }

        return $this->render('admin/avis/index.html.twig', [
            'avis' => $repository->findForAdmin($filtre),
            'filtre' => $filtre,
        ]);
    }

    // Publier / dépublier un avis
    #[Route('/{id}/publier', name: 'admin_avis_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggle(Request $request, Avis $avis, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('avis_toggle_' . $avis->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide, action refusée.');

            return $this->redirectToRoute('admin_avis_index');
        }

        $avis->setApproved(!$avis->isApproved());
        $em->flush();

        $this->addFlash('success', $avis->isApproved() ? 'Avis publié.' : 'Avis retiré de la publication.');

        return $this->redirectToRoute('admin_avis_index', ['filtre' => $request->query->getString('filtre', 'attente')]);
    }

    #[Route('/{id}/supprimer', name: 'admin_avis_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Avis $avis, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('avis_delete_' . $avis->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide, action refusée.');

            return $this->redirectToRoute('admin_avis_index');
        }

        $em->remove($avis);
        $em->flush();

        $this->addFlash('success', 'Avis supprimé. Le client pourra en déposer un nouveau.');

        return $this->redirectToRoute('admin_avis_index');
    }
}