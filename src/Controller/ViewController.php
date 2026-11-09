<?php

namespace App\Controller;

use App\Entity\StoryItems;
use App\Entity\StoryViews;
use App\Repository\StoryItemsRepository;
use App\Service\ErrorManager;
use App\Service\RedisService;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ViewController extends AbstractController
{
    #[Route('/view', name: 'app_view', methods:['POST'])]
    public function index(Request $request, EntityManagerInterface $entity, ErrorManager $errorManager, RedisService $redis): JsonResponse
    {
         $data = json_decode($request->getContent(), true);
       
        $item = $entity->getRepository(StoryItems::class)->findOneBy(['item_code'=> $data['code']]);
        if(!$item){
            return $errorManager->restError(470);
        }

        $view = new StoryViews();
        $view->setIp($data['ip']);
        $view->setItemCode($data['code']);
        $view->setViewDate(new DateTime("now"));
        $entity->persist($view);
        $item->addStoryView($view);
        $entity->persist($item);
        $entity->flush();
        
        $redis->addViewforIP($data['ip'], $item->getId(), $item->getItemExpire()->getTimestamp());

        return $errorManager->ok(message:"view Added for " . $item->getId(), data: ["itemid" => $item->getId(), 'code' => $data['code']]);
    }
}
