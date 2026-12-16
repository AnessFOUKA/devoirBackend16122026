<?php

namespace App\Entity;

use App\Repository\TeamRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use DomainException;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
#[UniqueEntity(fields: ['name'], message: 'This team name is already in use.')]
class Team
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 100)]
    private ?string $name = null;

    #[ORM\OneToOne(cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Engine $engine = null;

    /**
     * @var Collection<int, Driver>
     */
    #[ORM\OneToMany(targetEntity: Driver::class, mappedBy: 'team')]
    #[Assert\Count(max: 3, maxMessage: 'A team cannot have more than 3 drivers.')]
    private Collection $drivers;

    public function __construct()
    {
        $this->drivers = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getEngine(): ?Engine
    {
        return $this->engine;
    }

    public function setEngine(Engine $engine): static
    {
        $this->engine = $engine;

        return $this;
    }

    /**
     * @return Collection<int, Driver>
     */
    public function getDrivers(): Collection
    {
        return $this->drivers;
    }

    public function addDriver(Driver $driver): static
    {
        if (!$this->drivers->contains($driver)) {
            if ($this->drivers->count() >= 3) {
                throw new DomainException('A team cannot have more than 3 drivers.');
            }

            if ($driver->isStarter() && $this->getStarterCount() >= 2) {
                throw new DomainException('A team cannot have more than 2 starter drivers.');
            }

            $previousTeam = $driver->getTeam();
            if ($previousTeam !== null && $previousTeam !== $this) {
                $previousTeam->drivers->removeElement($driver);
            }

            $this->drivers->add($driver);
            $driver->setTeam($this);
        }

        return $this;
    }

    public function removeDriver(Driver $driver): static
    {
        if ($driver->getTeam() === $this) {
            throw new DomainException('Assign the driver to another team before removing them.');
        }

        $this->drivers->removeElement($driver);

        return $this;
    }

    #[Assert\Callback]
    public function validateStarterLimit(ExecutionContextInterface $context): void
    {
        if ($this->getStarterCount() > 2) {
            $context->buildViolation('A team cannot have more than 2 starter drivers.')
                ->atPath('drivers')
                ->addViolation();
        }
    }

    private function getStarterCount(): int
    {
        return $this->drivers
            ->filter(static fn (Driver $driver): bool => $driver->isStarter())
            ->count();
    }
}
