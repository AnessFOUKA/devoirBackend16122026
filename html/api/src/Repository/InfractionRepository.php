<?php

namespace App\Repository;

use App\Entity\Driver;
use App\Entity\Infraction;
use App\Entity\Team;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Infraction>
 */
class InfractionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Infraction::class);
    }

    public function getPenaltyPointsForDriver(Driver $driver): int
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COALESCE(SUM(i.penaltyPoints), 0)')
            ->andWhere('i.driver = :driver')
            ->setParameter('driver', $driver)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getPenaltyPointsForTeam(Team $team): int
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COALESCE(SUM(i.penaltyPoints), 0)')
            ->andWhere('i.team = :team')
            ->setParameter('team', $team)
            ->getQuery()
            ->getSingleScalarResult();
    }

}
