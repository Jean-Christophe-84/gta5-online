<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HeistKortzCenterSecondaryLoot;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<HeistKortzCenterSecondaryLoot>
 */
class HeistKortzCenterSecondaryLootRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, HeistKortzCenterSecondaryLoot::class, $orderByBuilder);
    }
}
