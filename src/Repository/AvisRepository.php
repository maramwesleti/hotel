<?php

namespace App\Repository;
use App\Entity\Chambre;
use App\Entity\Avis;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Avis>
 */
class AvisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Avis::class);
    }

//    /**
//     * @return Avis[] Returns an array of Avis objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('a.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Avis
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
/** @return Avis[] */
public function findApprovedByChambre(Chambre $chambre, int $limit = 10): array
{
    return $this->createQueryBuilder('a')
        ->join('a.reservation', 'r')->addSelect('r')
        ->join('r.user', 'u')->addSelect('u')
        ->andWhere('r.chambre = :chambre')
        ->andWhere('a.approved = :ok')
        ->setParameter('chambre', $chambre)
        ->setParameter('ok', true)
        ->orderBy('a.dateCreation', 'DESC')
        ->setMaxResults($limit)
        ->getQuery()
        ->getResult();
}

public function moyenneByChambre(Chambre $chambre): ?float
{
    $moyenne = $this->createQueryBuilder('a')
        ->select('AVG(a.note)')
        ->join('a.reservation', 'r')
        ->andWhere('r.chambre = :chambre')
        ->andWhere('a.approved = :ok')
        ->setParameter('chambre', $chambre)
        ->setParameter('ok', true)
        ->getQuery()
        ->getSingleScalarResult();

    return $moyenne !== null ? round((float) $moyenne, 1) : null;
}

/** @return Avis[] */
public function findLatestApproved(int $limit = 3): array
{
    return $this->createQueryBuilder('a')
        ->join('a.reservation', 'r')->addSelect('r')
        ->join('r.user', 'u')->addSelect('u')
        ->andWhere('a.approved = :ok')
        ->setParameter('ok', true)
        ->orderBy('a.dateCreation', 'DESC')
        ->setMaxResults($limit)
        ->getQuery()
        ->getResult();
}
    /** @return Avis[] */
    public function findForAdmin(string $filtre): array
    {
        $qb = $this->createQueryBuilder('a')
            ->join('a.reservation', 'r')->addSelect('r')
            ->join('r.user', 'u')->addSelect('u')
            ->join('r.chambre', 'c')->addSelect('c')
            ->orderBy('a.dateCreation', 'DESC');

        if ($filtre === 'attente') {
            $qb->andWhere('a.approved = :ok')->setParameter('ok', false);
        } elseif ($filtre === 'publies') {
            $qb->andWhere('a.approved = :ok')->setParameter('ok', true);
        }

        return $qb->getQuery()->getResult();
    }

    public function compterEnAttente(): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->andWhere('a.approved = :ok')->setParameter('ok', false)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function moyenneGlobale(): ?float
    {
        $moyenne = $this->createQueryBuilder('a')
            ->select('AVG(a.note)')
            ->andWhere('a.approved = :ok')->setParameter('ok', true)
            ->getQuery()
            ->getSingleScalarResult();

        return $moyenne === null ? null : round((float) $moyenne, 1);
    }
}
