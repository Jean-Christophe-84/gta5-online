<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\BountyMissionLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<BountyMissionLocale>
 */
class BountyMissionLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, BountyMissionLocale::class, $orderByBuilder);
    }
}
