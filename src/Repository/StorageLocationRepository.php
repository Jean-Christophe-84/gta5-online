<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\StorageLocation;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<StorageLocation>
 */
class StorageLocationRepository extends AbstractReferenceRepository
{
    protected const array COLUMNS = ['storage_location.property_required AS propertyRequired'];

    protected const string TABLE = 'storage_location';

    protected const bool TRANSLATION_REQUIRED = true;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, StorageLocation::class, $orderByBuilder);
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'property_types' => 'SELECT COALESCE(property_type_locale.name, property_type.id) FROM property_type_storage_location INNER JOIN property_type ON property_type.id = property_type_storage_location.property_type_id LEFT JOIN property_type_locale ON property_type_locale.property_type_id = property_type.id AND property_type_locale.locale_id = :localeId WHERE property_type_storage_location.storage_location_id = :id ORDER BY 1',
            'vehicles' => 'SELECT vehicle.name FROM vehicle_storage_location INNER JOIN vehicle ON vehicle.id = vehicle_storage_location.vehicle_id WHERE vehicle_storage_location.storage_location_id = :id ORDER BY vehicle.name',
        ];
    }
}
