<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleManufacturer;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<VehicleManufacturer>
 */
class VehicleManufacturerRepository extends AbstractReferenceRepository
{
    protected const array COLUMNS = ['vehicle_manufacturer.real_name AS realName'];

    protected const string TABLE = 'vehicle_manufacturer';

    protected const bool TRANSLATED = false;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleManufacturer::class, $orderByBuilder);
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'vehicles' => 'SELECT vehicle.name FROM vehicle WHERE vehicle.vehicle_manufacturer_id = :id ORDER BY vehicle.name',
        ];
    }
}
