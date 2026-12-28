<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WeaponWeaponAcquisition;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<WeaponWeaponAcquisition>
 */
class WeaponWeaponAcquisitionRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, WeaponWeaponAcquisition::class, $orderByBuilder);
    }
}
