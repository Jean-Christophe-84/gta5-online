<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WeaponAcquisitionLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<WeaponAcquisitionLocale>
 */
class WeaponAcquisitionLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, WeaponAcquisitionLocale::class, $orderByBuilder);
    }
}
