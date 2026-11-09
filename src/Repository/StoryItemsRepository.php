<?php

namespace App\Repository;

use App\Entity\StoryItems;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StoryItems>
 */
class StoryItemsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StoryItems::class);
    }
    /**
     * @return true or false disable all Items from a story
     */
    public function disableItemsforStory($storyId){
        return $this->createQueryBuilder("i")
                        ->update()
                        ->set("i.item_status", 2)
                         ->set("i.likes", 0)
                        ->where("i.story_id = (:storyId)")
                        ->setParameter("storyId", $storyId)
                        ->getQuery()
                        ->execute();
    }
    public function suspendItemsforStory($storyId){
        return $this->createQueryBuilder("i")
                        ->update()
                        ->set("i.item_status", 5)
                        ->where("i.story_id = (:storyId)")
                        ->andwhere("i.item_status = 1")
                        ->setParameter("storyId", $storyId)
                        ->getQuery()
                        ->execute();
    }

    public function reactivateItemsforStory($storyId){
        return $this->createQueryBuilder("i")
                        ->update()
                        ->set("i.item_status", 1)
                        ->where("i.story_id = (:storyId)")
                        ->andwhere("i.item_status = 5")
                        ->setParameter("storyId", $storyId)
                        ->getQuery()
                        ->execute();
    }
    
    public function countActiveItems($storyId){
        return $this->createQueryBuilder("i")
                ->select('count(i.id)')
                 ->where("i.story_id = (:storyId)")
                 ->andWhere("i.item_status = 1")
                 ->andWhere('i.item_expire > CURRENT_DATE()')
                 ->setParameter("storyId", $storyId)
                 ->getQuery()
                 ->getSingleScalarResult();
    }

    public function countPendingItems($storyId){
        return $this->createQueryBuilder("i")
                ->select('count(i.id)')
                 ->where("i.story_id = (:storyId)")
                 ->andWhere("i.item_status = 0")
                 ->setParameter("storyId", $storyId)
                 ->getQuery()
                 ->getSingleScalarResult();
    }
    public function findItemBy($field, $value){
        $qb = $this->createQueryBuilder('i');
        $qb->select("i")
            ->where('i.' . $field . ' = :var')
            ->setParameter('var', $value);
        return $qb->getQuery()->getOneOrNullResult();
    }

    public function activateLastTenItems($storyId){
        return 1;
    }

//    /**
//     * @return StoryItems[] Returns an array of StoryItems objects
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

//    public function findOneBySomeField($value): ?StoryItems
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
