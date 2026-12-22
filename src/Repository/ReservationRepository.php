<?php

namespace App\Repository;
use App\Entity\User;
use App\Entity\Chambre;
use App\Enum\StatutReservation;
use Doctrine\DBAL\Types\Types;
use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

//    /**
//     * @return Reservation[] Returns an array of Reservation objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('r')
//            ->andWhere('r.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('r.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Reservation
//    {
//        return $this->createQueryBuilder('r')
//            ->andWhere('r.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
/**
 * Nombre de réservations actives qui chevauchent la période demandée.
 * Deux périodes se chevauchent si : début1 < fin2 ET fin1 > début2.
 * Départ le jour même de l'arrivée d'un autre client : autorisé.
 */
public function countChevauchements(Chambre $chambre, \DateTimeImmutable $arrivee, \DateTimeImmutable $depart): int
{
    return (int) $this->createQueryBuilder('r')
        ->select('COUNT(r.id)')
        ->andWhere('r.chambre = :chambre')
        ->andWhere('r.statut IN (:actifs)')
        ->andWhere('r.dateArrivee < :depart')
        ->andWhere('r.dateDepart > :arrivee')
        ->setParameter('chambre', $chambre)
        ->setParameter('actifs', [StatutReservation::EN_ATTENTE->value, StatutReservation::CONFIRMEE->value])
                ->setParameter('arrivee', $arrivee, Types::DATE_IMMUTABLE)
        ->setParameter('depart', $depart, Types::DATE_IMMUTABLE)
        ->getQuery()
        ->getSingleScalarResult();
}

/** @return Reservation[] */
public function findByUser(User $user): array
{
    return $this->createQueryBuilder('r')
        ->join('r.chambre', 'c')->addSelect('c')
        ->leftJoin('r.avis', 'a')->addSelect('a')
        ->andWhere('r.user = :user')
        ->setParameter('user', $user)
        ->orderBy('r.dateCreation', 'DESC')
        ->getQuery()
        ->getResult();
}

}
