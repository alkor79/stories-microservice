<?php

namespace App\Controller;

use App\Attribute\Audited;
use App\Entity\StoryStories;
use App\Entity\StoryHistory;
use App\Entity\StoryItems;
use App\Entity\StoryPhones;
use App\Repository\StoryStoriesRepository;
use App\Repository\StoryItemsRepository;
use App\Service\DateTimeHelper;
use App\Service\ErrorManager;
use App\Service\RedisService;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class UpdateController extends AbstractController
{

    #[Audited]
    #[Route('/update', name: 'app_update', methods:['GET'])]
    public function index(Request $request, EntityManagerInterface $entityInterface, StoryStoriesRepository $storyRepository): JsonResponse
    {
        return $this->json([
            'routes' => 'approve/deny/change/addItem',
            'exemple' => 'update/approve/{ID}',
        ]);
    }


    // POST kept temporarily while the backend migrates to PATCH
    #[Route('/update/changedetails', name: 'app_update_status_details_adid', methods:['PATCH', 'POST'])]
    public function changedetails( Request $request, EntityManagerInterface $entityInterface, StoryStoriesRepository $storyRepository, StoryItemsRepository $itemRepos, ErrorManager $errorManager, RedisService $redisService): JsonResponse
    {
        $status = "ChangeDetails";
        $data = json_decode($request->getContent(), true);
        if(empty($data)){
             return $errorManager->restError(451);
        }

        if(empty($data['ad_id'])){
            return $errorManager->restError(452);
        }

        $story = $storyRepository->findbyActivebyAdID($data['ad_id'], $data["user_id"] ?? 0);

        if(empty($story)){
            return $errorManager->restError(460,["id" => $data['ad_id']]);
        }
        $previousState = $story->getStory();
        $data['created_by_admin'] = $data['created_by_admin'] ?? 0;
        $changed = false;
        if(isset($data['story_name']) && $data['story_name']){
            $story->setStoryName($data['story_name']);
            $changed = true;
        }
        if(isset($data['mini_image']) && $data['mini_image']){
            $story->setMiniImage($data['mini_image']);
            $changed = true;
        }
        
        if(!$changed){
            return $errorManager->restError(450);
        }        
        //$story->setLastChange(new DateTime("now"));

        $entityInterface->persist($story);
        //$entityInterface->flush();
        $storyHistory = $this->addHistory($story,$status,$data["ip"],$previousState, $data['created_by_admin']);
        $story->addStoryHistory($storyHistory);
        $entityInterface->persist($storyHistory);
        $entityInterface->flush();
        
        $storyData = $story->getStory(["active","notexpired"]);
        //updating Json
        if($city = $story->getStoryCity()){
            $redisService->addStorytoCityListJson($city,$storyData);
        }

        $redisService->addStorytoProvinceListJson( $story->getStoryProvincia(),$storyData);

        return $errorManager->ok(message: " Changed details for story  " . $story->getId() );
    }
    

    #[Route('/update/{storyid}/details', name: 'app_update_status_details', methods:['PATCH', 'POST'])]
    public function details( Request $request, string $storyid, EntityManagerInterface $entityInterface, StoryStoriesRepository $storyRepository, StoryItemsRepository $itemRepos, ErrorManager $errorManager, RedisService $redisService): JsonResponse
    {
        $status = "ChangeDetails";
        $data = json_decode($request->getContent(), true);
        if(empty($data)){
             return $errorManager->restError(451);
        }

        if(empty($storyid)){
            return $errorManager->restError(459);
        }

        $story = $storyRepository->find($storyid);
        if(empty($story)){
            return $errorManager->restError(460,["id" => $storyid]);
        }
        $previousState = $story->getStory();
        $data['created_by_admin'] = $data['created_by_admin'] ?? 0;
        $changed = false;
        if(!empty($data['story_name'])){
            $story->setStoryName($data['story_name']);
            $changed = true;
        }
        if(!empty($data['mini_image'])){
            $story->setMiniImage($data['mini_image']);
            $changed = true;
        }
        
        if(!$changed){
            return $errorManager->restError(450);
        }        
        //$story->setLastChange(new DateTime("now"));

        $entityInterface->persist($story);
        //$entityInterface->flush();
        $storyHistory = $this->addHistory($story,$status,$data["ip"],$previousState, $data['created_by_admin']);
        $story->addStoryHistory($storyHistory);
        $entityInterface->persist($storyHistory);
        $entityInterface->flush();
        
        $storyData = $story->getStory(["active","notexpired"]);
        //updating Json
        if($city = $story->getStoryCity()){
            $redisService->addStorytoCityListJson($city,$storyData);
        }

        $redisService->addStorytoProvinceListJson( $story->getStoryProvincia(),$storyData);

        return $errorManager->ok(message: " Changed details for story  " . $story->getId() );
    }
    
    #[Route('/update/{adid}/changelocation', name:'app_change_location', methods:['PATCH', 'POST'])]
    public function changeProvinceCity(Request $request, string $adid, EntityManagerInterface $entityInterface, StoryStoriesRepository $storyRepository, StoryItemsRepository $itemsRepo, ErrorManager $errorManager, RedisService $redisService):JsonResponse
    {
        $status = "changelocation";
        $data = json_decode($request->getContent(), true);
        if(empty($data)){
             return $errorManager->restError(451);
        }
        $data['created_by_admin'] = (isset($data['created_by_admin']))?$data['created_by_admin']:0;
        if(empty($data['ad_id']) || (empty($data['user_id']) && $data['created_by_admin']== 0) ){
            return $errorManager->restError(484);
        }
        $user_id = ($data['created_by_admin'])? 0 : $data["user_id"]; // 0 = no owner filter (admin)

        $story = $storyRepository->findbyActivebyAdID($data['ad_id'],  $user_id);

        if(empty($story)){
            return $errorManager->restError(460, ["id" => $data['ad_id']]);
        }

        $previousState = $story->getStory();
        
        $changedProvince = $changedCity = false;

        $oldProvincia = $oldCity = false;

        // Any field that is not sent keeps its current value.
        $newCategory = $data['categoria'] ?? $story->getStoryCategory();
        $newProvincia = $data['provincia'] ?? $story->getStoryProvincia();
        $newCity = array_key_exists('city', $data) ? $data['city'] : $story->getStoryCity();

        if($newCategory != $story->getStoryCategory()){
            $story->setStoryCategory($newCategory);
            $changedProvince = true;
            $changedCity = true;
        }
        if($newProvincia != $story->getStoryProvincia()){
            $oldProvincia = $story->getStoryProvincia();
            $story->setStoryProvincia($newProvincia);
            $changedProvince = true;
        }

        if($newCity != $story->getStoryCity()){
            $oldCity = $story->getStoryCity(); // the old city, read before it is replaced
            $story->setStoryCity($newCity);
            $changedCity = true;
        }

         if(!$changedProvince && !$changedCity){
            return $errorManager->restError(450);
        }
        $entityInterface->persist($story);
        $storyHistory = $this->addHistory($story, $status, $data["ip"], $previousState, $data['created_by_admin']);
        $story->addStoryHistory($storyHistory);
        $entityInterface->persist($storyHistory);
        $entityInterface->flush();

        $storyData = $story->getStory(["active","notexpired"]);
        
        if($oldProvincia){
            $redisService->removeStoryfromProvinceListJson($oldProvincia, $story->getID());
        }

        if($oldCity){
            $redisService->removeStoryfromCityListJson($oldCity, $story->getID());
        }

        $redisService->addStorytoProvinceListJson($story->getStoryProvincia(),$storyData);

        if($story->getStoryCity()){
             $redisService->addStorytoCityListJson($story->getStoryCity(),$storyData);
        }

        return $errorManager->ok(message: "Change Story Location");
    }


    
    #[Route('/update/{storyid}/additems',name:'app_add_items',methods:['POST'])]
    public function addItems(Request $request, string $storyid, EntityManagerInterface $entity, ErrorManager $err, DateTimeHelper $dtHelp, RedisService  $redisService):JsonResponse
    {
         if(empty($storyid)){
            return $err->restError(459);
        }
        $data = json_decode($request->getContent(),true);

        if(empty($data)){
            return $err->restError(451);
        }

        if(empty($data['items'])){
            return $err->restError(486);
        }

        $story = $entity->getRepository(StoryStories::class)->find($storyid);

        if(!$story){
            return $err->restError(460, ['id' => $storyid]);
        }

        if($story->getStoryStatus() == 2 ){ //story rejected
            return $err->restError(465);
        }
        $actives  = $entity->getRepository(StoryItems::class)->countActiveItems($storyid);
        $pending = $entity->getRepository(StoryItems::class)->countPendingItems($storyid);
        //return $this->json([$actives]);

        $added = 0;
       
       // return $this->json([$actives, $data]);
        
        if($actives + count($data['items']) > 10){
            return $err->restError(466,['active' => $actives, 'new'=> count($data['items']) ]);
        }

        $before = $story->getStory();
        
        $activateStory = 0;
        $newExpiratondate = new DateTime("+1 day");
        foreach($data['items'] as $item){
            if(empty($item['item_link']) || empty($item['item_type']) || !in_array($item['item_type'],[1,2]) ){
                return $err->restError(464);
            }
            $status = (!empty($item['item_status']))?$item['item_status']: 0;
            $storyItem = new StoryItems();
            $storyItem->setItemLink($item['item_link'])->setItemType($item['item_type'])->setItemCode(md5(md5(microtime(true).mt_Rand())))->setItemStatus($status)->setLikes(0);
            
             if($status == 1){
                $storyItem->setItemExpire($newExpiratondate);
                $activateStory = 1;
                $actives++;
            }else{
                $pending++;
            }

            $entity->persist($storyItem);
            $added ++;
            $story->addStoryItem($storyItem);
            if($status == 1){
                $storyItem->setItemExpire($newExpiratondate);
                $activateStory = 1;
            }
        }
        
        if($activateStory){ // approved, expired, edited
            $story->setStoryStatus(1)->setExpirationDate($newExpiratondate)->setLastChange(new DateTime("now")); //change story to edited
        }

        $history = $this->addHistory($story, 'added Items',  $data['ip'], $before, $data['created_by_admin']);
        $story->addStoryHistory($history);
        $entity->persist($history);
        $entity->persist($story);
        $entity->flush();

        if($activateStory){
           $storyData = $story->getStory(["active","notexpired"]);
            $redisService->addStorytoProvinceListJson($story->getStoryProvincia(),$storyData);

            if($story->getStoryCity()){
                $redisService->addStorytoCityListJson($story->getStoryCity(),$storyData);
            }
        }
        return $err->ok(message: $added . " Item(s) added ", data:['active_items' => $actives,  'pending_items' => $pending  , 'added'=> $added] );
    }
    #[Audited]
    #[Route('/update/{userid}/getphones', name:'app_get_phone_for_user',methods:['GET'])]
    public function getUserPhones(string $userid, EntityManagerInterface $ent, ErrorManager $err, DateTimeHelper $dh):JsonResponse
    {
        $sql = "
            SELECT 
                sp.phone_number, 
                sp.story, 
                ss.story_status, 
                ss.expiration_date
            FROM 
                story_phones sp
            LEFT JOIN 
                story_stories ss ON sp.story = ss.id
            WHERE 
                ss.user_id = :userId
        ";
       
         $phones = $ent->getConnection()->prepare($sql)->executeQuery(['userId' => $userid])->fetchAllAssociative();
         return $err->ok(data:$phones);
    }

    #[Route('/update/{userid}/getstories', name:'app_get_stories_for_user',methods:['GET'])]
    public function getUserStories(string $userid, EntityManagerInterface $ent, ErrorManager $err, DateTimeHelper $dh):JsonResponse
    {
       $stories = $ent->getRepository(StoryStories::class)->getUserStories($userid);
       
       $rejected_stories = $ent->getRepository(StoryStories::class)->getRejectedStories($userid);
       $storyList = [];
       foreach($stories as $story){
        $currentStory = $story->getStory();
        
        $currentStory['items'] = array_filter($currentStory['items'],function($item){
            return $item['item_status'] != 4;
        });
         $currentStory['items'] = array_values( $currentStory['items'] );
        
        array_walk( $currentStory['items'], function(&$item)use($dh){
            if(($item['item_status']== 1) && $dh->isExpired($item['item_expire'])){
                $item['time_left'] = "Expired";
            }else if($item['item_status'] == 1){
                $item['time_left'] = $dh->getTimeLeftText(new DateTime("now") , $item['item_expire'] );
            }else{
                $item['time_left'] = "";
            }
            if( $item['item_status'] == 1 && $dh->canReactivate($item['item_expire'])){
                $item['reactivable']= 1;
            }else{
                $item['reactivable'] = 0;
            }
        });
       
        $storyList[] = $currentStory;
       } 



       return $this->json($storyList);
    }
    

    #[Route('/update/searchitem', name:'app_search_item', methods:['GET'])]
    public function searchItem(Request $request, EntityManagerInterface $entity, RedisService $redis, ErrorManager $err, DateTimeHelper $dh ):JsonResponse
    {
        // GET: the link comes from the query string; a JSON body is still accepted for existing clients
        $body = json_decode($request->getContent(), true);
        $link = $request->query->get('item_link') ?? (is_array($body) ? ($body['item_link'] ?? null) : null);
        if(empty($link)){
            return $err->restError(470);
        }
        $item = $entity->getRepository(StoryItems::class)->findItemBy('item_link', $link);
        if($item){
            $output['item_id']      = $item->getId();
            $output['item_status']  = $item->getItemStatus();
            $output['item_expire']  = $item->getItemExpire();
            $output['item_code']    = $item->getItemCode();
            
            $story = $item->getStoryID();
            $output['story_id']     = $story->getID();
            $output['story_status'] = $story->getStoryStatus();
            $output['user_id'] = $story->getUserId();
            return $err->ok(data: $output);
        }
        return $err->restError(470);
    }

    #[Route('/update/replaceitem', name:'app_replace_item', methods:['PATCH', 'POST'])]
    public function replaceItem(Request $request, EntityManagerInterface $entity, RedisService $redis, ErrorManager $err, DateTimeHelper $dh ):JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if($data['old_link']){
            $item = $entity->getRepository(StoryItems::class)->findItemBy('item_link', $data['old_link']);
        }
        if($item  && !$data['new_link']){
           return $err->restError(470); 
        }

        if($item){
            $story = $item->getStoryID();
            $before = $story->getStory(); 
            $item->setItemLink($data['new_link']);
            $entity->persist($item);
            $history = $this->addHistory($story, 'replace_item', $data["ip"], $before, $data['created_by_admin']);
            $entity->persist($history);
            $story->addStoryHistory($history);
            $entity->persist($story);
            $entity->flush();

            $output['item_id']      = $item->getId();
            $output['item_status']  = $item->getItemStatus();
            $output['item_expire']  = $item->getItemExpire();
            $output['item_code']    = $item->getItemCode();
            $output['story_id']     = $story->getID();
            $output['story_status'] = $story->getStoryStatus();
            $output['user_id'] = $story->getUserId();
            
            if($item->getItemStatus() == 1 && !$dh->isExpired($item->getItemExpire())){
                
                $storyData = $story->getStory(["active","notexpired"]);
                //updating Json
                if($city = $story->getStoryCity()){
                    $redis->addStorytoCityListJson($city, $storyData);
                }

                $redis->addStorytoProvinceListJson($story->getStoryProvincia(), $storyData);
            }
            return $err->ok(data: $output);
        }
        return $err->restError(470);
    }

    // POST kept temporarily while the backend migrates to DELETE
    #[Route('/update/{storyid}/delete/{itemid}', name:'app_delete_item', methods:['DELETE', 'POST'])]
    public function delete(Request $request, string $storyid, string $itemid, EntityManagerInterface $entity, RedisService $redis, ErrorManager $err, DateTimeHelper $dh ):JsonResponse
    {
        // DELETE bodies are dropped by some proxies/clients, so query-string values are accepted too
        $body = json_decode($request->getContent(), true);
        $data = array_merge($request->query->all(), is_array($body) ? $body : []);
        if(empty($storyid)){
            return $err->restError(459);
        }

        $item = $entity->getRepository(StoryItems::class)->find($itemid);
        if(empty($item)){
            return $err->restError(470);
        }

        $story = $item->getStoryId();

        if(empty($story) || $story->getId() != $storyid){
            return $err->restError(460, ["id" => $storyid]);
        }

        if($data["created_by_admin"] == 0 && $story->getUserId() != $data['user_id']){
             return $err->restError(483);
        }

        $before = $story->getStory();
        
        $refreshRedis =($item->getItemStatus() == 1)? 1:0;
        $item->setItemStatus(4);//soft removed 
        $entity->persist($item);

        //dd([$story, 'delete_item', $data["ip"], $before, $data['created_by_admin']]);

        $history = $this->addHistory($story, 'delete_item', $data["ip"], $before, $data['created_by_admin']);
        $entity->persist($history);
        $story->addStoryHistory($history);
        $entity->persist($story);
        $entity->flush();
        if($refreshRedis){
            $storyData = $story->getStory(["active","notexpired"]);
            //updating Json
            if($city = $story->getStoryCity()){
                $redis->addStorytoCityListJson($city, $storyData);
            }

            $redis->addStorytoProvinceListJson($story->getStoryProvincia(), $storyData);
        }

         return $err->ok(message: "Item Removed" );
    }

    #[Route('/update/deletestorybyphones', name:'app_delete_story_by_hone', methods:['POST'])]
    public function deleteStorybyPhones(Request $request, EntityManagerInterface $entity, RedisService $redis, ErrorManager $err, DateTimeHelper $dh ):JsonResponse
    {
         $data = json_decode($request->getContent(), true);
        if(empty($data)){
            return $err->restError(451);
        }

        //get stories that have the phone in list, there are active, and not current ad_id
        $storyList = $entity->getRepository(StoryPhones::class)->checkphonesValid($data['phones']);
       
        $storyList = array_filter($storyList, function($row) use($data){
            return $row['ad_id'] != $data['ad_id']; 
        });
       if(!empty($storyList)){
            $existingPhones = array_unique(array_column($storyList,"phone_number")); 
            $existingListings = array_unique(array_column($storyList,"ad_id")); 
           
            $story = $entity->getRepository(StoryStories::class)->findbyActivebyAdID($data['ad_id']);
            if($story->getStoryStatus() == 1){
                $before = $story->getStory();
                $story->setStoryStatus(4);//deleted
                $entity->getRepository(StoryItems::class)->disableItemsforStory($story->getId());
                $entity->persist($story);
                $history = $this->addHistory($story, 'delete_story_by_Phone', $data["ip"], $before, $data['created_by_admin'], "Phones: " . implode(",",$existingPhones) . '; ADIDS:' . implode(",",$existingListings));
                $story->addStoryHistory($history);
                $entity->persist($history);
                $entity->persist($story);
                $entity->flush();
                $redis->removeStoryfromCityListJson($story->getStoryCity(), $story->getId());
                $redis->removeStoryfromProvinceListJson($story->getStoryProvincia(), $story->getId());  

                return $err->ok(message:"Story REmoved");
            }
       }
        return $err->ok(message:"There are no Changes Required");
    }

    
    #[Route('/update/suspend', name:'app_suspend', methods:['POST'])]
    public function suspendStory(Request $request, EntityManagerInterface $entity, RedisService $redis, ErrorManager $err, DateTimeHelper $dh ):JsonResponse
    {
         $data = json_decode($request->getContent(), true);
        if(empty($data)){
             return $err->restError(451);
        }
        $data['created_by_admin'] = (isset($data['created_by_admin']))?$data['created_by_admin']:0;
        if(empty($data['ad_id']) || (empty($data['user_id']) && $data['created_by_admin']== 0) ){
            return $err->restError(484);
        }
        $user_id = ($data['created_by_admin'])? 0 : $data["user_id"]; // 0 = no owner filter (admin)

        $story = $entity->getRepository(StoryStories::class)->findbyActivebyAdID($data['ad_id'],  $user_id);
        if(empty($story)){
            return $err->restError(460, ["id" => $data['ad_id']]);
        }
        $before = $story->getStory();

        if($story->getStoryStatus() != 1){
            return $err->restError(485, data: ["story_status"=> $story->getStoryStatus()]);
        }

        
        $story->setStoryStatus(5);//Suspended
        $entity->getRepository(StoryItems::class)->suspendItemsforStory($story->getId());
        $entity->persist($story);
        $history = $this->addHistory($story, 'suspended', $data["ip"], $before, $data['created_by_admin'], "Lost Image Verification");
        $story->addStoryHistory($history);
        $entity->persist($history);
        $entity->persist($story);
        $entity->flush();
        $redis->removeStoryfromCityListJson($story->getStoryCity(), $story->getId());
        $redis->removeStoryfromProvinceListJson($story->getStoryProvincia(), $story->getId());  

        return $err->ok(message:"Story Suspended");
    
    }

    #[Route('/update/reactivate', name:'app_reactivate_story', methods:['POST'])]
    public function reactivateStory(Request $request, EntityManagerInterface $entity, RedisService $redis, ErrorManager $err, DateTimeHelper $dh ):JsonResponse
    {
         $data = json_decode($request->getContent(), true);
        if(empty($data)){
             return $err->restError(451);
        }
        $data['created_by_admin'] = (isset($data['created_by_admin']))?$data['created_by_admin']:0;
        if(empty($data['ad_id']) || (empty($data['user_id']) && $data['created_by_admin']== 0) ){
            return $err->restError(484);
        }
        $user_id = ($data['created_by_admin'])? 0 : $data["user_id"]; // 0 = no owner filter (admin)

        $story = $entity->getRepository(StoryStories::class)->findbySuspendedbyAdID($data['ad_id'],  $user_id);
        if(empty($story)){
            return $err->restError(460, ["id" => $data['ad_id']]);
        }
        $before = $story->getStory();
        if($story->getStoryStatus() != 5){
            return $err->restError(485, data: ["story_status"=> $story->getStoryStatus()]);
        }

        
        $story->setStoryStatus(1);//Suspended
        $entity->getRepository(StoryItems::class)->reactivateItemsforStory($story->getId());
        $entity->persist($story);
        $history = $this->addHistory($story, 'suspended', $data["ip"], $before, $data['created_by_admin'], "Lost Image Verification");
        $story->addStoryHistory($history);
        $entity->persist($history);
        $entity->persist($story);
        $entity->flush();
        $storyData = $story->getStory(["active","notexpired"]);
        $redis->addStorytoCityListJson($story->getStoryCity(), $storyData );
        $redis->addStorytoProvinceListJson($story->getStoryProvincia(), $storyData );  

        return $err->ok(message:"Story Reactivated");
    
    }


    #[Route('/update/{storyid}/reactivate/{itemid}', name:'app_reactivate', methods:['POST'])]
    public function reactivate(Request $request, string $storyid, string $itemid, EntityManagerInterface $entity, RedisService $redis, ErrorManager $err, DateTimeHelper $dh ):JsonResponse
    {
         $data = json_decode($request->getContent(), true);
        if(empty($storyid)){
            return $err->restError(459);
        }
        
        $item = $entity->getRepository(StoryItems::class)->find($itemid);
        if(empty($item)){
            return $err->restError(470);
        }

        $story = $item->getStoryId();

        if(empty($story) || $story->getId() != $storyid){
            return $err->restError(460, ["id" => $storyid]);
        }

        if($data["created_by_admin"] == 0 && $story->getUserId() != $data['user_id']){
             return $err->restError(483);
        }

        if($item->getItemStatus() != 1  || !$dh->canReactivate($item->getItemExpire())){
            return $err->restError(470);
        }
        
        $before = $story->getStory();
        
         $activeItems = [];
     
        $activeItems = array_filter($before['items'], function($oldItem) use($dh){

            return ($oldItem['item_status'] == 1 && !empty($oldItem['item_expire']) && !$dh->isExpired($oldItem['item_expire']));
        });

       
        if(count( $activeItems) >= 10){ //there are already 10 
            return $err->restError(479);
        }

        // return $this->json($before);
        $newExpiration = new DateTime("+1 day");
        $output['time_left']    = $dh->getTimeLeftText(new dateTime("now"), $newExpiration);
        $output['item_expire']  = $newExpiration;
        $output['item_id']      = $item->getId();
        
        $story->setStoryStatus(1)->setExpirationDate($newExpiration)->setLastChange(new DateTime("now"));
        $item->setItemExpire($newExpiration)->setLikes(0);
        $entity->persist($item);
        $history= $this->addHistory($story, 'reactivate', $data["ip"], $before, $data['created_by_admin']);
        $entity->persist($history);       
        $story->addStoryHistory($history);

        $entity->persist($story);
     
        $entity->flush();

        $storyData = $story->getStory(["active","notexpired"]);
        //updating Json
        if($city = $story->getStoryCity()){
            $redis->addStorytoCityListJson($city, $storyData);
        }

        $redis->addStorytoProvinceListJson($story->getStoryProvincia(), $storyData);

        return $err->ok(message: "Story <<" .$story->getStoryName() ."<< reactivated", data: $output);
    }

    public function addHistory($story, $actionState,  $ip, $previousState = [], $admin = 0, $additionalInformations = ""){
        
        $currentState = $story->getStory();
        
        $storyHistory= new StoryHistory();

        $storyHistory->setActionDate(new DateTime("now")); 
        
        if($admin){
            $storyHistory->setAdminId($admin);
        }
        
        $storyHistory->setIp($ip);
        $storyHistory->setAfterObject($currentState);
        $storyHistory->setBeforeObject($previousState);
        $storyHistory->setStoryAction($actionState);
        $storyHistory->setAditionalInfo($additionalInformations);
        
        return $storyHistory;
    }

    private function updateRedisLists($newCity, $newProvince,  StoryStories $story, RedisService $redis, $newCategory = 0){
        $storyData = $story->getStory(["active","notexpired"]);

        if($newCity !=$story->getStoryCity() || ($newCategory != 0 && $newCategory != $story->getStoryCategory())){
             $redis->addStorytoCityListJson($newCity, $storyData);
        }

        if($newProvince !=$story->getStoryCity() || ($newCategory != 0 && $newCategory != $story->getStoryCategory())){
             $redis->addStorytoProvinceListJson($newProvince, $storyData);
        }

    }
    
    
  
}
