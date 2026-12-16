<?php

namespace App\Service;

use App\Entity\Driver;
use App\Entity\Infraction;
use App\Entity\Team;
use App\Repository\InfractionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\LockMode;
use DomainException;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class InfractionManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly InfractionRepository $infractions,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function register(Infraction $infraction): void
    {
        $violations = $this->validator->validate($infraction);
        if ($violations->count() > 0) {
            throw new ValidationFailedException($infraction, $violations);
        }

        $driver = $infraction->getDriver();
        $team = $infraction->getTeam();
        $points = $infraction->getPenaltyPoints() ?? 0;

        if ($driver !== null) {
            $target = $driver;
        } elseif ($team !== null) {
            $target = $team;
        } else {
            throw new DomainException('The infraction target is missing.');
        }

        $this->entityManager->getConnection()->transactional(function () use ($infraction, $target, $points): void {
            if (!$this->entityManager->contains($target)) {
                throw new DomainException('The infraction target must already exist in the database.');
            }

            $this->entityManager->lock($target, LockMode::PESSIMISTIC_WRITE);

            if ($target instanceof Driver) {
                $recordedPoints = $this->infractions->getPenaltyPointsForDriver($target);
            } else {
                $recordedPoints = $this->infractions->getPenaltyPointsForTeam($target);
            }

            if ($recordedPoints + $points > 12) {
                throw new DomainException('A target cannot receive more than 12 infraction points.');
            }

            $this->entityManager->persist($infraction);

            if ($target instanceof Driver) {
                $remainingPoints = $target->getLicencePoints() - $points;
                $target->setLicencePoints(max(0, $remainingPoints));

                if ($remainingPoints < 1) {
                    $target->setIsSuspended(true);
                }
            }

            $this->entityManager->flush();
        });
    }
}
