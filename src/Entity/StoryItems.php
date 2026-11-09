<?php

namespace App\Entity;

use App\Repository\StoryItemsRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StoryItemsRepository::class)]
#[ORM\Index(name: 'story_item_code', columns: ['item_code'])]
class StoryItems
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'storyItems')]
    #[ORM\JoinColumn(nullable: false)]
    private ?StoryStories $story_id = null;

    #[ORM\Column(length: 255)]
    private ?string $item_link = null;

    #[ORM\Column]
    private ?int $item_type = null;

    #[ORM\Column]
    private ?int $item_status = null;

    /**
     * @var Collection<int, StoryViews>
     */
    #[ORM\OneToMany(targetEntity: StoryViews::class, mappedBy: 'item_id')]
    private Collection $storyViews;

    #[ORM\Column(nullable: true)]
    private ?int $likes = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $item_expire = null;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $item_code = null;

    /**
     * @var Collection<int, StoryLikes>
     */
    #[ORM\OneToMany(targetEntity: StoryLikes::class, mappedBy: 'item_id')]
    private Collection $storyLikes;

    public function __construct()
    {
        $this->storyViews = new ArrayCollection();
        $this->storyLikes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStoryId(): ?StoryStories
    {
        return $this->story_id;
    }

    public function setStoryId(?StoryStories $story_id): static
    {
        $this->story_id = $story_id;

        return $this;
    }

    public function getItemLink(): ?string
    {
        return $this->item_link;
    }

    public function setItemLink(string $item_link): static
    {
        $this->item_link = $item_link;

        return $this;
    }

    public function getItemType(): ?int
    {
        return $this->item_type;
    }

    public function setItemType(int $item_type): static
    {
        $this->item_type = $item_type;

        return $this;
    }

    public function getItemStatus(): ?int
    {
        return $this->item_status;
    }

    public function setItemStatus(int $item_status): static
    {
        $this->item_status = $item_status;

        return $this;
    }

    /**
     * @return Collection<int, StoryViews>
     */
    public function getStoryViews(): Collection
    {
        return $this->storyViews;
    }

    public function addStoryView(StoryViews $storyView): static
    {
        if (!$this->storyViews->contains($storyView)) {
            $this->storyViews->add($storyView);
            $storyView->setItemId($this);
        }

        return $this;
    }

    public function removeStoryView(StoryViews $storyView): static
    {
        if ($this->storyViews->removeElement($storyView)) {
            // set the owning side to null (unless already changed)
            if ($storyView->getItemId() === $this) {
                $storyView->setItemId(null);
            }
        }

        return $this;
    }

    public function getLikes(): ?int
    {
        return $this->likes;
    }

    public function setLikes(?int $likes): static
    {
        $this->likes = $likes;

        return $this;
    }

    public function getItemExpire(): ?\DateTime
    {
        return $this->item_expire;
    }

    public function setItemExpire(?\DateTime $item_expire): static
    {
        $this->item_expire = $item_expire;

        return $this;
    }
    public function getData(){  
        $item = [];
        $item["id"] = $this->getId();
        $item["item_link"] = $this->getItemLink();
        $item["item_type"] = $this->getItemType();
        $item["item_status"] = $this->getItemStatus();
        $item["likes"] = $this->getLikes();
        $item["item_expire"] = $this->getItemExpire();
        $item["item_code"] = $this->getItemCode();
        return $item;
    }
    
    public function getItemCode(): ?string
    {
        return $this->item_code;
    }

    public function setItemCode(?string $item_code): static
    {
        $this->item_code = $item_code;

        return $this;
    }

    /**
     * @return Collection<int, StoryLikes>
     */
    public function getStoryLikes(): Collection
    {
        return $this->storyLikes;
    }

    public function addStoryLike(StoryLikes $storyLike): static
    {
        if (!$this->storyLikes->contains($storyLike)) {
            $this->storyLikes->add($storyLike);
            $storyLike->setItemId($this);
        }

        return $this;
    }

    public function removeStoryLike(StoryLikes $storyLike): static
    {
        if ($this->storyLikes->removeElement($storyLike)) {
            // set the owning side to null (unless already changed)
            if ($storyLike->getItemId() === $this) {
                $storyLike->setItemId(null);
            }
        }

        return $this;
    }
}
