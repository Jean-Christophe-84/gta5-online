<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\BusinessGoodLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<BusinessGoodLocale>
 */
class BusinessGoodLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, BusinessGoodLocale::class, $orderByBuilder);
    }
}
