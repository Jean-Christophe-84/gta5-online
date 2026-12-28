<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GroupGtaLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<GroupGtaLocale>
 */
class GroupGtaLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, GroupGtaLocale::class, $orderByBuilder);
    }
}
