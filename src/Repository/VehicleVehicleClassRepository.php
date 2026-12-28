<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleVehicleClass;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<VehicleVehicleClass>
 */
class VehicleVehicleClassRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleVehicleClass::class, $orderByBuilder);
    }
}
