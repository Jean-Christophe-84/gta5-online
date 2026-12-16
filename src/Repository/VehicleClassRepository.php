<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleClass;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<VehicleClass>
 */
class VehicleClassRepository extends AbstractReferenceRepository
{
    protected const array COLUMNS = ['vehicle_class.bicycle'];

    protected const string TABLE = 'vehicle_class';

    protected const bool TRANSLATION_REQUIRED = true;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleClass::class, $orderByBuilder);
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'vehicles' => 'SELECT vehicle.name FROM vehicle_vehicle_class INNER JOIN vehicle ON vehicle.id = vehicle_vehicle_class.vehicle_id WHERE vehicle_vehicle_class.vehicle_class_id = :id ORDER BY vehicle.name',
        ];
    }
}
