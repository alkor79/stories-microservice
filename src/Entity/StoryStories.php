<?php

namespace App\Entity;

use App\Repository\StoryStoriesRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Datetime;
use Psr\Log\LoggerInterface;

#[ORM\Entity(repositoryClass: StoryStoriesRepository::class)]
#[ORM\Index(name: 'ad_idx', columns: ['ad_id'])]
#[ORM\Index(name: 'user_id_idx', columns: ['user_id'])]
#[ORM\Index(name: 'expiration_date_idx', columns: ['expiration_date'])]
#[ORM\Index(name: 'user_id_idx', columns: ['user_id'])]
#[ORM\Index(name: 'story_status_idx', columns: ['story_status'])]
class StoryStories
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $ad_id = null;

    #[ORM\Column]
    private ?int $user_id = null;

    #[ORM\Column(length: 255)]
    private ?string $story_name = null;

    #[ORM\Column]
    private ?\DateTime $creation_date = null;

    #[ORM\Column(length: 15)]
    private ?string $phone = null;

    #[ORM\Column(length: 255)]
    private ?string $mini_image = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $expiration_date = null;

    #[ORM\Column]
    private ?int $story_status = null;

    /**
     * @var Collection<int, StoryItems>
     */
    #[ORM\OneToMany(targetEntity: StoryItems::class, mappedBy: 'story_id')]
    private Collection $storyItems;

    /**
     * @var Collection<int, StoryHistory>
     */
    #[ORM\OneToMany(targetEntity: StoryHistory::class, mappedBy: 'story_id')]
    private Collection $storyHistories;

    #[ORM\Column]
    private ?int $story_provincia = null;

    #[ORM\Column(nullable: true)]
    private ?string $story_city = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $last_change = null;

    private $storyStatusName = [0 => 'Pending', 1 => 'Approved', 2 =>'Disabled/Denied', 3 => 'Expired', 4 => 'Edited' ]; 
    
     private static ?LoggerInterface $logger = null;

     #[ORM\Column(length: 255)]
     private ?string $ad_url = null;

     #[ORM\Column]
     private ?int $story_category = null;

     /**
      * @var Collection<int, StoryPhones>
      */
     #[ORM\OneToMany(targetEntity: StoryPhones::class, mappedBy: 'story', orphanRemoval: true)]
     private Collection $storyPhones;
    
    public static function setLogger(LoggerInterface $logger): void
    {
        self::$logger = $logger;
    }

    public function __construct()
    {
        $this->storyItems = new ArrayCollection();
        $this->storyHistories = new ArrayCollection();
        $this->storyPhones = new ArrayCollection();
    
    }


    public function getStoryStatusName($code = 0){
        $code = ($code)? $code : $this->getStoryStatus(); 
        return $this->storyStatusName[$code];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAdId(): ?int
    {
        return $this->ad_id;
    }

    public function setAdId(int $ad_id): static
    {
        $this->ad_id = $ad_id;

        return $this;
    }

    public function getUserId(): ?int
    {
        return $this->user_id;
    }

    public function setUserId(int $user_id): static
    {
        $this->user_id = $user_id;

        return $this;
    }

    public function getStoryName(): ?string
    {
        return $this->story_name;
    }

    public function setStoryName(string $story_name): static
    {
        $this->story_name = $story_name;

        return $this;
    }

    public function getCreationDate(): ?\DateTime
    {
        return $this->creation_date;
    }

    public function setCreationDate(\DateTime $creation_date): static
    {
        $this->creation_date = $creation_date;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getMiniImage(): ?string
    {
        return $this->mini_image;
    }

    public function setMiniImage(string $mini_image): static
    {
        $this->mini_image = $mini_image;

        return $this;
    }

    public function getExpirationDate(): ?\DateTime
    {
        return $this->expiration_date;
    }

    public function setExpirationDate(\DateTime $expiration_date): static
    {
        $this->expiration_date = $expiration_date;

        return $this;
    }

    public function getStoryStatus(): ?string
    {
        return $this->story_status;
    }

    public function setStoryStatus(string $story_status): static
    {
        $this->story_status = $story_status;

        return $this;
    }

    /**
     * @return Collection<int, StoryItems>
     */
    public function getStoryItems(): Collection
    {
        return $this->storyItems;
    }

    public function addStoryItem(StoryItems $storyItem): static
    {
        if (!$this->storyItems->contains($storyItem)) {
            $this->storyItems->add($storyItem);
            $storyItem->setStoryId($this);
        }

        return $this;
    }

    public function removeStoryItem(StoryItems $storyItem): static
    {
        if ($this->storyItems->removeElement($storyItem)) {
            // set the owning side to null (unless already changed)
            if ($storyItem->getStoryId() === $this) {
                $storyItem->setStoryId(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, StoryHistory>
     */
    public function getStoryHistories(): Collection
    {
        return $this->storyHistories;
    }

    public function addStoryHistory(StoryHistory $storyHistory): static
    {
        if (!$this->storyHistories->contains($storyHistory)) {
            $this->storyHistories->add($storyHistory);
            $storyHistory->setStoryId($this);
        }

        return $this;
    }

    public function removeStoryHistory(StoryHistory $storyHistory): static
    {
        if ($this->storyHistories->removeElement($storyHistory)) {
            // set the owning side to null (unless already changed)
            if ($storyHistory->getStoryId() === $this) {
                $storyHistory->setStoryId(null);
            }
        }

        return $this;
    }

    public function getStoryProvincia(): ?int
    {
        return $this->story_provincia;
    }

    public function setStoryProvincia(int $story_provincia): static
    {
        $this->story_provincia = $story_provincia;

        return $this;
    }

    public function getStoryCity(): ?string
    {
        return $this->story_city;
    }

    public function setStoryCity(?string $story_city): static
    {
        $this->story_city = $story_city;

        return $this;
    }
    public function getStory($ItemsShowOnly = [])//values all empty, notexpired, expired, active, inactive 
    {
        $story = [];
        $story['id'] = $this->getId(); 
        $story['ad_id'] = $this->getAdId();
        $story['ad_url'] = $this->getAdUrl();
        $story['story_name'] = $this->getStoryName();
        $story['creation_date'] = $this->getCreationDate();
        $story['mini_image'] = $this->getMiniImage();
        $story['expiration_date'] = $this->getExpirationDate();
        $story['story_status'] = $this->getStoryStatus();
        $story['story_provincia'] = $this->getStoryProvincia();
        $story['story_city'] = $this->getStoryCity();
        $story['last_change'] = $this->getLastChange();
        $story['story_category'] = $this->getStoryCategory();
        
        $items = $this->getStoryItems();
        $now = new \DateTime();

    
        foreach($items as $item){
            $itemData = $item->getData();

            if(array_search("notexpired", $ItemsShowOnly)!== false && $itemData['item_expire'] < $now){

                continue;
            }
            if(array_search("expired", $ItemsShowOnly)!== false && $itemData['item_expire'] > $now){

                continue;
            }
            if(array_search("pending", $ItemsShowOnly)!== false && $itemData['item_status'] != 0){
           
                continue;
            }
            if(array_search("active", $ItemsShowOnly)!== false && $itemData['item_status'] != 1){

                continue;
            }
            if(array_search("inactive", $ItemsShowOnly)!== false && $itemData['item_status'] != 2){

                continue;
            }
            $story["items"][] = $itemData;
        }
        return $story;
        //  var_dump($items);
        // die();
    }

    public function getLastChange(): ?\DateTime
    {
        return $this->last_change;
    }

    public function setLastChange(?\DateTime $last_change): static
    {
        $this->last_change = $last_change;

        return $this;
    }

     public function addHistory($story, $actionState,  $ip, $previousState = [], $admin = 0){
        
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
        
       return $storyHistory;
    }

     public function getAdUrl(): ?string
     {
         return $this->ad_url;
     }

     public function setAdUrl(string $ad_url): static
     {
         $this->ad_url = $ad_url;

         return $this;
     }

     public function getStoryCategory(): ?int
     {
         return $this->story_category;
     }

     public function setStoryCategory(int $story_category): static
     {
         $this->story_category = $story_category;

         return $this;
     }

     /**
      * @return Collection<int, StoryPhones>
      */
     public function getStoryPhones(): Collection
     {
         return $this->storyPhones;
     }

     public function addStoryPhone(StoryPhones $storyPhone): static
     {
         if (!$this->storyPhones->contains($storyPhone)) {
             $this->storyPhones->add($storyPhone);
             $storyPhone->setStory($this);
         }

         return $this;
     }

     public function removeStoryPhone(StoryPhones $storyPhone): static
     {
         if ($this->storyPhones->removeElement($storyPhone)) {
             // set the owning side to null (unless already changed)
             if ($storyPhone->getStory() === $this) {
                 $storyPhone->setStory(null);
             }
         }

         return $this;
     }
   
}
