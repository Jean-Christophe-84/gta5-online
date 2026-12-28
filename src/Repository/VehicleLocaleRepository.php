<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<VehicleLocale>
 */
class VehicleLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleLocale::class, $orderByBuilder);
    }
}
