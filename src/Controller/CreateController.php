<?php

namespace App\Controller;

use App\Entity\StoryHistory;
use App\Entity\StoryItems;
use App\Entity\StoryPhones;
use App\Entity\StoryStories;
use App\Repository\StoryStoriesRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Service\ErrorManager;
use App\Service\RedisService;
use DateTime;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

final class CreateController extends AbstractController
{

    #[Route('/create', name: 'app_create', methods:['POST'])]
    public function index(Request $request, EntityManagerInterface $entityManager, StoryStoriesRepository $storyRepository, ErrorManager $errorManager, LoggerInterface $log, RedisService $redisService): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if(empty($data)){
            return $errorManager->restError(451);
        }

        $story = new StoryStories();
        
        if(empty(intval($data["ad_id"] ?? 0))){
            return $errorManager->restError(452);
        }else{
            $story->setAdId($data['ad_id']);
        }

        if(empty(intval($data["user_id"] ?? 0))){
            return $errorManager->restError(453);
        }else{
            $story->setUserId($data['user_id']);
        }

        if(empty($data["story_name"])){
            return $errorManager->restError(454);
        }else{
             $story->setStoryName($data['story_name']);
        }
        if(empty($data["ad_url"])){
            return $errorManager->restError(476);
        }else{
             $story->setAdUrl($data['ad_url']);
        }

        // if(empty($data["phone"])){
        //     return $errorManager->restError(455);
        // }else{
        //      $story->setPhone($data["phone"]);
        // }

        if(empty($data["mini_image"])){
            return $errorManager->restError(456);
        }else{
           $story->setMiniImage($data['mini_image']);
        }
        
        if(empty($data["story_provincia"])){
            return $errorManager->restError(461);
        }else{
            $story->setStoryProvincia($data['story_provincia']);
        }
        if(empty($data["story_category"])){
            return $errorManager->restError(477);
        }else{
            $story->setStoryCategory($data['story_category']);
        }

        if(empty($data['ip'])){
            return $errorManager->restError(468);
        }

        if(!empty($data['story_city'])){
            $story->setStoryCity($data['story_city']);
        }
        
        // $exists = $storyRepository->findExists($data["phone"], $data['ad_id']);

        // if(isset($exists) && $exists->getPhone() == $data["phone"] ){
        //     return $errorManager->restError(457);
        // }
        // if(isset($exists) && $exists->getAdId() == $data["ad_id"] ){
        //     return $errorManager->restError(458);
        // }
        
        if(empty($data["phones"])){
            return $errorManager->restError(478);    
        }
        $existPhones= $entityManager->getRepository(StoryPhones::class)->checkphonesValid($data['phones']);
        
        if(count($existPhones)){
            $usedPhones = array_unique( array_column($existPhones, 'phone_number'));
            return $errorManager->restError(480, ['phones'=> implode(", ", $usedPhones)], data: $usedPhones);
        }
        
        $story->setPhone($data["phones"][0]);
        foreach($data['phones'] as $phone){
            $storyPhone = new StoryPhones();
            $storyPhone->setPhoneNumber($phone);
            $entityManager->persist($storyPhone);
            $story->addStoryPhone($storyPhone);
        }

        $story->setCreationDate( new DateTime("now"))->setLastChange(new DateTime("now"));

        $story_status = 0;
        
        if(isset($data['items']) && !empty($data['items'])){
            
            foreach($data['items'] as $item){
                $storyItem = new StoryItems();
                $file= explode('.',$item['item_link']);
                $extension = strtolower(end($file));

                if(in_array($extension,['jpg','png','webp']) && $item['item_type'] == 2 ){
                    return $errorManager->restError(481,['link' =>$item['item_link'], 'type' => 'image' ]);
                }

                if(in_array($extension,['mp4','avi','webm']) && $item['item_type'] == 1 ){
                    return $errorManager->restError(481, ['link' =>$item['item_link'], 'type' => 'video' ]);
                }
                
                $storyItem->setItemLink($item['item_link'])->setItemType($item['item_type'])->setLikes(0)->setItemCode(md5(md5(microtime(true).mt_Rand())));        
                if(!empty($item['item_status']) && $item['item_status'] == 1 ) {
                    $story_status = 1;
                    $storyItem->setItemStatus($item['item_status'])->setItemExpire(new Datetime("+1 day"));
                }else{
                    $storyItem->setItemStatus(0);
                }       
                $entityManager->persist($storyItem);
                $story->addStoryItem($storyItem);
                
            }
        }
        if($story_status == 1){
            $story->setExpirationDate(new Datetime("+1 day"));
        }else{
            $story->setExpirationDate( new DateTime("now"));
        }
        $story->setStoryStatus($story_status);
        // //$entityManager->persist($story);
        $storyHistory= new StoryHistory();
        $storyHistory->setActionDate(new DateTime("now")); 
        if(isset($data['created_by_admin'] ) && $data['created_by_admin']){
            $storyHistory->setAdminId($data['created_by_admin']);
        }
        
        $storyHistory->setIp($data['ip']);
        $storyHistory->setAfterObject($data);
        $storyHistory->setStoryAction("create-story");
        
        $story->addStoryHistory($storyHistory);
        $entityManager->persist($storyHistory);
        $entityManager->persist($story);
        $entityManager->flush();
        $storyData = []; // not autoactivated;
        if($story_status == 1 ){
            //auto approve
             $storyData = $story->getStory(["active","notexpired"]);
            //updating Json
            if($city = $story->getStoryCity()){
                $redisService->addStorytoCityListJson($city, $storyData);
            }
            $redisService->addStorytoProvinceListJson($story->getStoryProvincia(),$storyData);
        }

        $processedData = [
            'storyID' => $story->getId(),
            'processed_at' => date('Y-m-d H:i:s'),
            'storydata' => $storyData
            
        ];

        return $errorManager->ok(message: "Story Created", data: $processedData, status: 201);
    }
}
