<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropertyTypeStorageLocation;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<PropertyTypeStorageLocation>
 */
class PropertyTypeStorageLocationRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, PropertyTypeStorageLocation::class, $orderByBuilder);
    }
}
