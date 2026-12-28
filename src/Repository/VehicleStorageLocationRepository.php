<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleStorageLocation;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<VehicleStorageLocation>
 */
class VehicleStorageLocationRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleStorageLocation::class, $orderByBuilder);
    }
}
