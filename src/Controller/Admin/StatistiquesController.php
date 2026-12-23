<?php

namespace App\Controller\Admin;

use App\Enum\StatutPaiement;
use App\Enum\StatutReservation;
use App\Repository\AvisRepository;
use App\Repository\ChambreRepository;
use App\Repository\PaiementRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class StatistiquesController extends AbstractController
{
    #[Route('/admin/statistiques', name: 'admin_stats', methods: ['GET'])]
    public function index(
        ReservationRepository $reservations,
        PaiementRepository $paiements,
        AvisRepository $avis,
        UserRepository $users,
        ChambreRepository $chambres,
    ): Response {
        $parStatut = $reservations->compterParStatut();
        $labelsStatut = [];
        $valeursStatut = [];
        foreach (StatutReservation::cases() as $statut) {
            $labelsStatut[] = $statut->label();
            $valeursStatut[] = $parStatut[$statut->value] ?? 0;
        }

        $ca = $paiements->chiffreAffairesParMois(12);
        $labelsCa = array_map(
            fn (string $mois) => \DateTimeImmutable::createFromFormat('!Y-m', $mois)->format('m/Y'),
            array_keys($ca)
        );

        $totalChambres = $chambres->count([]);
        $occupees = $reservations->compterChambresOccupees(new \DateTimeImmutable('today'));

        return $this->render('admin/stats/index.html.twig', [
            'nbClients' => $users->compterClients(),
            'nbReservations' => array_sum($parStatut),
            'caTotal' => $paiements->totalParStatut(StatutPaiement::REUSSI),
            'caMois' => end($ca) ?: 0.0,
            'occupees' => $occupees,
            'totalChambres' => $totalChambres,
            'tauxOccupation' => $totalChambres > 0 ? (int) round($occupees / $totalChambres * 100) : 0,
            'noteMoyenne' => $avis->moyenneGlobale(),
            'avisEnAttente' => $avis->compterEnAttente(),
            'topChambres' => $reservations->topChambres(5),
            'labelsStatut' => $labelsStatut,
            'valeursStatut' => $valeursStatut,
            'labelsCa' => $labelsCa,
            'valeursCa' => array_values($ca),
        ]);
    }
}