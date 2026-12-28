<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Locale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<Locale>
 */
class LocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, Locale::class, $orderByBuilder);
    }
}
