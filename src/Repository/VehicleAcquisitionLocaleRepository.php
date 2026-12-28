<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleAcquisitionLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<VehicleAcquisitionLocale>
 */
class VehicleAcquisitionLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleAcquisitionLocale::class, $orderByBuilder);
    }
}
