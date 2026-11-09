<?php

namespace App\Controller;

use App\Service\DateTimeHelper;
use App\Service\ErrorManager;
use App\Service\RedisService;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class ListController extends AbstractController
{
    #[Route('/citylist/{city}/{cat}/{ip}', name: 'app_list_city', methods:['GET'])]
    public function citylist($city, $cat, $ip , RedisService $redis, ErrorManager $err, EntityManagerInterface $entity, DateTimeHelper $datehelp ): JsonResponse
    {   
        $stories = $redis->getCityStoryList($city);
        return $this->getList($stories, $cat, $ip,$city, 0, $redis, $err, $entity, $datehelp);
    }
    #[Route('/provincelist/{province}/{cat}/{ip}', name: 'app_list_province', methods:['GET'])]
    public function provincelist($province, $cat, $ip , RedisService $redis, ErrorManager $err, EntityManagerInterface $entity, DateTimeHelper $datehelp ): JsonResponse
    {   
        if($province == 0){
            $province = "all";
        }
        $stories = $redis->getProvinceStoryList($province);
        //dd($stories);
        return $this->getList($stories, $cat, $ip, 0, $province, $redis, $err, $entity, $datehelp);
    }

    private function getlist($stories, $cat ,$ip, $city, $province, RedisService $redis, ErrorManager $err, EntityManagerInterface $entity, DateTimeHelper $datehelp):JsonResponse{

        if( !$stories ){
            return $err->restError(471);
        }

       // $stories = $redis->getCityStoryList($city);
        $likes = $redis->getLikebyIp($ip);
        
        $views = $redis->getViewsbyIp($ip);
        //var_Dump($views);
       // die();
        $StoriesforReturn = [];
        $viewedStoriesforReturn= [];
        $expiredStories = [];
        
        foreach ($stories as $storyId => $story){
            
            if( empty($story["items"])){
                $expiredStories[] = $storyId;
                continue;
            }

            if( intval($cat) > 0 && !isset($story['story_category']) &&  $story['story_category']!= intval($cat) ){
                continue;
            }

            $prepStory = [];
            $storyLikes = $redis->getStoryLikes($storyId);
            $prepStory['story_name'] = substr($story['story_name'],0,19); 
            $prepStory['mini_image'] = $story['mini_image']; 
            $prepStory['ad_id']      = $story['ad_id'];
            $prepStory['ad_url']     = $story['ad_url'];
            $prepStory['ago'] = $datehelp->getTimeDifferenceText(new DateTime($story['last_change']));
            $prepStory['order'] = new DateTime($story['last_change']);
            $prepStory['items'] = [];
            $countView = 0;
            $viewed = "yes";
            foreach($story['items'] as $item){
                $prepitem = [];
                if($datehelp->isExpired(new DateTime($item['item_expire']))){
                    continue;
                }
                $prepitem['item_link'] = $item['item_link'];
                $prepitem['item_code'] = $item['item_code'];
                $prepitem['item_type'] = $item['item_type'];
                if($item["id"] == 66 ){
                    $prepitem['item_type'] = 2;
                }
                $prepitem['viewed']    = (!empty($views[$redis->getPrefix("item"). $item['id']]))? "yes" : "no";
                $prepitem['liked']     = (!empty($likes[$redis->getPrefix("item"). $item['id']]))? "yes" : "no";
                $prepitem['likes']     =  (isset($storyLikes[$redis->getPrefix("item"). $item['id']]))?intval($storyLikes[$redis->getPrefix("item"). $item['id']]): 0;
                $prepStory['items'][]  = $prepitem;
               // var_Dump($prepitem);
                if($prepitem['viewed'] == 'yes'){
                    $countView ++;
                }else{
                    $viewed = "no";
                }
            }
            if(empty($prepStory['items']) || count($prepStory['items']) == 0 ){
                $expiredStories[] = $storyId;
            }
            $counter[$storyId] = count($prepStory['items']);

            //die(count($prepStory['items']) . "--" . $countView . "---". $viewed);
            $prepStory["viewed"] = (count($prepStory['items']) == $countView)?'yes':'no';
            $prepStory['item_count'] = count($prepStory['items']);
            if($prepStory["viewed"] == 'yes' ){
                $viewedStoriesforReturn[] = $prepStory;
            }else{
                $StoriesforReturn[] = $prepStory;
            }
        }
       // return $this->json($counter);
        foreach($expiredStories as $removestoryID){
            if($city)
                $redis->removeStoryfromCityListJson($city, $removestoryID );
            if($province)
                $redis->removeStoryfromProvinceListJson($province, $removestoryID );
        }
        usort($StoriesforReturn, function($a,$b){
            return ($a['order'] < $b['order'])? 1 : -1;
        });
        
        usort($viewedStoriesforReturn, function($a,$b){
            return ($a['order'] < $b['order'])? 1 : -1;
        });

        $StoriesforReturn = array_merge($StoriesforReturn, $viewedStoriesforReturn);       
        return $err->ok(data: $StoriesforReturn);
    }
}
