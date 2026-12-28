<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropertyUser;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<PropertyUser>
 */
class PropertyUserRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, PropertyUser::class, $orderByBuilder);
    }
}
