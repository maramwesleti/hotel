<?php

namespace App\Controller\Admin;

use App\Entity\Service;
use App\Form\ServiceType;
use App\Repository\ServiceRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/service')]
#[IsGranted('ROLE_ADMIN')]
class ServiceController extends AbstractController
{
    private const DOSSIER = 'services';

    #[Route('/', name: 'admin_service_index', methods: ['GET'])]
    public function index(ServiceRepository $repository): Response
    {
        return $this->render('admin/service/index.html.twig', [
            'services' => $repository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'admin_service_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $service = new Service();
        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $fichiers = $form->get('imagesFiles')->getData() ?? [];

            // L'upload est obligatoire (cahier des charges)
            if (count($fichiers) === 0) {
                $form->get('imagesFiles')->addError(new FormError('Ajoutez au moins une image.'));
            } else {
                $noms = [];
                foreach ($fichiers as $fichier) {
                    $noms[] = $uploader->upload($fichier, self::DOSSIER);
                }

                $service->setImagesFromArray($noms); // implode
                $em->persist($service);
                $em->flush();

                $this->addFlash('success', 'Service créé avec succès.');

                return $this->redirectToRoute('admin_service_index');
            }
        }

        return $this->render('admin/service/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}', name: 'admin_service_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Service $service): Response
    {
        return $this->render('admin/service/show.html.twig', ['service' => $service]);
    }

    #[Route('/{id}/edit', name: 'admin_service_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Service $service, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $aSupprimer = $form->has('imagesToDelete') ? ($form->get('imagesToDelete')->getData() ?? []) : [];
            $nouveaux = $form->get('imagesFiles')->getData() ?? [];
            $restantes = array_values(array_diff($service->getImagesArray(), $aSupprimer));

            // Il doit toujours rester au moins une image
            if (count($restantes) + count($nouveaux) === 0) {
                $form->get('imagesFiles')->addError(new FormError('Le service doit garder au moins une image.'));
            } else {
                foreach ($aSupprimer as $nom) {
                    $uploader->remove($nom, self::DOSSIER);
                }
                foreach ($nouveaux as $fichier) {
                    $restantes[] = $uploader->upload($fichier, self::DOSSIER);
                }

                $service->setImagesFromArray($restantes); // implode
                $em->flush();

                $this->addFlash('success', 'Service modifié avec succès.');

                return $this->redirectToRoute('admin_service_index');
            }
        }

        return $this->render('admin/service/edit.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

    // POST uniquement + jeton CSRF obligatoire
    #[Route('/{id}/delete', name: 'admin_service_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Service $service, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        if (!$this->isCsrfTokenValid('delete_service_' . $service->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide, suppression refusée.');

            return $this->redirectToRoute('admin_service_index');
        }

        // Un service déjà utilisé dans une réservation ne peut pas être supprimé
        if (!$service->getReservations()->isEmpty()) {
            $this->addFlash('danger', 'Ce service est utilisé dans des réservations : suppression impossible.');

            return $this->redirectToRoute('admin_service_index');
        }

        foreach ($service->getImagesArray() as $nom) {
            $uploader->remove($nom, self::DOSSIER);
        }

        $em->remove($service);
        $em->flush();

        $this->addFlash('success', 'Service supprimé.');

        return $this->redirectToRoute('admin_service_index');
    }
}