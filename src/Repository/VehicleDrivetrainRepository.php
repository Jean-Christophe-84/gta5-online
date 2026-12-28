<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleDrivetrain;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<VehicleDrivetrain>
 */
class VehicleDrivetrainRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleDrivetrain::class, $orderByBuilder);
    }
}
