<?php

namespace App\Controller\Client;

use App\Entity\Chambre;
use App\Repository\AvisRepository;
use App\Repository\ChambreRepository;
use App\Repository\ServiceRepository;
use App\Repository\TypeChambreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ChambreController extends AbstractController
{
    private const PAR_PAGE = 6;

    #[Route('/chambres', name: 'app_chambre_index', methods: ['GET'])]
    public function index(Request $request, ChambreRepository $chambres, TypeChambreRepository $types): Response
    {
        $q = $request->query;
        $arrivee = $this->parseDate($q->getString('arrivee'));
        $depart = $this->parseDate($q->getString('depart'));
        $erreur = null;

        // Si l'une des dates est fournie, les deux doivent être valides et cohérentes
        if ($q->getString('arrivee') !== '' || $q->getString('depart') !== '') {
            if (!$arrivee || !$depart || $depart <= $arrivee || $arrivee < new \DateTimeImmutable('today')) {
                $erreur = "Dates invalides : le départ doit suivre l'arrivée et ne peut pas être dans le passé.";
                $arrivee = $depart = null;
            }
        }

        $prixMin = $q->getString('prix_min');
        $prixMax = $q->getString('prix_max');

        $filtres = [
            'type' => $q->getInt('type') ?: null,
            'prixMin' => is_numeric($prixMin) ? (float) $prixMin : null,
            'prixMax' => is_numeric($prixMax) ? (float) $prixMax : null,
            'capacite' => $q->getInt('capacite') ?: null,
            'arrivee' => $arrivee,
            'depart' => $depart,
            'tri' => $q->getString('tri') === 'desc' ? 'desc' : 'asc',
        ];

        $page = max(1, $q->getInt('page', 1));
        $resultat = $chambres->search($filtres, $page, self::PAR_PAGE);

        return $this->render('chambre/index.html.twig', [
            'chambres' => $resultat,
            'total' => count($resultat),
            'page' => $page,
            'pages' => max(1, (int) ceil(count($resultat) / self::PAR_PAGE)),
            'types' => $types->findAll(),
            'erreur' => $erreur,
            'valeurs' => [
                'arrivee' => $arrivee?->format('Y-m-d'),
                'depart' => $depart?->format('Y-m-d'),
                'type' => $filtres['type'],
                'capacite' => $filtres['capacite'],
                'prix_min' => $filtres['prixMin'],
                'prix_max' => $filtres['prixMax'],
                'tri' => $filtres['tri'],
            ],
        ]);
    }

    #[Route('/chambres/{id}', name: 'app_chambre_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Chambre $chambre, AvisRepository $avis, ServiceRepository $services): Response
    {
        if (!$chambre->isDisponible()) {
            throw $this->createNotFoundException();
        }

        return $this->render('chambre/show.html.twig', [
            'chambre' => $chambre,
            'avis' => $avis->findApprovedByChambre($chambre),
            'moyenne' => $avis->moyenneByChambre($chambre),
            'services' => $services->findBy([], ['nom' => 'ASC']),
        ]);
    }

    // Accepte uniquement une vraie date au format AAAA-MM-JJ
    private function parseDate(string $valeur): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        return ($date && $date->format('Y-m-d') === $valeur) ? $date : null;
    }
}