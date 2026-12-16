<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DeliveryMethod;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<DeliveryMethod>
 */
class DeliveryMethodRepository extends AbstractReferenceRepository
{
    protected const string TABLE = 'delivery_method';

    protected const bool TRANSLATION_REQUIRED = true;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, DeliveryMethod::class, $orderByBuilder);
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'vehicles' => 'SELECT vehicle.name FROM vehicle_delivery_method INNER JOIN vehicle ON vehicle.id = vehicle_delivery_method.vehicle_id WHERE vehicle_delivery_method.delivery_method_id = :id ORDER BY vehicle.name',
        ];
    }
}
