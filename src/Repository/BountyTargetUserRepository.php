<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\BountyTargetUser;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<BountyTargetUser>
 */
class BountyTargetUserRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, BountyTargetUser::class, $orderByBuilder);
    }
}
