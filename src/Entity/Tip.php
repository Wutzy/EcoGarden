<?php

namespace App\Entity;

use App\Repository\TipRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TipRepository::class)]
class Tip
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['tip:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['tip:read', 'tip:write'])]
    #[Assert\NotBlank(groups: ['tip:write'])]
    #[Assert\Length(min: 3, max: 1000, groups: ['tip:write'])]
    private ?string $content = null;

    #[ORM\Column]
    #[Groups(['tip:read', 'tip:write'])]
    #[Assert\NotBlank(groups: ['tip:write'])]
    #[Assert\All(
        new Assert\Range(min: 1, max: 12),
        groups: ['tip:write']
    )]
    private array $months = [];

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getMonths(): array
    {
        return $this->months;
    }

    public function setMonths(array $months): static
    {
        $this->months = $months;

        return $this;
    }
}
