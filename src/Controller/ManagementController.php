<?php

namespace App\Controller;

use App\Entity\StoryStories;
use App\Repository\StoryStoriesRepository;
use App\Repository\StoryItemsRepository;
use App\Service\ErrorManager;
use App\Service\RedisService;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use DateTime;
use Psr\Log\LoggerInterface;

final class ManagementController extends AbstractController
{
    /**
     * Request data for read endpoints: query string first-class, JSON body still accepted
     * so existing POST clients keep working during the migration to GET.
     */
    private function payload(Request $request): array
    {
        $body = json_decode($request->getContent(), true);

        return array_merge($request->query->all(), is_array($body) ? $body : []);
    }

    #[Route('/management/', name: 'app_management', methods:['GET'])]
    public function index(): JsonResponse
    {
        return $this->json([
            'endpoints' => ["management/pending"=>[
                                "requestJSON"=>[
                                    "ip"=>"ipAddresPV4/IPV6",
                                    "created_by_admin"=>"idAdmin(number)"
                                ],
                                "response"=>[
                                    "code" => [200 => "success", "4xx" =>"error"],
                                    "data" => "list of Stories that have pending items each story lists all pending items",
                                ]

                        ],
                        "management/active/" => [
                                "requestJSON"=>[
                                    "ip"=>"ipAddresPV4/IPV6",
                                    "created_by_admin"=>"idAdmin(number)",
                                    "provincia"=>22,
                                    "expiration_min"=>"2025-05-30T09:25:37+00:00",
                                    "expiration_max"=>"2025-05-31T09:25:37+00:00"
                                ],
                                "response"=>[
                                    "code" => [200 => "success", "4xx" =>"error"],
                                    "data" => "list of Stories that matches the filters",
                                ] 
                        ],
                        "/management/getstory/{storyid}" =>[
                                "requestJSON" => [
                                    "ip" => "ipAddresPV4/IPV6",
                                    "created_by_admin" => "idAdmin(number)"
                                ],
                                "response" => [
                                    "code" => [200 => "success", "4xx" =>"error"],
                                    "data" => "list of Stories that have pending items each story lists all pending items",
                                ]
                            ], 

                        "management/{storyid}/approve", "management/{storyid}/deny", "management/{storyid}/removeItems"]
        ]);
    }

    #[Route('/management/pending',name:'pending_stories',methods:['GET', 'POST'])]
    public function pending(Request $request, EntityManagerInterface $entity, ErrorManager $err, LoggerInterface $logger):JsonResponse
    {
        $data = $this->payload($request);

        if(empty($data)){
            return $err->restError(451);
        }

        if( empty($data['ip'])){
            return $err->restError(468);

        }
        if( empty($data['created_by_admin'])){
            return $err->restError(475);
            
        } 
        StoryStories::setLogger($logger);  
        $stories = $entity->getRepository(StoryStories::class)->findPendingStories();
        $dumpData = [];
        foreach($stories as $story){
            $dumpData[] = $story->getStory(["pending"]);
        }

        return $err->ok(data: $dumpData);
    }

    #[Route('/management/active',name:'active_stories',methods:['GET', 'POST'])]
    public function managementActive(Request $request, EntityManagerInterface $entity, ErrorManager $err):JsonResponse
    {
        $data = $this->payload($request);
        if( empty($data['ip'])){
            return $err->restError(468);

        }

        if( empty($data['created_by_admin'])){
            return $err->restError(475);
            
        }
        $city = (empty($data['city']))? "" : $data['city'];
        $province = (empty($data['provincia']))? "" : $data['provincia'];
        $user = (empty($data['user_id']))? 0 : $data['user_id'];
        $ad = (empty($data['ad_id']))? 0 : $data['ad_id'];
        try {
            $expirationMin = new DateTime(empty($data['expiration_min']) ? "now" : $data['expiration_min']);
            $expirationMax = empty($data['expiration_max']) ? null : new DateTime($data['expiration_max']);
        } catch (\Exception $e) {
            return $err->restError(451);
        }
        $stories = $entity->getRepository(StoryStories::class)->findActiveStories($city , $province ,$user , $ad, $expirationMin, $expirationMax );
        
        $dumpData = [];
        
        foreach($stories as $story){
            $dumpData[] = $story->getStory();
        }
        return $err->ok(data: $dumpData);
    }

    #[Route('/management/{storyid}/getstory',name:'get_Story',methods:['GET', 'POST'])]
    public function managementGetStory(Request $request, string $storyid, EntityManagerInterface $entity, ErrorManager $err):JsonResponse
    {
        $data = $this->payload($request);
        if( empty($data['ip'])){
            return $err->restError(468);

        }
        if( empty($storyid) || !intval($storyid)){
            return $err->restError(459);

        }

        if( empty($data['created_by_admin'])){
            return $err->restError(475);
            
        }   

        $story = $entity->getRepository(StoryStories::class)->find($storyid);
        if(!$story){
            return $err->restError(460, ['id'=> $storyid]);            
        }

        return $err->ok(data: $story->getStory());
    }

    #[Route('/management/{storyid}/approve', name: 'app_update_status', methods:['POST'])]
    public function approve( Request $request, string $storyid, EntityManagerInterface $entityInterface, StoryStoriesRepository $storyRepository, StoryItemsRepository $itemRepos, ErrorManager $errorManager, RedisService $redisService): JsonResponse
    {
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

        if(empty($data['created_by_admin'])){
            return $errorManager->restError(467);
        }

        if(empty($data['ip'])){
            return $errorManager->restError(468);
        }

        $previousState = $story->getStory();

        $status = "Unchanged";

        foreach( $data['items'] as $item){
            $storyitem = $itemRepos->find($item["item_id"])->setItemStatus(intval($item['item_status']));
            if(intval($item['item_status']) == 1 ){
                $storyitem->setItemExpire(new Datetime("+1 day"));
                $story->setExpirationDate(new DateTime("+1 day"));
                $status = "Approved";
            }
            $entityInterface->persist($storyitem);
        }

        if($status == "Approved"){
            $story->setLastChange(new DateTime("now"))->setStoryStatus(1);
        }

        $entityInterface->persist($story);
        //$entityInterface->flush();
        $storyHistory = $story->addHistory($story,"ChangeStatus",$data["ip"], $previousState, $data['created_by_admin']);
        $story->addStoryHistory($storyHistory);
        $entityInterface->persist($storyHistory);
        $entityInterface->flush();
        
        $storyData = $story->getStory(["active","notexpired"]);
        //updating Json
        if($city = $story->getStoryCity()){
            $redisService->addStorytoCityListJson($city,$storyData);
        }

        $redisService->addStorytoProvinceListJson($story->getStoryProvincia(),$storyData);
        
        return $errorManager->ok(message: "Status change " . $status . " for story " . $story->getId() ); 
        // return $this->json([
        //     'storyID' => $story->getId(),
        //     'action' => 'Aproved',
        //     $storyData
        // ]);
    }
    
    #[Route('/management/{storyid}/disable',name:"app_update_disable", methods:['POST'])]
    public function disable(Request $request, string $storyid, EntityManagerInterface $entityInterface, StoryStoriesRepository $storyRepository, StoryItemsRepository $itemsRepo, ErrorManager $errorManager, RedisService $redisService):JsonResponse{
        
        $data = json_decode($request->getContent(), true);
        if(empty($storyid)){
            return $errorManager->restError(459);
        }

        $story = $storyRepository->find($storyid);

        if(empty($story)){
            return $errorManager->restError(460,["id" => $storyid]);
        }
        $city = $story->getStoryCity();
        $province = $story->getStoryProvincia();
         $previousState = $story->getStory();
        //
        $story->setStoryStatus(2);//disabled

        $itemsRepo->disableItemsforStory($storyid);
        $story->setLastChange(new DateTime("now"));
        $storyHistory = $story->addHistory($story,"ChangeStatus",$data["ip"], $previousState, $data['created_by_admin']);
        $story->addStoryHistory($storyHistory);
        $entityInterface->persist($storyHistory);
       
        $entityInterface->persist($story);
        $entityInterface->flush();
        
       //$redisService->addToCityList("barcelona",3);
       $redisService->removeStoryfromCityListJson($city, $storyid);
       $redisService->removeStoryfromProvinceListJson($province, $storyid);

        return $errorManager->ok(message: "Story Disabled");
    }


}
