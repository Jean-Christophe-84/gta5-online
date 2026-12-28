<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleModificationLocation;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<VehicleModificationLocation>
 */
class VehicleModificationLocationRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleModificationLocation::class, $orderByBuilder);
    }
}
