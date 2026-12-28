<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleDrivetrainLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<VehicleDrivetrainLocale>
 */
class VehicleDrivetrainLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleDrivetrainLocale::class, $orderByBuilder);
    }
}
