<?php

namespace App\Entity;

use App\Repository\StoryViewsRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StoryViewsRepository::class)]
class StoryViews
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'storyViews')]
    private ?StoryItems $item_id = null;

    #[ORM\Column(length: 64)]
    private ?string $ip = null;

    #[ORM\Column]
    private ?\DateTime $view_date = null;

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

    public function getViewDate(): ?\DateTime
    {
        return $this->view_date;
    }

    public function setViewDate(\DateTime $view_date): static
    {
        $this->view_date = $view_date;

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
