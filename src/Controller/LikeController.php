<?php

namespace App\Controller;

use App\Service\ErrorManager;
use App\Service\RedisService;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\StoryItems;
use App\Entity\StoryLikes;
use DateTime;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class LikeController extends AbstractController
{
    #[Route('/like', name: 'app_like', methods:['POST'])]
    public function index(Request $request, EntityManagerInterface $entity, RedisService $redis, ErrorManager $errorManager): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
       
        $item = $entity->getRepository(StoryItems::class)->findOneBy(['item_code'=> $data['code']]);
        if(!$item){
            return $errorManager->restError(470);
        }

        if(!filter_var($data['ip'], FILTER_VALIDATE_IP)){
            return $errorManager->restError(463);
        }
        
        $like = $entity->getRepository(StoryLikes::class)->findOneBy(['item_code'=> $data['code'], 'ip' => $data['ip']]);
        
       // return $this->json([$item->getStoryId()->getId(),$item->getId()]);
        $now = new DateTime("now");    
        $seconds = $item->getItemExpire()->getTimestamp() - $now->getTimestamp();

        if($like){
            $action= "remove";
          //  return $errorManager->restError(462,["itemID" => $item->getId(), 'ip' => $data['ip'] ]);
             $item->setLikes(intval($item->getLikes()) - 1);
            $item->removeStoryLike($like);
            $entity->remove($like);
        }else{
            $action = "add";
            $like = new StoryLikes();
            $like->setIp($data['ip']);
            $like->setItemCode($data['code']);
            $like->setLikeDate(new DateTime("now"));
            
            $entity->persist($like);
            $item->addStoryLike($like);
            $item->setLikes(intval($item->getLikes()) + 1);
            
        }
        $entity->persist($item);
        $entity->flush();
        if($action == "add"){
            $redis->addLikeforIP( $data['ip'], $item->getId(),  $item->getItemExpire()->getTimestamp());
            $redis->updateStoryItemLikes($item->getStoryId()->getId(), $item->getId(), $seconds);
        }else{
            $redis->removeLikeforIP( $data['ip'], $item->getId(),  $item->getItemExpire()->getTimestamp());
            $redis->updateStoryItemLikesRem($item->getStoryId()->getId(), $item->getId(), $seconds);
        }
        
        
        return $errorManager->ok(data:[ "itemId" => $item->getId(), "storyId" => $item->getStoryId()->getId(), "action"=> $action]);
    }
}
