<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropertyPropertyAcquisition;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<PropertyPropertyAcquisition>
 */
class PropertyPropertyAcquisitionRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, PropertyPropertyAcquisition::class, $orderByBuilder);
    }
}
