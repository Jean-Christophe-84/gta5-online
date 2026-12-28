<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropertyArea;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<PropertyArea>
 */
class PropertyAreaRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, PropertyArea::class, $orderByBuilder);
    }
}
