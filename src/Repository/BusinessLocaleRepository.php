<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\BusinessLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<BusinessLocale>
 */
class BusinessLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, BusinessLocale::class, $orderByBuilder);
    }
}
