<?php

namespace App\Entity;

use App\Repository\StoryHistoryRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StoryHistoryRepository::class)]
class StoryHistory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'storyHistories')]
    #[ORM\JoinColumn(nullable: false)]
    private ?storystories $story_id = null;

    #[ORM\Column]
    private ?\DateTime $action_date = null;

    #[ORM\Column(nullable: true)]
    private ?int $admin_id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $ip = null;

    #[ORM\Column(nullable: true)]
    private ?array $before_object = null;

    #[ORM\Column(nullable: true)]
    private ?array $after_object = null;

    #[ORM\Column(length: 255)]
    private ?string $story_action = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $aditional_info = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStoryId(): ?storystories
    {
        return $this->story_id;
    }

    public function setStoryId(?storystories $story_id): static
    {
        $this->story_id = $story_id;

        return $this;
    }

    public function getActionDate(): ?\DateTime
    {
        return $this->action_date;
    }

    public function setActionDate(\DateTime $action_date): static
    {
        $this->action_date = $action_date;

        return $this;
    }

    public function getAdminId(): ?int
    {
        return $this->admin_id;
    }

    public function setAdminId(int $admin_id): static
    {
        $this->admin_id = $admin_id;

        return $this;
    }

    public function getIp(): ?string
    {
        return $this->ip;
    }

    public function setIp(?string $ip): static
    {
        $this->ip = $ip;

        return $this;
    }

    public function getBeforeObject(): ?array
    {
        return $this->before_object;
    }

    public function setBeforeObject(?array $before_object): static
    {
        $this->before_object = $before_object;

        return $this;
    }

    public function getAfterObject(): ?array
    {
        return $this->after_object;
    }

    public function setAfterObject(?array $after_object): static
    {
        $this->after_object = $after_object;

        return $this;
    }

    public function getStoryAction(): ?string
    {
        return $this->story_action;
    }

    public function setStoryAction(string $story_action): static
    {
        $this->story_action = $story_action;

        return $this;
    }

    public function getAditionalInfo(): ?string
    {
        return $this->aditional_info;
    }

    public function setAditionalInfo(?string $aditional_info): static
    {
        $this->aditional_info = $aditional_info;

        return $this;
    }
}
