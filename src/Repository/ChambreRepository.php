<?php

namespace App\Repository;

use App\Entity\Chambre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Enum\StatutReservation;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @extends ServiceEntityRepository<Chambre>
 */
class ChambreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Chambre::class);
    }

//    /**
//     * @return Chambre[] Returns an array of Chambre objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('c.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Chambre
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
/**
 * Recherche des chambres selon les critères du client.
 * $f peut contenir : type, prixMin, prixMax, capacite, arrivee, depart, tri ('asc' ou 'desc')
 */
public function search(array $f, int $page = 1, int $parPage = 6): Paginator
{
    $qb = $this->createQueryBuilder('c')
        ->join('c.typeChambre', 't')
        ->addSelect('t')
        ->andWhere('c.disponible = :dispo')
        ->setParameter('dispo', true);

    if (!empty($f['type'])) {
        $qb->andWhere('t.id = :type')->setParameter('type', $f['type']);
    }
    if (isset($f['prixMin'])) {
        $qb->andWhere('c.prixNuit >= :prixMin')->setParameter('prixMin', $f['prixMin']);
    }
    if (isset($f['prixMax'])) {
        $qb->andWhere('c.prixNuit <= :prixMax')->setParameter('prixMax', $f['prixMax']);
    }
    if (!empty($f['capacite'])) {
        $qb->andWhere('c.capacite >= :capacite')->setParameter('capacite', $f['capacite']);
    }

    // Dates : on exclut les chambres qui ont une réservation active chevauchant la période
    if (!empty($f['arrivee']) && !empty($f['depart'])) {
        $qb->andWhere('c.id NOT IN (
                SELECT IDENTITY(r.chambre) FROM App\Entity\Reservation r
                WHERE r.statut IN (:actifs) AND r.dateArrivee < :depart AND r.dateDepart > :arrivee
            )')
            ->setParameter('actifs', [StatutReservation::EN_ATTENTE->value, StatutReservation::CONFIRMEE->value])
            ->setParameter('arrivee', $f['arrivee'], Types::DATE_IMMUTABLE)
            ->setParameter('depart', $f['depart'], Types::DATE_IMMUTABLE);
    }

    // Le sens du tri vient d'une liste blanche : jamais directement de l'URL
    $qb->orderBy('c.prixNuit', ($f['tri'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC');

    $qb->setFirstResult(($page - 1) * $parPage)->setMaxResults($parPage);

    return new Paginator($qb);
}

}
