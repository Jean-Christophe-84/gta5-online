<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropertyLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<PropertyLocale>
 */
class PropertyLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, PropertyLocale::class, $orderByBuilder);
    }
}
