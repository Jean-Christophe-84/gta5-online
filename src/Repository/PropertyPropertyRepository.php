<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropertyProperty;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<PropertyProperty>
 */
class PropertyPropertyRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, PropertyProperty::class, $orderByBuilder);
    }
}
