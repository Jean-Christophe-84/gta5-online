<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleClassLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<VehicleClassLocale>
 */
class VehicleClassLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleClassLocale::class, $orderByBuilder);
    }
}
