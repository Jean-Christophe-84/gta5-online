<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\PropertyTypeRepository;
use App\Repository\StorageLocationLocaleRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class PropertyTypeHelper extends AbstractReferenceHelper
{
    public function __construct(
        ConfigurationHelper $configurationHelper, private PropertyTypeRepository $propertyTypeRepository, RequestStack $requestStack,
        private StorageLocationLocaleRepository $storageLocationLocaleRepository,
    ) {
        parent::__construct($configurationHelper, $requestStack);
    }

    /**
     * @param array<string, mixed>|false|null $row
     *
     * @return array<string, mixed>
     */
    public function getBodyParameters(array|false|null $row): array
    {
        return [
            'storageLocationLocales' => $this->storageLocationLocaleRepository->findBy(
                ['locale' => $this->getLocaleId()], ['name' => 'ASC']
            ),
        ];
    }

    public function getFilterFields(): array
    {
        return ['storageLocationIds' => []];
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return array<string, mixed>
     *
     * @throws DoctrineDBALException
     */
    public function getFilterParameters(array $filter): array
    {
        return ['filterStorageLocations' => $this->propertyTypeRepository->findFilterStorageLocations($filter, $this->getLocaleId())];
    }

    protected function getReferenceRepository(): PropertyTypeRepository
    {
        return $this->propertyTypeRepository;
    }
}
