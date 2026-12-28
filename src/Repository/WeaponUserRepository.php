<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WeaponUser;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<WeaponUser>
 */
class WeaponUserRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, WeaponUser::class, $orderByBuilder);
    }
}
