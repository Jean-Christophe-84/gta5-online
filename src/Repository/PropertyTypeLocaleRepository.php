<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropertyTypeLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<PropertyTypeLocale>
 */
class PropertyTypeLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, PropertyTypeLocale::class, $orderByBuilder);
    }
}
