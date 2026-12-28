<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\BountyMission;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<BountyMission>
 */
class BountyMissionRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, BountyMission::class, $orderByBuilder);
    }
}
