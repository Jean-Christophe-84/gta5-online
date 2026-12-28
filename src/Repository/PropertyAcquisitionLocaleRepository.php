<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropertyAcquisitionLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<PropertyAcquisitionLocale>
 */
class PropertyAcquisitionLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, PropertyAcquisitionLocale::class, $orderByBuilder);
    }
}
