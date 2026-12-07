<?php

namespace App\Controller\Admin;

use App\Entity\Chambre;
use App\Form\ChambreType;
use App\Repository\ChambreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/chambre')]
#[IsGranted('ROLE_ADMIN')]
class ChambreController extends AbstractController
{
    #[Route('', name: 'admin_chambre_index', methods: ['GET'])]
    public function index(ChambreRepository $repository): Response
    {
        return $this->render('admin/chambre/index.html.twig', [
            'chambres' => $repository->findBy([], ['numero' => 'ASC']),
        ]);
    }

    #[Route('/nouvelle', name: 'admin_chambre_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        #[Autowire('%kernel.project_dir%/public/uploads/chambres')] string $uploadDir,
    ): Response {
        $chambre = new Chambre();

        $form = $this->createForm(ChambreType::class, $chambre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->mettreAJourImages($form, $request, $chambre, $slugger, $uploadDir);

            $em->persist($chambre);
            $em->flush();

            $this->addFlash('success', 'Chambre ajoutée.');

            return $this->redirectToRoute('admin_chambre_index');
        }

        return $this->render('admin/chambre/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_chambre_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(
        Request $request,
        Chambre $chambre,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        #[Autowire('%kernel.project_dir%/public/uploads/chambres')] string $uploadDir,
    ): Response {
        $form = $this->createForm(ChambreType::class, $chambre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->mettreAJourImages($form, $request, $chambre, $slugger, $uploadDir);

            $em->flush();

            $this->addFlash('success', 'Chambre modifiée.');

            return $this->redirectToRoute('admin_chambre_index');
        }

        return $this->render('admin/chambre/edit.html.twig', [
            'chambre' => $chambre,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_chambre_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Request $request,
        Chambre $chambre,
        EntityManagerInterface $em,
        #[Autowire('%kernel.project_dir%/public/uploads/chambres')] string $uploadDir,
    ): Response {
        if (!$this->isCsrfTokenValid('delete' . $chambre->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('admin_chambre_index');
        }

        // Une chambre avec des réservations ne peut pas être supprimée
        if (!$chambre->getReservations()->isEmpty()) {
            $this->addFlash('danger', 'Impossible de supprimer : des réservations utilisent cette chambre.');

            return $this->redirectToRoute('admin_chambre_index');
        }

        foreach ($chambre->getImagesArray() as $image) {
            $this->supprimerFichier($uploadDir, $image);
        }

        $em->remove($chambre);
        $em->flush();

        $this->addFlash('success', 'Chambre supprimée.');

        return $this->redirectToRoute('admin_chambre_index');
    }

    /**
     * Supprime les images cochées, enregistre les nouvelles,
     * puis réécrit la chaîne "a.jpg,b.jpg" dans l'entité.
     */
    private function mettreAJourImages(
        FormInterface $form,
        Request $request,
        Chambre $chambre,
        SluggerInterface $slugger,
        string $uploadDir,
    ): void {
        $images = $chambre->getImagesArray();

        // 1. Images existantes à supprimer (cases à cocher du template)
        $aSupprimer = $request->request->all('supprimer_images');
        foreach ($images as $image) {
            if (in_array($image, $aSupprimer, true)) {
                $this->supprimerFichier($uploadDir, $image);
            }
        }
        $images = array_values(array_diff($images, $aSupprimer));

        // 2. Nouvelles images
        /** @var UploadedFile[] $fichiers */
        $fichiers = $form->get('imageFiles')->getData() ?? [];
        foreach ($fichiers as $fichier) {
            $nomBase = $slugger->slug(pathinfo($fichier->getClientOriginalName(), PATHINFO_FILENAME));
            $nouveauNom = $nomBase . '-' . uniqid() . '.' . $fichier->guessExtension();

            $fichier->move($uploadDir, $nouveauNom);
            $images[] = $nouveauNom;
        }

        $chambre->setImagesFromArray($images);
    }

    private function supprimerFichier(string $dossier, string $nom): void
    {
        $chemin = $dossier . '/' . basename($nom);

        if (is_file($chemin)) {
            unlink($chemin);
        }
    }
}