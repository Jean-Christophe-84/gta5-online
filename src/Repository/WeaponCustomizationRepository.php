<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WeaponCustomization;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<WeaponCustomization>
 */
class WeaponCustomizationRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, WeaponCustomization::class, $orderByBuilder);
    }
}
