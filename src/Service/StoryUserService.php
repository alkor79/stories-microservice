<?php
namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use App\Service\RedisService;
use Psr\Log\LoggerInterface;
use App\Entity\StoryItems;
use App\Entity\StoryHistory;
use DateTime;

class StoryUserService{

     public function __construct(private EntityManagerInterface $entity, private  RedisService $redis,  private LoggerInterface $log, private ErrorManager $err,  private DateTimeHelper $dh) {
    }

    public function updatePath($old,$new):bool {
        error_log('StoryUserService::changePath executed');    
        $this->log->info('Changing path', ['old' => $old, 'new' => $new]);
            
        $items = [];
        if($old){
            $items = $this->entity->getRepository(StoryItems::class)->findBy(['item_link' => $old]);
        }
        if($items){
            $outputs=[];
            foreach($items as $item){
                $story = $item->getStoryID();
                $before = $story->getStory(); 
                $item->setItemLink($new);
                $this->entity->persist($item);
                $history = $this->addHistory($story, 'replace_item', "N/A", $before, '0');
                $this->entity->persist($history);
                $story->addStoryHistory($history);
                $this->entity->persist($story);
                $this->entity->flush();
                $output=[];
                $output['item_id']      = $item->getId();
                $output['item_status']  = $item->getItemStatus();
                $output['item_expire']  = $item->getItemExpire();
                $output['item_code']    = $item->getItemCode();
                $output['story_id']     = $story->getID();
                $output['story_status'] = $story->getStoryStatus();
                $output['user_id'] = $story->getUserId();
                $outputs[]= $output;
                if($item->getItemStatus() == 1 && !$this->dh->isExpired($item->getItemExpire())){
                    
                    $storyData = $story->getStory(["active","notexpired"]);
                    //updating Json
                    // if($city = $story->getStoryCity()){
                    //     $redis->addStorytoCityListJson($city, $storyData);
                    // }
                    $this->redis->addStorytoProvinceListJson($story->getStoryProvincia(), $storyData);
                }
            }    
             $this->log->info(json_encode($outputs));
            //return $this->err->ok(data: $outputs);
        }
        return true;
    
    }
    
    private function addHistory($story, $actionState,  $ip, $previousState = [], $admin = 0, $additionalInformations = ""){
        
        $currentState = $story->getStory();
        
        $storyHistory= new StoryHistory();

        $storyHistory->setActionDate(new DateTime("now",new \DateTimeZone('Europe/Madrid'))); 
        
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

}
?>