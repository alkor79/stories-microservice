<?php

namespace App\Entity;

use App\Repository\StoryPhonesRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StoryPhonesRepository::class)]
class StoryPhones
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 15)]
    private ?string $phone_number = null;

    #[ORM\ManyToOne(inversedBy: 'storyPhones')]
    #[ORM\JoinColumn(name: 'story', referencedColumnName: 'id')]
    private ?storyStories $story = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phone_number;
    }

    public function setPhoneNumber(string $phone_number): static
    {
        $this->phone_number = $phone_number;

        return $this;
    }

    public function getStory(): ?storyStories
    {
        return $this->story;
    }

    public function setStory(?storyStories $story): static
    {
        $this->story = $story;

        return $this;
    }
}
