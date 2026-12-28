<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HeistKortzCenterHeistKortzCenterSecondaryLoot;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<HeistKortzCenterHeistKortzCenterSecondaryLoot>
 */
class HeistKortzCenterHeistKortzCenterSecondaryLootRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, HeistKortzCenterHeistKortzCenterSecondaryLoot::class, $orderByBuilder);
    }
}
