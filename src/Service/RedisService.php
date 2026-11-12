<?php

namespace App\Service;

use Redis;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Symfony\Component\Serializer\SerializerInterface;
use DateTime;
class RedisService
{
    private object $redis;
    private $cityPrefix = "cityHash:";
    private $provincePrefix = "provinceHash:";
    private $viewPrefix ="views:";
    private $storyLikes="storyLikes:";
    private $likePrefix= "likes:";
    private $storyLikesItem="item:";
    public function __construct(
        private ?SerializerInterface $serializer = null
    ) {
        $this->redis = RedisAdapter::createConnection($_ENV['REDIS_DSN']);
    }
    public function getPrefix($for):string
    {
        switch($for){
            case "city":
                return $this->cityPrefix;
            break;
            case "item":
                return $this->storyLikesItem;
            break;
            case "province":
                return $this->provincePrefix;
            break;
            case "view":
                return $this->viewPrefix;
            break;
            case "like":
                return $this->likePrefix;
            break;
        }
        return "";
    }
    public function addToCityList($city, $storyId, $score = 0): bool
    {   

        $score = ($score)?$score: time();
       // die(">>".$score);
        return (bool) $this->redis->zAdd("city:" . $city, $score, "story:".$storyId);
    }
    
    public function addStorytoCityListJson($city, $storyJson) {
        return $this->addStorytoListJson($this->cityPrefix . $city, $storyJson);
    }

    public function addStorytoProvinceListJson($city, $storyJson) {
        $this->addStorytoListJson($this->provincePrefix ."all", $storyJson); //adding from  whole spain
        return $this->addStorytoListJson($this->provincePrefix . $city, $storyJson);
    }
    
    public function removeStoryfromCityListJson($city, $storyid) {
        return $this->delStorytoListJson($this->cityPrefix . $city, $storyid);
    }

    public function removeStoryfromProvinceListJson($province, $storyid) {
        $this->delStorytoListJson($this->provincePrefix . 'all', $storyid);//removing from  whole spain
        return $this->delStorytoListJson($this->provincePrefix . $province, $storyid);
    }



    public function addStorytoListJson($hashName, $storyJson){

        $json = $this->getJsonHash($hashName);
        $json[$storyJson['id']] = $storyJson;
        $json = array_filter($json, function($story, $storyId){
            return ($story['expiration_date'] > date("Y-m-d H:i:s"));
        },ARRAY_FILTER_USE_BOTH);

        $json = array_filter($json, function($story, $storyId){
            return (isset($story['items']) && !empty($story['items']) && count($story['items']));
        },ARRAY_FILTER_USE_BOTH);
        
        $this->storeJsonHash($hashName, $json);
    }
    public function delStorytoListJson($hashName, $story_id){

        $json = $this->getJsonHash($hashName);
        unset($json[$story_id]) ;
        if(!empty($json)){
            $json = array_filter($json, function($story, $storyId){
                return ($story['expiration_date'] > date("Y-m-d H:i:s"));
            },ARRAY_FILTER_USE_BOTH);
        }else{

        }
        if(empty($json)){
            $this->redis->hDel($hashName, 'json_data');
        }else{
            $this->storeJsonHash($hashName, $json); 
        }
        
    }

    public function getCityStoryList($city){
        return $this->getJsonHash($this->cityPrefix . $city);

    }

    public function getProvinceStoryList($province){
        
        return $this->getJsonHash($this->provincePrefix . $province);

    }

    public function getLikebyIp($ip){
         $date = new DateTime("now");
        $timestamp = $date->getTimestamp();

        $likes = $this->redis->hGetAll($this->likePrefix.$ip);
        $iplikes = [];
        foreach($likes as $key => $like){
        if($like < $timestamp){
                $this->redis->hDel($this->likePrefix.$ip, $key);
            }else{
                 $iplikes[$key] = $like;
            }
        }
         return $iplikes;
    }
    
    public function getViewsbyIp($ip){
        
        //$views = 
        $date = new DateTime("now");
        $timestamp = $date->getTimestamp();
        
        $views =  $this->redis->hGetAll($this->viewPrefix.$ip);
        $cleanViews = [];
        foreach($views as $key => $view){
            if($view < $timestamp){
                $this->redis->hDel($this->viewPrefix.$ip, $key);
            }else{
                 $cleanViews [$key] = $view;
            }
        }
        
        return $cleanViews;
        // //return array_keys($views);
        // $ipViews = [];
        // foreach(array_keys($views) as $view){
        //     $temp = explode(":", $view);
        //     $ipViews[] = end($temp); 
        // }
        // return $ipViews;
    }

    public function getStoryLikes($city){
        //$likes = 
        return $this->redis->hGetAll($this->storyLikes.$city);
        //return array_keys($likes);
        // $storyLikes = [];
        // foreach(array_keys($likes) as $like){
        //     $temp = explode(":", $like);
        //     $iplikes[] = end($temp); 
        // }
        // return $iplikes;
    }

    public function addViewforIP($ip, $itemId, $itemExpire){

        $this->redis->hSet($this->viewPrefix. $ip, $this->storyLikesItem . $itemId, $itemExpire);
        $now = new DateTime("now");    
        $seconds = $itemExpire - $now->getTimestamp();
        $this->redis->expire($this->viewPrefix . $ip, $seconds);
    }

    public function updateStoryItemLikes($storyID, $itemID, $seconds){
        $this->redis->hIncrBy($this->storyLikes.$storyID,$this->storyLikesItem.$itemID, 1);
        $this->redis->expire($this->storyLikes . $storyID, $seconds);
    }
    
    public function updateStoryItemLikesRem($storyID, $itemID, $seconds){
        $this->redis->hIncrBy($this->storyLikes.$storyID, $this->storyLikesItem.$itemID, -1);
        $this->redis->expire($this->storyLikes . $storyID, $seconds);
    }

    public function addLikeforIP($ip, $itemId, $itemExpire){
        $this->redis->hSet($this->likePrefix . $ip, "item:".$itemId, $itemExpire);
       // $this->redis->expire($this->likePrefix . $ip, $seconds);
    }

    public function removeLikeforIP($ip, $itemId){
        $this->redis->hDel($this->likePrefix . $ip, "item:".$itemId);
      
    }

    /**
     * Add to ordered set or update score if member exists
     */
    public function addToOrderedSet(string $key, float $score, string $member): bool
    {
        return (bool) $this->redis->zAdd($key, $score, $member);
    }

    /**
     * Update score for a member in ordered set
     */
    public function updateScoreInOrderedSet(string $key, float $score, string $member): bool
    {
        return (bool) $this->redis->zAdd($key, ['CH'], $score, $member);
    }

    /**
     * Get members from ordered set by score range
     */
    public function getFromOrderedSetByScore(string $key, float $min, float $max): array
    {
        return $this->redis->zRangeByScore($key, $min, $max);
    }

    /**
     * Store JSON data as hash
     */
    public function storeJsonHash(string $key, array $data): bool
    {
        if ($this->serializer) {
            $json = $this->serializer->serialize($data, 'json');
        } else {
            $json = json_encode($data);
        }
       
        $set =  $this->redis->hSet($key, 'json_data', $json);
        $this->redis->expire($key,  24 * 60 * 60 );
        return (bool) $set;
    }

    /**
     * Get JSON data from hash
     */
    public function getJsonHash(string $key): ?array
    {
        $json = $this->redis->hGet($key, 'json_data');
        if (!$json) {
            return null;
        }

        // if ($this->serializer) {
        //     return $this->serializer->deserialize($json, 'array', 'json');
        // }

        return json_decode($json, true);
    }

    // Add other Redis methods as needed...
}