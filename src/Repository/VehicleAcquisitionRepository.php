<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleAcquisition;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<VehicleAcquisition>
 */
class VehicleAcquisitionRepository extends AbstractReferenceRepository
{
    protected const array COLUMNS = ['vehicle_acquisition.acquirable', 'vehicle_acquisition.available', 'vehicle_acquisition.promotion'];

    protected const string TABLE = 'vehicle_acquisition';

    protected const bool TRANSLATION_REQUIRED = true;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleAcquisition::class, $orderByBuilder);
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'vehicles' => 'SELECT vehicle.name FROM vehicle_vehicle_acquisition INNER JOIN vehicle ON vehicle.id = vehicle_vehicle_acquisition.vehicle_id WHERE vehicle_vehicle_acquisition.vehicle_acquisition_id = :id ORDER BY vehicle.name',
        ];
    }
}
