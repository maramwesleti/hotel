<?php

namespace App\Repository;
use App\Enum\StatutPaiement;

use App\Entity\Paiement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Paiement>
 */
class PaiementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Paiement::class);
    }

//    /**
//     * @return Paiement[] Returns an array of Paiement objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('p.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Paiement
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
    /** @return Paiement[] */
    public function findAdmin(?StatutPaiement $statut): array
    {
        $qb = $this->createQueryBuilder('p')
            ->join('p.reservation', 'r')->addSelect('r')
            ->join('r.user', 'u')->addSelect('u')
            ->join('r.chambre', 'c')->addSelect('c')
            ->orderBy('p.datePaiement', 'DESC');

        if ($statut !== null) {
            $qb->andWhere('p.statut = :statut')->setParameter('statut', $statut->value);
        }

        return $qb->getQuery()->getResult();
    }

    public function totalParStatut(StatutPaiement $statut): float
    {
        return (float) $this->createQueryBuilder('p')
            ->select('SUM(p.montant)')
            ->andWhere('p.statut = :statut')
            ->setParameter('statut', $statut->value)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Chiffre d'affaires (paiements réussis) des N derniers mois, mois courant inclus.
     * @return array<string,float> ex : ['2026-11' => 840.0, '2026-12' => 0.0]
     */
    public function chiffreAffairesParMois(int $nbMois = 12): array
    {
        $debut = (new \DateTimeImmutable('first day of this month midnight'))
            ->modify('-' . ($nbMois - 1) . ' months');

        $rows = $this->getEntityManager()->getConnection()->fetchAllKeyValue(
            "SELECT DATE_FORMAT(date_paiement, '%Y-%m') AS mois, SUM(montant) AS total
               FROM paiement
              WHERE statut = :statut AND date_paiement >= :debut
              GROUP BY mois",
            ['statut' => StatutPaiement::REUSSI->value, 'debut' => $debut->format('Y-m-d H:i:s')]
        );

        $result = [];
        for ($i = 0; $i < $nbMois; $i++) {
            $cle = $debut->modify("+$i months")->format('Y-m');
            $result[$cle] = round((float) ($rows[$cle] ?? 0), 2);
        }

        return $result;
    }

}
