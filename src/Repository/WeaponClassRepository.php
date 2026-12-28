<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WeaponClass;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<WeaponClass>
 */
class WeaponClassRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, WeaponClass::class, $orderByBuilder);
    }
}
