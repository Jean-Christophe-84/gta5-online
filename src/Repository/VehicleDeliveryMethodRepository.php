<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleDeliveryMethod;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<VehicleDeliveryMethod>
 */
class VehicleDeliveryMethodRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleDeliveryMethod::class, $orderByBuilder);
    }
}
