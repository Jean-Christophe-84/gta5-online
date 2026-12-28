<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ModificationLocationLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<ModificationLocationLocale>
 */
class ModificationLocationLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, ModificationLocationLocale::class, $orderByBuilder);
    }
}
