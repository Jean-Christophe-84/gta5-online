<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DeliveryMethodLocale;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<DeliveryMethodLocale>
 */
class DeliveryMethodLocaleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, DeliveryMethodLocale::class, $orderByBuilder);
    }
}
