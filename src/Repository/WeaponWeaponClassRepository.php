<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WeaponWeaponClass;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<WeaponWeaponClass>
 */
class WeaponWeaponClassRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, WeaponWeaponClass::class, $orderByBuilder);
    }
}
