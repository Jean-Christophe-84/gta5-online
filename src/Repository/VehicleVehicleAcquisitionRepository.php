<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleVehicleAcquisition;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<VehicleVehicleAcquisition>
 */
class VehicleVehicleAcquisitionRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleVehicleAcquisition::class, $orderByBuilder);
    }
}
