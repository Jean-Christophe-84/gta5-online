<?php

namespace App\Helper;

use App\Entity\Vehicle;
use App\Repository\VehicleListRepository;
use App\Repository\VehicleRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class VehicleHelper
{
    public function __construct(
        private ConfigurationHelper $configurationHelper, private PropertyHelper $propertyHelper, private RequestStack $requestStack,
        private Security            $security, private VehicleListRepository $vehicleListRepository, private VehicleRepository $vehicleRepository
    ) {
    }

    /**
     * @throws DoctrineDBALException
     */
    public function addMissingUserRows(): void
    {
        $this->vehicleRepository->insertMissingUserRows($this->getUserId());
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function countVehicles(array $filter): int
    {
        return $this->vehicleListRepository->countList($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $vehicleId): void
    {
        $path = $this->vehicleRepository->findPath($vehicleId);

        $this->vehicleRepository->delete($vehicleId);

        $this->configurationHelper->removeUpload('vehicle', $path);
    }

    /**
     * @return array{blockers: list<array{count: int, names: list<mixed>, type: string}>, warnings: list<string>}
     * @throws DoctrineDBALException
     */
    public function getDeletion(int $vehicleId): array
    {
        $warnings = [];

        foreach ($this->vehicleRepository->countDeletionWarnings($vehicleId) as $key => $count) {
            if ($count) {
                $warnings[] = $this->configurationHelper->getTranslateLocale($key, ['count' => $count]);
            }
        }

        return ['blockers' => $this->vehicleRepository->findDeletionBlockers($vehicleId, $this->getLocaleId()), 'warnings' => $warnings];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getEvolutionLabelVehicle(int $evolution): string
    {
        $filter = match ($evolution) {
            Vehicle::FILTER_EVOLUTION_ALL             => 'all',
            Vehicle::FILTER_EVOLUTION_YES             => 'yes',
            Vehicle::FILTER_EVOLUTION_YES_WITH_OTHERS => 'yes_with_others',
            Vehicle::FILTER_EVOLUTION_NO_WITH_OTHERS  => 'no_with_others',
            Vehicle::FILTER_EVOLUTION_NO              => 'no',
            default                                   => null,
        };

        if ($filter === null) {
            return '';
        }

        return $this->configurationHelper->mbUcfirst(
            $this->configurationHelper->getTranslateLocale('filter_evolution', ['entity' => 'vehicles', 'filter' => $filter])
        );
    }

    /**
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function getFilter(bool $defaultFilter = false): array
    {
        $default = [
            'vehicleManufacturerId'    => 0,
            'titleUpdateId'            => 0,
            'owned'                    => null,
            'propertyId'               => 0,
            'wantedPropertyId'         => 0,
            'seats'                    => 0,
            'vehicleClassIds'          => [],
            'vehicleAcquisitionIds'    => [],
            'storageLocationIds'       => [],
            'search'                   => '',
            'vehicleTwo'               => 0,
            'optimized'                => null,
            'evolution'                => 0,
            'wantedProperty'           => null,
            'notVehicleClassIds'       => [],
            'notVehicleAcquisitionIds' => [],
            'notStorageLocationIds'    => [],
            'page'                     => 1,
            'order'                    => ['vehicle-name' => 'ASC']
        ];
        $filter  = $this->requestStack->getSession()->get('vehicle');

        return $defaultFilter || !$filter || array_diff_key($default, $filter) ? $default : $this->keepPageInRange($filter);
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function getFilterEvolutions(array $filter, int $evolution): array
    {
        return $this->vehicleListRepository->findFilterEvolutions($filter, $evolution, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterNotStorageLocationIds(array $filter): array|int
    {
        return $this->vehicleListRepository->findFilterNotStorageLocationIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterNotVehicleAcquisitionIds(array $filter): array|int
    {
        return $this->vehicleListRepository->findFilterNotVehicleAcquisitionIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterNotVehicleClassIds(array $filter): array|int
    {
        return $this->vehicleListRepository->findFilterNotVehicleClassIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getFilterOptimizeds(array $filter): array
    {
        return $this->vehicleListRepository->findFilterOptimizeds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getFilterOwneds(array $filter): array
    {
        return $this->vehicleListRepository->findFilterOwneds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getFilterPropertyIds(array $filter): array
    {
        return array_filter(
            $this->addPropertyTwos($this->vehicleListRepository->findFilterPropertyIds($filter, $this->getUserId(), $this->getLocaleId())),
            fn(array $property): bool => !empty($property['propertyTwos']) || $property['capacityVehicles'] != 0 || $property['capacityBicycles'] != 0
        );
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterSeats(array $filter): array|int
    {
        return $this->vehicleListRepository->findFilterSeats($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterStorageLocationIds(array $filter): array|int
    {
        return $this->vehicleListRepository->findFilterStorageLocationIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterTitleUpdateIds(array $filter): array|int
    {
        return $this->vehicleListRepository->findFilterTitleUpdateIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterVehicleAcquisitionIds(array $filter): array|int
    {
        return $this->vehicleListRepository->findFilterVehicleAcquisitionIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterVehicleClassIds(array $filter): array|int
    {
        return $this->vehicleListRepository->findFilterVehicleClassIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterVehicleManufacturerIds(array $filter): array|int
    {
        return $this->vehicleListRepository->findFilterVehicleManufacturerIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function getFilterVehicleTwos(array $filter, int $vehicleTwo): array
    {
        return $this->vehicleListRepository->findFilterVehicleTwos($filter, $vehicleTwo, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getFilterWantedProperties(array $filter): array
    {
        return $this->vehicleListRepository->findFilterWantedProperties($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getFilterWantedPropertyIds(array $filter): array
    {
        return array_filter(
            $this->addPropertyTwos($this->vehicleListRepository->findFilterWantedPropertyIds($filter, $this->getUserId(), $this->getLocaleId())),
            fn(array $property): bool => !empty($property['propertyTwos']) || $property['capacityVehicles'] != 0 || $property['capacityBicycles'] != 0
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getNameAndAverageVehicle(int $vehicleId): string
    {
        $vehicle = $this->vehicleRepository->findNameAndAverage($vehicleId);

        return ($vehicle['name'] ?? '') . ' (' . $this->configurationHelper->formatPercent($vehicle['average'] ?? 0, 2) . ')';
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function getParameters(array $filter): array
    {
        return [
            'filter'                         => $filter,
            'filterEvolutions'               => array_map(
                fn(int $evolution): array => ['evolution' => $evolution] + $this->getFilterEvolutions($filter, $evolution),
                [
                    Vehicle::FILTER_EVOLUTION_YES,
                    Vehicle::FILTER_EVOLUTION_YES_WITH_OTHERS,
                    Vehicle::FILTER_EVOLUTION_NO_WITH_OTHERS,
                    Vehicle::FILTER_EVOLUTION_NO
                ]
            ),
            'filterOwneds'                   => $this->getFilterOwneds($filter),
            'filterNotStorageLocationIds'    => $this->getFilterNotStorageLocationIds($filter),
            'filterNotVehicleAcquisitionIds' => $this->getFilterNotVehicleAcquisitionIds($filter),
            'filterNotVehicleClassIds'       => $this->getFilterNotVehicleClassIds($filter),
            'filterOptimizeds'               => $this->getFilterOptimizeds($filter),
            'filterPropertyIds'              => $this->getFilterPropertyIds($filter),
            'filterWantedProperties'         => $this->getFilterWantedProperties($filter),
            'filterWantedPropertyIds'        => $this->getFilterWantedPropertyIds($filter),
            'filterSeats'                    => $this->getFilterSeats($filter),
            'filterStorageLocationIds'       => $this->getFilterStorageLocationIds($filter),
            'filterTitleUpdateIds'           => $this->getFilterTitleUpdateIds($filter),
            'filterVehicleAcquisitionIds'    => $this->getFilterVehicleAcquisitionIds($filter),
            'filterVehicleClassIds'          => $this->getFilterVehicleClassIds($filter),
            'filterVehicleManufacturerIds'   => $this->getFilterVehicleManufacturerIds($filter),
            'filterVehicleTwos'              => array_map(
                fn(int $vehicleTwo): array => ['vehicleTwo' => $vehicleTwo] + $this->getFilterVehicleTwos($filter, $vehicleTwo),
                [
                    Vehicle::FILTER_VEHICLE_TWO_YES,
                    Vehicle::FILTER_VEHICLE_TWO_YES_WITH_OTHERS,
                    Vehicle::FILTER_VEHICLE_TWO_NO_WITH_OTHERS,
                    Vehicle::FILTER_VEHICLE_TWO_NO
                ]
            ),
            'properties'                     => $this->getProperties(),
            'wantedProperties'               => $this->getWantedProperties(),
            'summary'                        => $this->security->isGranted(Vehicle::PERMISSION_VEHICLE_OWN) ? $this->getSummary($filter) : null,
            'totalNames'                     => $this->getTotalNames(),
            'vehicles'                       => $this->getVehicles($filter)
        ];
    }

    /**
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function getPlaces(): array
    {
        return $this->vehicleRepository->findPlaces($this->getUserId());
    }

    /**
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getProperties(): array
    {
        return $this->addPropertyTwos($this->vehicleRepository->findOwnedProperties($this->getUserId(), $this->getLocaleId()));
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function getSummary(array $filter): array
    {
        return array_merge($this->vehicleListRepository->findSummary($filter, $this->getUserId(), $this->getLocaleId()) ?: [], $this->getPlaces());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getTotalNames(bool $defaultFilter = false): string
    {
        return $this->configurationHelper->formatNumber($this->countVehicles($this->getFilter($defaultFilter)));
    }

    /**
     * @return list<mixed>
     * @throws DoctrineDBALException
     */
    public function getUrls(): array
    {
        return $this->vehicleRepository->findUrls();
    }

    /**
     * @return array<string, mixed>|false
     * @throws DoctrineDBALException
     */
    public function getVehicle(int $vehicleId): array|false
    {
        return $this->configurationHelper->removeExternalData([$this->vehicleRepository->findOneTranslated($vehicleId, $this->getUserId(), $this->getLocaleId())])[0];
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getVehicles(array $filter): array
    {
        return $this->configurationHelper->removeExternalData(
            $this->vehicleListRepository->findList($filter, $this->getUserId(), $this->getLocaleId(), $this->configurationHelper->getPerPage())
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getVehicleTwoLabelVehicle(int $vehicleTwo): string
    {
        $filter = match ($vehicleTwo) {
            Vehicle::FILTER_VEHICLE_TWO_ALL             => 'all',
            Vehicle::FILTER_VEHICLE_TWO_YES             => 'yes',
            Vehicle::FILTER_VEHICLE_TWO_YES_WITH_OTHERS => 'yes_with_others',
            Vehicle::FILTER_VEHICLE_TWO_NO_WITH_OTHERS  => 'no_with_others',
            Vehicle::FILTER_VEHICLE_TWO_NO              => 'no',
            default                                     => null,
        };

        if ($filter === null) {
            return '';
        }

        return $this->configurationHelper->mbUcfirst(
            $this->configurationHelper->getTranslateLocale('filter_two', ['entity' => 'vehicles', 'filter' => $filter])
        );
    }

    /**
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getWantedProperties(): array
    {
        return $this->addPropertyTwos($this->vehicleRepository->findWantedProperties($this->getUserId(), $this->getLocaleId()), true);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function releaseLinkedEvolutions(int $vehicleId): void
    {
        $this->vehicleRepository->releaseLinkedEvolutions($vehicleId, $this->getUserId());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateOwnership(int $vehicleId, bool $owned, ?int $propertyId, ?int $wantedPropertyId): void
    {
        $this->vehicleRepository->updateOwnership($vehicleId, $this->getUserId(), $owned, $propertyId, $wantedPropertyId);

        if ($owned) {
            $this->releaseLinkedEvolutions($vehicleId);
        }
    }

    /**
     * @param list<array<string, mixed>> $properties
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    private function addPropertyTwos(array $properties, bool $wanted = false): array
    {
        foreach ($properties as $key => $property) {
            $properties[$key]['propertyTwos'] = array_map(
                fn(string $propertyTwoId): array|int|false => $wanted ? $this->propertyHelper->getWantedProperty((int)$propertyTwoId) : $this->propertyHelper->getProperty((int)$propertyTwoId),
                $property['propertyTwoIds'] ? explode('+', $property['propertyTwoIds']) : []
            );

            unset($properties[$key]['propertyTwoIds']);
        }

        return $properties;
    }

    private function getLocaleId(): int
    {
        return $this->configurationHelper->getUser()->getLocale()->id;
    }

    private function getUserId(): int
    {
        return $this->configurationHelper->getUser()->id;
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    private function keepPageInRange(array $filter): array
    {
        if ($filter['page'] > 1 && $this->countVehicles($filter) <= ($filter['page'] - 1) * $this->configurationHelper->getPerPage()) {
            $filter['page'] = 1;

            $this->requestStack->getSession()->set('vehicle', $filter);
        }

        return $filter;
    }
}
