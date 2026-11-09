<?php

namespace App\Entity;

use App\Repository\StoryLikesRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StoryLikesRepository::class)]
class StoryLikes
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'storyLikes')]
    private ?StoryItems $item_id = null;

    #[ORM\Column(length: 50)]
    private ?string $ip = null;

    #[ORM\Column]
    private ?\DateTime $like_date = null;

    #[ORM\Column(length: 40)]
    private ?string $item_code = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getItemId(): ?StoryItems
    {
        return $this->item_id;
    }

    public function setItemId(?StoryItems $item_id): static
    {
        $this->item_id = $item_id;

        return $this;
    }

    public function getIp(): ?string
    {
        return $this->ip;
    }

    public function setIp(string $ip): static
    {
        $this->ip = $ip;

        return $this;
    }

    public function getLikeDate(): ?\DateTime
    {
        return $this->like_date;
    }

    public function setLikeDate(\DateTime $like_date): static
    {
        $this->like_date = $like_date;

        return $this;
    }

    public function getItemCode(): ?string
    {
        return $this->item_code;
    }

    public function setItemCode(string $item_code): static
    {
        $this->item_code = $item_code;

        return $this;
    }
}
