<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CustomizationLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<CustomizationLocale>
 */
class CustomizationLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, CustomizationLocale::class, $orderByBuilder);
    }
}
