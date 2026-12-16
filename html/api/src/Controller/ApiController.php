<?php

namespace App\Controller;

use App\Entity\Driver;
use App\Entity\Infraction;
use App\Entity\Team;
use App\Repository\DriverRepository;
use App\Repository\InfractionRepository;
use App\Repository\TeamRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ApiController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TeamRepository $teamRepository,
        private readonly DriverRepository $driverRepository,
        private readonly InfractionRepository $infractionRepository,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('/api/teams', name: 'api_teams_list', methods: ['GET'], defaults: ['_format' => 'json'])]
    public function listTeams(): JsonResponse
    {
        $teams = $this->teamRepository->findBy([], ['id' => 'ASC']);

        return $this->json(array_map(
            fn (Team $team): array => $this->serializeTeam($team),
            $teams,
        ));
    }

    #[Route('/api/drivers', name: 'api_drivers_list', methods: ['GET'], defaults: ['_format' => 'json'])]
    public function listDrivers(): JsonResponse
    {
        $drivers = $this->driverRepository->findBy([], ['id' => 'ASC']);

        return $this->json(array_map(
            fn (Driver $driver): array => $this->serializeDriver($driver),
            $drivers,
        ));
    }

    #[Route('/api/drivers/starters', name: 'api_drivers_starters', methods: ['GET'], defaults: ['_format' => 'json'])]
    public function listStarters(): JsonResponse
    {
        $drivers = $this->driverRepository->findBy(['isStarter' => true], ['id' => 'ASC']);

        return $this->json(array_map(
            fn (Driver $driver): array => $this->serializeDriver($driver),
            $drivers,
        ));
    }

    #[Route(
        '/api/teams/{id}/drivers',
        name: 'api_team_update_drivers',
        requirements: ['id' => '\d+'],
        methods: ['PUT', 'PATCH'],
        defaults: ['_format' => 'json'],
    )]
    public function updateTeamDrivers(int $id, Request $request): JsonResponse
    {
        $team = $this->teamRepository->find($id);
        if (!$team instanceof Team) {
            return $this->json(['error' => 'Team not found.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $payload = $this->jsonObject($request);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }

        if (!isset($payload['drivers']) || !is_array($payload['drivers']) || !array_is_list($payload['drivers'])) {
            return $this->json(['error' => 'The "drivers" field must be a JSON array.'], JsonResponse::HTTP_BAD_REQUEST);
        }
        if ($payload['drivers'] === [] || count($payload['drivers']) > 3) {
            return $this->json(['error' => 'Provide between one and three driver assignments.'], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $teamDrivers = [];
        foreach ($this->driverRepository->findBy(['team' => $team]) as $driver) {
            $teamDrivers[$driver->getId()] = $driver;
        }

        $seenIds = [];
        foreach ($payload['drivers'] as $assignment) {
            if (
                !$assignment instanceof \stdClass
                || !is_int($assignment->id ?? null)
                || $assignment->id < 1
                || !is_bool($assignment->isStarter ?? null)
            ) {
                return $this->json(
                    ['error' => 'Each driver assignment needs an integer id and a boolean isStarter value.'],
                    JsonResponse::HTTP_BAD_REQUEST,
                );
            }

            $driverId = $assignment->id;
            if (isset($seenIds[$driverId])) {
                return $this->json(['error' => 'Driver ids must be unique.'], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }
            $seenIds[$driverId] = true;

            $driver = $this->driverRepository->find($driverId);
            if (!$driver instanceof Driver) {
                return $this->json(['error' => sprintf('Driver %d was not found.', $driverId)], JsonResponse::HTTP_NOT_FOUND);
            }

            $driver->setTeam($team)->setIsStarter($assignment->isStarter);
            $teamDrivers[$driverId] = $driver;
        }

        if (count($teamDrivers) > 3) {
            return $this->json(['error' => 'A team cannot have more than three drivers.'], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $starterCount = count(array_filter(
            $teamDrivers,
            static fn (Driver $driver): bool => $driver->isStarter() === true,
        ));
        if ($starterCount > 2) {
            return $this->json(['error' => 'A team cannot have more than two starters.'], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->entityManager->flush();
        ksort($teamDrivers);

        return $this->json([
            'team' => $this->serializeTeam($team),
            'drivers' => array_map(
                fn (Driver $driver): array => $this->serializeDriver($driver),
                array_values($teamDrivers),
            ),
        ]);
    }

    #[Route('/api/infractions', name: 'api_infractions_list', methods: ['GET'], defaults: ['_format' => 'json'])]
    public function listInfractions(Request $request): JsonResponse
    {
        $team = null;
        $driver = null;
        $date = null;
        $query = $request->query->all();

        if (array_key_exists('teamId', $query)) {
            $teamId = $this->parsePositiveInteger($query['teamId']);
            if ($teamId === null) {
                return $this->json(['error' => 'teamId must be a positive integer.'], JsonResponse::HTTP_BAD_REQUEST);
            }
            $team = $this->teamRepository->find($teamId);
            if (!$team instanceof Team) {
                return $this->json(['error' => 'Team not found.'], JsonResponse::HTTP_NOT_FOUND);
            }
        }

        if (array_key_exists('driverId', $query)) {
            $driverId = $this->parsePositiveInteger($query['driverId']);
            if ($driverId === null) {
                return $this->json(['error' => 'driverId must be a positive integer.'], JsonResponse::HTTP_BAD_REQUEST);
            }
            $driver = $this->driverRepository->find($driverId);
            if (!$driver instanceof Driver) {
                return $this->json(['error' => 'Driver not found.'], JsonResponse::HTTP_NOT_FOUND);
            }
        }

        if (array_key_exists('date', $query)) {
            $dateValue = $query['date'];
            if (!is_string($dateValue) || ($date = $this->parseDate($dateValue)) === null) {
                return $this->json(['error' => 'date must use the YYYY-MM-DD format.'], JsonResponse::HTTP_BAD_REQUEST);
            }
        }

        $infractions = $this->infractionRepository->findFiltered($team, $driver, $date);

        return $this->json(array_map(
            fn (Infraction $infraction): array => $this->serializeInfraction($infraction),
            $infractions,
        ));
    }

    #[Route('/api/infractions', name: 'api_infractions_create', methods: ['POST'], defaults: ['_format' => 'json'])]
    public function createInfraction(Request $request): JsonResponse
    {
        $payload = $this->jsonObject($request);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }

        foreach (['raceName', 'description', 'date'] as $field) {
            if (!isset($payload[$field]) || !is_string($payload[$field]) || trim($payload[$field]) === '') {
                return $this->json(['error' => sprintf('"%s" is required and must be a string.', $field)], JsonResponse::HTTP_BAD_REQUEST);
            }
        }

        $occurredAt = $this->parseDate($payload['date']);
        if ($occurredAt === null) {
            return $this->json(['error' => '"date" must use the YYYY-MM-DD format.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $penaltyPoints = null;
        if (array_key_exists('penaltyPoints', $payload) && $payload['penaltyPoints'] !== null) {
            if (!is_int($payload['penaltyPoints']) || $payload['penaltyPoints'] < 0 || $payload['penaltyPoints'] > 12) {
                return $this->json(['error' => '"penaltyPoints" must be an integer between 0 and 12.'], JsonResponse::HTTP_BAD_REQUEST);
            }
            $penaltyPoints = $payload['penaltyPoints'];
        }

        $fineAmount = null;
        if (array_key_exists('fineAmount', $payload) && $payload['fineAmount'] !== null) {
            if (
                (!is_int($payload['fineAmount']) && !is_float($payload['fineAmount']))
                || !is_finite((float) $payload['fineAmount'])
                || $payload['fineAmount'] <= 0
                || $payload['fineAmount'] > 99999999.99
            ) {
                return $this->json(['error' => '"fineAmount" must be a positive number with at most eight integer digits.'], JsonResponse::HTTP_BAD_REQUEST);
            }
            $fineAmount = number_format((float) $payload['fineAmount'], 2, '.', '');
        }

        $driverId = $payload['driverId'] ?? null;
        $teamId = $payload['teamId'] ?? null;
        if (($driverId === null) === ($teamId === null)) {
            return $this->json(['error' => 'Specify exactly one of driverId or teamId.'], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $driver = null;
        $team = null;
        if ($driverId !== null) {
            if (!is_int($driverId) || $driverId < 1) {
                return $this->json(['error' => '"driverId" must be a positive integer.'], JsonResponse::HTTP_BAD_REQUEST);
            }
            $driver = $this->driverRepository->find($driverId);
            if (!$driver instanceof Driver) {
                return $this->json(['error' => 'Driver not found.'], JsonResponse::HTTP_NOT_FOUND);
            }
        } else {
            if (!is_int($teamId) || $teamId < 1) {
                return $this->json(['error' => '"teamId" must be a positive integer.'], JsonResponse::HTTP_BAD_REQUEST);
            }
            $team = $this->teamRepository->find($teamId);
            if (!$team instanceof Team) {
                return $this->json(['error' => 'Team not found.'], JsonResponse::HTTP_NOT_FOUND);
            }
        }

        $infraction = (new Infraction())
            ->setRaceName(trim($payload['raceName']))
            ->setDescription(trim($payload['description']))
            ->setOccurredAt($occurredAt)
            ->setPenaltyPoints($penaltyPoints)
            ->setFineAmount($fineAmount)
            ->setDriver($driver)
            ->setTeam($team);

        $violations = $this->validator->validate($infraction);
        if (count($violations) > 0) {
            return $this->json([
                'error' => 'The infraction is invalid.',
                'violations' => array_map(
                    static fn ($violation): array => [
                        'field' => $violation->getPropertyPath(),
                        'message' => $violation->getMessage(),
                    ],
                    iterator_to_array($violations),
                ),
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (($penaltyPoints ?? 0) > 0) {
            $existingPenaltyPoints = $driver instanceof Driver
                ? $this->infractionRepository->sumPenaltyPointsForDriver($driver)
                : $this->infractionRepository->sumPenaltyPointsForTeam($team);
            if ($existingPenaltyPoints + $penaltyPoints > 12) {
                return $this->json(
                    ['error' => 'The target cannot receive more than 12 cumulative penalty points.'],
                    JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                );
            }
        }

        if ($driver instanceof Driver) {
            $newLicencePoints = (int) $driver->getLicencePoints() - ($penaltyPoints ?? 0);
            $driver->setLicencePoints($newLicencePoints);
            if ($newLicencePoints < 1) {
                $driver->setIsSuspended(true);
            }
        }

        $this->entityManager->persist($infraction);
        $this->entityManager->flush();

        return $this->json(
            $this->serializeInfraction($infraction),
            JsonResponse::HTTP_CREATED,
        );
    }

    private function jsonObject(Request $request): array|JsonResponse
    {
        $contentType = strtolower($request->headers->get('Content-Type', ''));
        if (!str_starts_with($contentType, 'application/json')) {
            return $this->json(['error' => 'Content-Type must be application/json.'], JsonResponse::HTTP_UNSUPPORTED_MEDIA_TYPE);
        }

        try {
            $payload = json_decode($request->getContent(), false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->json(['error' => 'The request body must contain valid JSON.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (!$payload instanceof \stdClass) {
            return $this->json(['error' => 'The request body must be a JSON object.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        return get_object_vars($payload);
    }

    private function parsePositiveInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!is_string($value) || !ctype_digit($value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $integer === false ? null : $integer;
    }

    private function parseDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            return null;
        }

        return $date;
    }

    private function serializeTeam(Team $team): array
    {
        $engine = $team->getEngine();

        return [
            'id' => $team->getId(),
            'name' => $team->getName(),
            'engine' => $engine === null ? null : [
                'id' => $engine->getId(),
                'brand' => $engine->getBrand(),
            ],
        ];
    }

    private function serializeDriver(Driver $driver, bool $includeTeam = true): array
    {
        return [
            'id' => $driver->getId(),
            'firstName' => $driver->getFirstName(),
            'lastName' => $driver->getLastName(),
            'startedAt' => $driver->getStartedAt()?->format('Y-m-d'),
            'licencePoints' => $driver->getLicencePoints(),
            'isStarter' => $driver->isStarter(),
            'isSuspended' => $driver->isSuspended(),
            'team' => $includeTeam && $driver->getTeam() instanceof Team
                ? $this->serializeTeam($driver->getTeam())
                : null,
        ];
    }

    private function serializeInfraction(Infraction $infraction): array
    {
        return [
            'id' => $infraction->getId(),
            'raceName' => $infraction->getRaceName(),
            'description' => $infraction->getDescription(),
            'occurredAt' => $infraction->getOccurredAt()?->format('Y-m-d'),
            'penaltyPoints' => $infraction->getPenaltyPoints(),
            'fineAmount' => $infraction->getFineAmount(),
            'driver' => $infraction->getDriver() instanceof Driver
                ? [
                    'id' => $infraction->getDriver()->getId(),
                    'firstName' => $infraction->getDriver()->getFirstName(),
                    'lastName' => $infraction->getDriver()->getLastName(),
                ]
                : null,
            'team' => $infraction->getTeam() instanceof Team
                ? [
                    'id' => $infraction->getTeam()->getId(),
                    'name' => $infraction->getTeam()->getName(),
                ]
                : null,
        ];
    }
}
