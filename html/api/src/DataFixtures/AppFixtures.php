<?php

namespace App\DataFixtures;

use App\Entity\Driver;
use App\Entity\Engine;
use App\Entity\Infraction;
use App\Entity\Team;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $teamsData = [
            'ferrari' => [
                'name' => 'Scuderia Ferrari',
                'engine' => 'Ferrari',
                'drivers' => [
                    ['Charles', 'Leclerc', true, '2018-03-25'],
                    ['Carlos', 'Sainz', true, '2015-03-15'],
                    ['Oliver', 'Bearman', false, '2024-03-08'],
                ],
            ],
            'mclaren' => [
                'name' => 'McLaren Racing',
                'engine' => 'Mercedes',
                'drivers' => [
                    ['Lando', 'Norris', true, '2019-03-17'],
                    ['Oscar', 'Piastri', true, '2023-03-05'],
                    ['Gabriel', 'Bortoleto', false, '2024-11-06'],
                ],
            ],
            'red_bull' => [
                'name' => 'Oracle Red Bull Racing',
                'engine' => 'Honda RBPT',
                'drivers' => [
                    ['Max', 'Verstappen', true, '2015-03-15'],
                    ['Yuki', 'Tsunoda', true, '2021-03-28'],
                    ['Isack', 'Hadjar', false, '2024-11-06'],
                ],
            ],
            'mercedes' => [
                'name' => 'Mercedes-AMG Petronas F1 Team',
                'engine' => 'Mercedes',
                'drivers' => [
                    ['George', 'Russell', true, '2019-03-17'],
                    ['Andrea Kimi', 'Antonelli', true, '2025-03-16'],
                    ['Frederik', 'Vesti', false, '2023-11-24'],
                ],
            ],
            'aston_martin' => [
                'name' => 'Aston Martin Aramco Formula One Team',
                'engine' => 'Mercedes',
                'drivers' => [
                    ['Fernando', 'Alonso', true, '2001-03-04'],
                    ['Lance', 'Stroll', true, '2017-03-26'],
                    ['Felipe', 'Drugovich', false, '2022-11-25'],
                ],
            ],
        ];

        $teams = [];
        $drivers = [];

        foreach ($teamsData as $key => $teamData) {
            $engine = (new Engine())
                ->setBrand($teamData['engine']);
            $team = (new Team())
                ->setName($teamData['name'])
                ->setEngine($engine);

            $manager->persist($engine);
            $manager->persist($team);
            $teams[$key] = $team;
            $drivers[$key] = [];

            foreach ($teamData['drivers'] as [$firstName, $lastName, $isStarter, $startedAt]) {
                $driver = (new Driver())
                    ->setFirstName($firstName)
                    ->setLastName($lastName)
                    ->setStartedAt(new \DateTimeImmutable($startedAt))
                    ->setLicencePoints(12)
                    ->setIsStarter($isStarter)
                    ->setIsSuspended(false);

                $team->addDriver($driver);
                $manager->persist($driver);
                $drivers[$key][] = $driver;
            }
        }

        $drivers['ferrari'][0]->setLicencePoints(10);

        $infractions = [
            [
                'race' => 'Grand Prix de Monaco',
                'description' => 'Dépassement des limites de piste à plusieurs reprises.',
                'date' => '2025-05-25',
                'penalty' => 2,
                'fine' => null,
                'driver' => $drivers['ferrari'][0],
                'team' => null,
            ],
            [
                'race' => 'Grand Prix du Canada',
                'description' => 'Retard dans la restitution des données techniques.',
                'date' => '2025-06-15',
                'penalty' => null,
                'fine' => '5000.00',
                'driver' => null,
                'team' => $teams['mclaren'],
            ],
            [
                'race' => 'Grand Prix de Grande-Bretagne',
                'description' => 'Départ anticipé après extinction des feux.',
                'date' => '2025-07-06',
                'penalty' => 3,
                'fine' => '1500.00',
                'driver' => $drivers['red_bull'][1],
                'team' => null,
            ],
            [
                'race' => 'Grand Prix d’Italie',
                'description' => 'Infraction au règlement sportif constatée après la course.',
                'date' => '2025-09-07',
                'penalty' => null,
                'fine' => '2500.00',
                'driver' => null,
                'team' => $teams['aston_martin'],
            ],
        ];

        foreach ($infractions as $infractionData) {
            $infraction = (new Infraction())
                ->setRaceName($infractionData['race'])
                ->setDescription($infractionData['description'])
                ->setOccurredAt(new \DateTimeImmutable($infractionData['date']))
                ->setPenaltyPoints($infractionData['penalty'])
                ->setFineAmount($infractionData['fine'])
                ->setDriver($infractionData['driver'])
                ->setTeam($infractionData['team']);

            $manager->persist($infraction);
        }

        $admin = (new User())
            ->setUsername('admin@f1.test')
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'AdminPass123!'));
        $manager->persist($admin);

        $user = (new User())
            ->setUsername('user@f1.test')
            ->setRoles(['ROLE_USER']);
        $user->setPassword($this->passwordHasher->hashPassword($user, 'UserPass123!'));
        $manager->persist($user);

        $manager->flush();
    }
}
