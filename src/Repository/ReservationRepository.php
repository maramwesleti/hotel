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
    /** @return Reservation[] */
    public function searchAdmin(?string $q, ?StatutReservation $statut): array
    {
        $qb = $this->createQueryBuilder('r')
            ->join('r.user', 'u')->addSelect('u')
            ->join('r.chambre', 'c')->addSelect('c')
            ->orderBy('r.dateCreation', 'DESC');

        if ($statut !== null) {
            $qb->andWhere('r.statut = :statut')->setParameter('statut', $statut->value);
        }

        if ($q !== null && $q !== '') {
            $conditions = 'u.nom LIKE :q OR u.prenom LIKE :q OR u.email LIKE :q OR c.numero LIKE :q';
            if (ctype_digit($q)) {
                $conditions .= ' OR r.id = :id';
                $qb->setParameter('id', (int) $q);
            }
            // Requête paramétrée : la saisie n'est jamais concaténée dans le SQL
            $qb->andWhere($conditions)
                ->setParameter('q', '%' . addcslashes($q, '%_') . '%');
        }

        return $qb->getQuery()->getResult();
    }

    /** @return array<string,int> nombre de réservations par statut (clé = valeur de l'enum) */
    public function compterParStatut(): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.statut AS statut, COUNT(r.id) AS total')
            ->groupBy('r.statut')
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach ($rows as $row) {
            $cle = $row['statut'] instanceof StatutReservation ? $row['statut']->value : (string) $row['statut'];
            $result[$cle] = (int) $row['total'];
        }

        return $result;
    }

    /** Chambres occupées un jour donné (réservations confirmées) */
    public function compterChambresOccupees(\DateTimeImmutable $jour): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(DISTINCT c.id)')
            ->join('r.chambre', 'c')
            ->andWhere('r.statut = :confirmee')
            ->andWhere('r.dateArrivee <= :jour AND r.dateDepart > :jour')
            ->setParameter('confirmee', StatutReservation::CONFIRMEE->value)
            ->setParameter('jour', $jour, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return array<int, array{numero: string, total: int|string}> */
    public function topChambres(int $limite = 5): array
    {
        return $this->createQueryBuilder('r')
            ->select('c.numero AS numero, COUNT(r.id) AS total')
            ->join('r.chambre', 'c')
            ->andWhere('r.statut IN (:ok)')
            ->setParameter('ok', [StatutReservation::CONFIRMEE->value, StatutReservation::TERMINEE->value])
            ->groupBy('c.id, c.numero')
            ->orderBy('total', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getArrayResult();
    }

}
