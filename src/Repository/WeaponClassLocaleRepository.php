<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WeaponClassLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<WeaponClassLocale>
 */
class WeaponClassLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, WeaponClassLocale::class, $orderByBuilder);
    }
}
