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

    /**
     * @return list<Infraction>
     */
    public function findFiltered(?Team $team, ?Driver $driver, ?\DateTimeImmutable $date): array
    {
        $queryBuilder = $this->createQueryBuilder('i')
            ->orderBy('i.occurredAt', 'DESC')
            ->addOrderBy('i.id', 'DESC');

        if ($team instanceof Team) {
            $queryBuilder->andWhere('i.team = :team')
                ->setParameter('team', $team);
        }
        if ($driver instanceof Driver) {
            $queryBuilder->andWhere('i.driver = :driver')
                ->setParameter('driver', $driver);
        }
        if ($date instanceof \DateTimeImmutable) {
            $queryBuilder->andWhere('i.occurredAt >= :dateStart')
                ->andWhere('i.occurredAt < :dateEnd')
                ->setParameter('dateStart', $date)
                ->setParameter('dateEnd', $date->modify('+1 day'));
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function sumPenaltyPointsForDriver(Driver $driver): int
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COALESCE(SUM(i.penaltyPoints), 0)')
            ->andWhere('i.driver = :driver')
            ->setParameter('driver', $driver)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function sumPenaltyPointsForTeam(Team $team): int
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COALESCE(SUM(i.penaltyPoints), 0)')
            ->andWhere('i.team = :team')
            ->setParameter('team', $team)
            ->getQuery()
            ->getSingleScalarResult();
    }
}