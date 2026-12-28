<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WeaponLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<WeaponLocale>
 */
class WeaponLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, WeaponLocale::class, $orderByBuilder);
    }
}
