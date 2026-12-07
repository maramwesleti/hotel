<?php
namespace App\Controller\Admin;

use App\Entity\TypeChambre;
use App\Form\TypeChambreType;
use App\Repository\TypeChambreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/type-chambre')]
#[IsGranted('ROLE_ADMIN')]
class TypeChambreController extends AbstractController
{
    #[Route('', name: 'admin_type_chambre_index', methods: ['GET'])]
    public function index(TypeChambreRepository $repository): Response
    {
        return $this->render('admin/type_chambre/index.html.twig', [
            'types' => $repository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'admin_type_chambre_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $em): Response
{
    $type = new TypeChambre();

    $form = $this->createForm(TypeChambreType::class, $type);

    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $em->persist($type);
        $em->flush();

        $this->addFlash('success', 'Type de chambre ajouté.');

        return $this->redirectToRoute('admin_type_chambre_index');
    }

    return $this->render('admin/type_chambre/new.html.twig', [
        'form' => $form,
    ]);
    if (form->isSubmitted()&&!form->isValid()) {
    dd((string) $form->getErrors(true));
}



}

#[Route('/{id}/modifier', name: 'admin_type_chambre_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
public function edit(Request $request, TypeChambre $type, EntityManagerInterface $em): Response
{
    $form = $this->createForm(TypeChambreType::class, $type);

    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $em->flush();

        $this->addFlash('success', 'Type de chambre modifié.');

        return $this->redirectToRoute('admin_type_chambre_index');
    }

    return $this->render('admin/type_chambre/edit.html.twig', [
        'type' => $type,
        'form' => $form,
    ]);
}





    #[Route('/{id}/supprimer', name: 'admin_type_chambre_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, TypeChambre $type, EntityManagerInterface $em): Response
    {
        // Protection CSRF sur l'action sensible
        if (!$this->isCsrfTokenValid('delete' . $type->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('admin_type_chambre_index');
        }

        // Un type utilisé par des chambres ne peut pas être supprimé
        if (!$type->getChambres()->isEmpty()) {
            $this->addFlash('danger', 'Impossible de supprimer : des chambres utilisent ce type.');

            return $this->redirectToRoute('admin_type_chambre_index');
        }

        $em->remove($type);
        $em->flush();
        $this->addFlash('success', 'Type de chambre supprimé.');

        return $this->redirectToRoute('admin_type_chambre_index');
    }
}

