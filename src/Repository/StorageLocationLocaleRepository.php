<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\StorageLocationLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<StorageLocationLocale>
 */
class StorageLocationLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, StorageLocationLocale::class, $orderByBuilder);
    }
}
