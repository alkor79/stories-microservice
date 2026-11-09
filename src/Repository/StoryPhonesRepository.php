<?php

namespace App\Repository;

use App\Entity\StoryPhones;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\DBAL\ArrayParameterType;

/**
 * @extends ServiceEntityRepository<StoryPhones>
 */
class StoryPhonesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StoryPhones::class);
    }

    public function checkphonesValid($phones){
        $twoDaysAgo = new \DateTime('2 days ago');
        $query = $this->getEntityManager()->createQuery('SELECT sp.phone_number, ss.ad_id  FROM App\Entity\storyPhones sp   LEFT JOIN sp.story ss  WHERE sp.phone_number IN (:phones)   AND ss.story_status IN (0,1) AND ss.expiration_date > :twoDaysAgo ');
        $query->setParameter('phones', $phones);
        $query->setParameter('twoDaysAgo', $twoDaysAgo);
        return $query->getResult();
    }
//    /**
//     * @return StoryPhones[] Returns an array of StoryPhones objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('s.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?StoryPhones
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
