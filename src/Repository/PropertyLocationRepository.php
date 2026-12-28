<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropertyLocation;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<PropertyLocation>
 */
class PropertyLocationRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, PropertyLocation::class, $orderByBuilder);
    }
}
