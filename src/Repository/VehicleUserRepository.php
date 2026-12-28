<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleUser;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<VehicleUser>
 */
class VehicleUserRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, VehicleUser::class, $orderByBuilder);
    }
}
