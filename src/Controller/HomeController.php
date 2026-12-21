<?php

namespace App\Controller;

use App\Repository\AvisRepository;
use App\Repository\ChambreRepository;
use App\Repository\ServiceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(ChambreRepository $chambres, ServiceRepository $services, AvisRepository $avis): Response
    {
        return $this->render('home/index.html.twig', [
            'chambres' => $chambres->findBy(['disponible' => true], ['prixNuit' => 'DESC'], 3),
            'services' => $services->findBy([], ['id' => 'DESC'], 4),
            'avis' => $avis->findLatestApproved(3),
        ]);
    }
}