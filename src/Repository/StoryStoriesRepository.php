<?php

namespace App\Repository;

use App\Entity\StoryStories;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\LoggerInterface;
use DateTime;

/**
 * @extends ServiceEntityRepository<StoryStories>
 */
class StoryStoriesRepository extends ServiceEntityRepository
{
    private $logger;
    public function __construct(ManagerRegistry $registry, LoggerInterface $logger)
    {
        parent::__construct($registry, StoryStories::class);
        $this->logger = $logger;
    }

    public function existsStoriesWithPhones($phones, $adId, $userId ){
        $dateThreshold = new \DateTime('-48 hours');

    }

    public function findExists ($phone, $adId){
        $dateThreshold = new \DateTime('-48 hours');

        $queryb = $this->createQueryBuilder("s");
        $queryb->where(
            $queryb->expr()->orX(
                    $phone ? $queryb->expr()->eq('s.phone', ':phone') : null,
                    $adId ? $queryb->expr()->eq('s.ad_id', ':adId') : null
            ));
        $queryb->andWhere("s.story_status in(:storyStatus)")
               ->andWhere("s.expiration_date >= :limitDate" );
        $queryb->setParameter("phone", $phone)
               ->setParameter("adId", $adId)
               ->setParameter("storyStatus", [1,2,4])
               ->setParameter("limitDate", $dateThreshold);   
        $result = $queryb->getQuery()->setMaxResults(1)->getOneOrNullResult();
        if($result){
            $this->logger->info($result->getId());
        }
        return $result;
    }

    public function findbyActivebyAdID($adId, $userId = 0){

        $dateThreshold = new \DateTime('2 days ago');
        
        $qb=$this->createQueryBuilder('s');
        $qb->where("s.ad_id = :adId");
        if($userId){
            $qb->andWhere("s.user_id = :userID");
        }
        $qb->andWhere("s.story_status = 1")
           ->andwhere("s.expiration_date >= :limitDate")
           ->setParameter("adId", $adId);
        if($userId){
            $qb->setParameter("userID", $userId);
        }
        $qb->setParameter("limitDate", $dateThreshold)
           ->orderBy("s.id", "DESC");
        $result = $qb->getQuery()->setMaxResults(1)->getOneOrNullResult();
        return $result;
    }

     public function findbySuspendedbyAdID($adId, $userId = 0){

        $dateThreshold = new \DateTime('2 days ago');
        
        $qb=$this->createQueryBuilder('s');
        $qb->where("s.ad_id = :adId");
        if($userId){
            $qb->andWhere("s.user_id = :userID");
        }
        $qb->andWhere("s.story_status = 5")
           ->andwhere("s.expiration_date >= :limitDate")
           ->setParameter("adId", $adId);
        if($userId){
            $qb->setParameter("userID", $userId);
        }
        $qb->setParameter("limitDate", $dateThreshold)
           ->orderBy("s.id", "DESC");
        $result = $qb->getQuery()->setMaxResults(1)->getOneOrNullResult();
        return $result;
    }

    public function findPendingStories(): array
    {
        return $this->createQueryBuilder('s')
            ->innerJoin('s.storyItems', 'i') // Assuming you have a OneToMany relation
            ->andWhere('i.item_status = :status')
            ->setParameter('status', 0)
            ->groupBy('s.id')
            ->getQuery()
            ->getResult();
    }

    public function getUserStories($userId): array
    {
       $twoDaysAgo = new \DateTime('2 days ago');

        $qb= $this->createQueryBuilder('s');
        
        $qb->innerJoin('s.storyItems', 'i')
            ->where($qb->expr()->orX(
                $qb->expr()->eq("i.item_status", 0),
                $qb->expr()->andX(
                    $qb->expr()->gt("s.expiration_date",':twoDaysAgo'),
                    $qb->expr()->eq("i.item_status", 1)
                )
            ))
            ->andWhere('s.user_id = :userid')
            ->setParameter('userid', $userId)
            ->setParameter('twoDaysAgo', $twoDaysAgo);

            return $qb->getQuery()->getResult();
        
    }

    public function findActiveStories($city = "" , $province = "" , $user = 0, $ad = 0, $expirationMin = new Datetime('now'), $expirationMax = null){
        
        $result = $this->createQueryBuilder('s')
                    ->innerJoin('s.storyItems', 'i') // Assuming you have a OneToMany relation
                    ->andWhere('i.item_status = :status')
                    ->setParameter('status', 1);

       
        $result->andWhere('i.item_expire >= :expmin')->setParameter("expmin", $expirationMin);
        
        if($expirationMax){
            $result->andWhere('i.item_expire <= :expmax')->setParameter("expmax", $expirationMax);
        }

        if(!empty($city)){
            $result->andWhere('s.story_city = :city')->setParameter("city",$city);
        }
        
        if(!empty($province)){
            $result->andWhere('s.story_provincia = :province')->setParameter("province", $province);
        }

        if(!empty($user)){
            $result->andWhere('s.user_id = :user')->setParameter("user", $user);
        }
        
        if(!empty($ad)){
            $result->andWhere('s.ad_id = :ad')->setParameter("ad", $ad);
        }

        return $result->groupBy('s.id')
               ->getQuery()
               ->getResult();
    }

    //    /**
    //     * @return StoryStories[] Returns an array of StoryStories objects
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

    //    public function findOneBySomeField($value): ?StoryStories
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
