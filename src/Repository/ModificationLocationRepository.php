<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ModificationLocation;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<ModificationLocation>
 */
class ModificationLocationRepository extends AbstractReferenceRepository
{
    protected const string TABLE = 'modification_location';

    protected const bool TRANSLATION_REQUIRED = true;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, ModificationLocation::class, $orderByBuilder);
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'vehicles' => 'SELECT vehicle.name FROM vehicle_modification_location INNER JOIN vehicle ON vehicle.id = vehicle_modification_location.vehicle_id WHERE vehicle_modification_location.modification_location_id = :id ORDER BY vehicle.name',
        ];
    }
}
