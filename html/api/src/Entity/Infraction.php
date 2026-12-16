<?php

namespace App\Entity;

use App\Repository\InfractionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: InfractionRepository::class)]
class Infraction
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    private ?string $raceName = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $description = null;

    #[ORM\Column]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $occurredAt = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(12)]
    private ?int $penaltyPoints = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\Positive]
    private ?string $fineAmount = null;

    #[ORM\ManyToOne]
    private ?Driver $driver = null;

    #[ORM\ManyToOne]
    private ?Team $team = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRaceName(): ?string
    {
        return $this->raceName;
    }

    public function setRaceName(string $raceName): static
    {
        $this->raceName = $raceName;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getOccurredAt(): ?\DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function setOccurredAt(\DateTimeImmutable $occurredAt): static
    {
        $this->occurredAt = $occurredAt;

        return $this;
    }

    public function getPenaltyPoints(): ?int
    {
        return $this->penaltyPoints;
    }

    public function setPenaltyPoints(?int $penaltyPoints): static
    {
        $this->penaltyPoints = $penaltyPoints;

        return $this;
    }

    public function getFineAmount(): ?string
    {
        return $this->fineAmount;
    }

    public function setFineAmount(?string $fineAmount): static
    {
        $this->fineAmount = $fineAmount;

        return $this;
    }

    public function getDriver(): ?Driver
    {
        return $this->driver;
    }

    public function setDriver(?Driver $driver): static
    {
        $this->driver = $driver;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;

        return $this;
    }

    #[Assert\Callback]
    public function validateTargetAndAmounts(ExecutionContextInterface $context): void
    {
        if (($this->driver === null) === ($this->team === null)) {
            $context->buildViolation('An infraction must target either a driver or a team, but not both.')
                ->atPath('driver')
                ->addViolation();
        }

        $hasPenalty = ($this->penaltyPoints ?? 0) > 0;
        $hasFine = $this->fineAmount !== null && (float) $this->fineAmount > 0;

        if (!$hasPenalty && !$hasFine) {
            $context->buildViolation('An infraction must include a positive penalty or fine.')
                ->atPath('penaltyPoints')
                ->addViolation();
        }
    }
}
