<?php

namespace App\Helper;

use App\Entity\Property;
use App\Repository\PropertyListRepository;
use App\Repository\PropertyRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class PropertyHelper
{
    public function __construct(
        private ConfigurationHelper $configurationHelper, private PropertyListRepository $propertyListRepository,
        private PropertyRepository  $propertyRepository, private RequestStack $requestStack, private Security $security
    ) {
    }

    /**
     * @throws DoctrineDBALException
     */
    public function addMissingUserRows(): void
    {
        $this->propertyRepository->insertMissingUserRows($this->getUserId());
    }

    /**
     * @param list<array<string, mixed>> $properties
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function addPropertyTwos(array $properties): array
    {
        foreach ($properties as $key => $property) {
            $properties[$key]['propertyTwoIds'] = $property['propertyTwoIds'] ? explode('+', $property['propertyTwoIds']) : [];
        }

        $propertyTwos = $this->getPropertiesByIds(array_unique(array_merge([], ...array_column($properties, 'propertyTwoIds'))));

        foreach ($properties as $key => $property) {
            $properties[$key]['propertyTwos'] = array_values(
                array_filter($propertyTwos, fn(int|string $id): bool => in_array($id, $property['propertyTwoIds']), ARRAY_FILTER_USE_KEY)
            );

            usort(
                $properties[$key]['propertyTwos'],
                fn(array $firstPropertyTwo, array $secondPropertyTwo): int => array_search($firstPropertyTwo['id'], $property['propertyTwoIds']) <=> array_search($secondPropertyTwo['id'], $property['propertyTwoIds'])
            );

            unset($properties[$key]['propertyTwoIds']);
        }

        return $properties;
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function countProperties(array $filter): int
    {
        return $this->propertyListRepository->countList($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $propertyId): void
    {
        $path = $this->propertyRepository->findPath($propertyId);

        $this->propertyRepository->delete($propertyId);

        $this->configurationHelper->removeUpload('property', $path);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getBusinessMaximumMessage(?int $propertyId, ?int $businessId, bool $owned, bool $wanted): ?string
    {
        if (!$businessId || (!$owned && !$wanted)) {
            return null;
        }

        if (!$business = $this->getBusinessMaximums($propertyId)[$businessId] ?? null) {
            return null;
        }

        if ($owned && $business['ownedMessage']) {
            return $business['ownedMessage'];
        }

        return $wanted ? $business['wantedMessage'] : null;
    }

    /**
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getBusinessMaximums(?int $propertyId = null): array
    {
        $isPropertyTwo = $propertyId && $this->propertyRepository->isPropertyTwo($propertyId);

        $businesses = [];

        foreach ($this->propertyRepository->findBusinessMaximums($propertyId, $this->getUserId(), $this->getLocaleId()) as $business) {
            foreach (['owned', 'wanted'] as $type) {
                $business[$type . 'Message'] = !$isPropertyTwo && $business[$type] >= $business['maximumNumber'] ? $this->configurationHelper->mbUcfirst(
                    $this->configurationHelper->getTranslateLocale(
                        'you_can_not_select_this_property_maximum_reached',
                        ['business' => $business['businessName'], 'maximum' => $business['maximumNumber'], 'type' => $type]
                    )
                ) : null;
            }

            $businesses[$business['id']] = $business;
        }

        return $businesses;
    }

    /**
     * @return array{blockers: list<array{count: int, names: list<mixed>, type: string}>, warnings: list<string>}
     * @throws DoctrineDBALException
     */
    public function getDeletion(int $propertyId): array
    {
        $warnings = [];

        foreach ($this->propertyRepository->countDeletionWarnings($propertyId) as $key => $count) {
            if ($count) {
                $warnings[] = $this->configurationHelper->getTranslateLocale($key, ['count' => $count]);
            }
        }

        return ['blockers' => $this->propertyRepository->findDeletionBlockers($propertyId, $this->getLocaleId()), 'warnings' => $warnings];
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilter(bool $defaultFilter = false): array
    {
        $default =
            [
                'owned'                  => null,
                'wanted'                 => null,
                'propertyTypeId'         => 0,
                'businessId'             => 0,
                'propertyAreaId'         => 0,
                'propertyLocationId'     => 0,
                'titleUpdateId'          => 0,
                'capacityVehicles'       => null,
                'capacityBicycles'       => null,
                'propertyAcquisitionIds' => [],
                'search'                 => '',
                'page'                   => 1,
                'order'                  => ['property-name' => 'ASC']
            ];
        $filter  = $this->requestStack->getSession()->get('property');

        return $defaultFilter || !$filter || array_diff_key($default, $filter) ? $default : $this->keepPageInRange($filter);
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterBusinessIds(array $filter): array|int
    {
        return $this->propertyListRepository->findFilterBusinessIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterCapacityBicycles(array $filter): array|int
    {
        return $this->propertyListRepository->findFilterCapacityBicycles($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterCapacityVehicles(array $filter): array|int
    {
        return $this->propertyListRepository->findFilterCapacityVehicles($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getFilterOwneds(array $filter): array
    {
        return $this->propertyListRepository->findFilterOwneds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterPropertyAcquisitionIds(array $filter): array|int
    {
        return $this->propertyListRepository->findFilterPropertyAcquisitionIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterPropertyAreaIds(array $filter): array|int
    {
        return $this->propertyListRepository->findFilterPropertyAreaIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterPropertyLocationIds(array $filter): array|int
    {
        return $this->propertyListRepository->findFilterPropertyLocationIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterPropertyTypeIds(array $filter): array|int
    {
        return $this->propertyListRepository->findFilterPropertyTypeIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function getFilterTitleUpdateIds(array $filter): array|int
    {
        return $this->propertyListRepository->findFilterTitleUpdateIds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getFilterWanteds(array $filter): array
    {
        return $this->propertyListRepository->findFilterWanteds($filter, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function getParameters(array $filter): array
    {
        return [
            'filter'                       => $filter,
            'filterBusinessIds'            => $this->getFilterBusinessIds($filter),
            'filterCapacityBicycles'       => $this->getFilterCapacityBicycles($filter),
            'filterCapacityVehicles'       => $this->getFilterCapacityVehicles($filter),
            'filterOwneds'                 => $this->getFilterOwneds($filter),
            'filterPropertyAcquisitionIds' => $this->getFilterPropertyAcquisitionIds($filter),
            'filterPropertyAreaIds'        => $this->getFilterPropertyAreaIds($filter),
            'filterPropertyLocationIds'    => $this->getFilterPropertyLocationIds($filter),
            'filterPropertyTypeIds'        => $this->getFilterPropertyTypeIds($filter),
            'filterWanteds'                => $this->getFilterWanteds($filter),
            'filterTitleUpdateIds'         => $this->getFilterTitleUpdateIds($filter),
            'properties'                   => $this->getProperties($filter),
            'summary'                      => $this->security->isGranted(Property::PERMISSION_PROPERTY_OWN) ? $this->getSummary($filter) : null,
            'sumVehiclesPrices'            => $this->configurationHelper->formatNumber(
                $this->propertyListRepository->sumColumn($filter, $this->getUserId(), $this->getLocaleId(), 'vehicles_price')
            ),
            'totalNames'                   => $this->getTotalNames()
        ];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getParentPropertyMessage(?int $propertyId, bool $owned): ?string
    {
        if (!$propertyId || !$owned) {
            return null;
        }

        $parent = $this->propertyRepository->findParentProperties($propertyId, $this->getUserId());

        if (!$parent['names'] || $parent['owned']) {
            return null;
        }

        return $this->configurationHelper->mbUcfirst(
            $this->configurationHelper->getTranslateLocale('you_can_not_own_this_property_without_its_parent_property', ['names' => $parent['names']])
        );
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getProperties(array $filter): array
    {
        return $this->configurationHelper->removeExternalData(
            $this->addPropertyTwos(
                $this->propertyListRepository->findList($filter, $this->getUserId(), $this->getLocaleId(), $this->configurationHelper->getPerPage())
            )
        );
    }

    /**
     * @param array<int|string> $propertyIds
     * @return array<int, array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function getPropertiesByIds(array $propertyIds): array
    {
        $properties = $this->propertyRepository->findByIds($propertyIds, $this->getUserId(), $this->getLocaleId());

        return array_column($this->configurationHelper->removeExternalData($properties), null, 'id');
    }

    /**
     * @return array<string, mixed>|false
     * @throws DoctrineDBALException
     */
    public function getProperty(int $propertyId): array|false
    {
        return $this->getPropertiesByIds([$propertyId])[$propertyId] ?? false;
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function getSummary(array $filter): array
    {
        return $this->propertyListRepository->findSummary($filter, $this->getUserId(), $this->getLocaleId()) ?: [];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getTotalNames(bool $defaultFilter = false): string
    {
        return $this->configurationHelper->formatNumber($this->countProperties($this->getFilter($defaultFilter)));
    }

    /**
     * @return list<mixed>
     * @throws DoctrineDBALException
     */
    public function getUrls(): array
    {
        return $this->propertyRepository->findUrls();
    }

    /**
     * @return array<string, mixed>|int
     * @throws DoctrineDBALException
     */
    public function getWantedProperty(int $propertyId): array|int
    {
        return $this->propertyRepository->findWantedProperty($propertyId, $this->getUserId(), $this->getLocaleId());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateOwnership(int $propertyId, bool $owned, bool $wanted): void
    {
        $this->propertyRepository->updateOwnership($propertyId, $this->getUserId(), $owned, $wanted);

        if (!$owned) {
            $this->propertyRepository->releaseSubproperties($propertyId, $this->getUserId());
        }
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
        if ($filter['page'] > 1 && $this->countProperties($filter) <= ($filter['page'] - 1) * $this->configurationHelper->getPerPage()) {
            $filter['page'] = 1;

            $this->requestStack->getSession()->set('property', $filter);
        }

        return $filter;
    }
}
