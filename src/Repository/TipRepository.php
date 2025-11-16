<?php

namespace App\Repository;

use App\Entity\Tip;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Tip>
 */
class TipRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tip::class);
    }

       /**
        * @return Tip[] Returns an array of Tip objects
        */
       public function findByMonth(int $month): array
       {
            return $this->createQueryBuilder('t')
                ->andWhere('JSON_CONTAINS(t.months, :month) = 1')
                ->setParameter('month', json_decode($month))
                ->getQuery()
                ->getResult()
            ;
       }

    //    public function findOneBySomeField($value): ?Tip
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
