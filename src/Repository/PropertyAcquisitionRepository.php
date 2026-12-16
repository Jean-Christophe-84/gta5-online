<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropertyAcquisition;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<PropertyAcquisition>
 */
class PropertyAcquisitionRepository extends AbstractReferenceRepository
{
    protected const array COLUMNS = ['property_acquisition.promotion'];

    protected const string TABLE = 'property_acquisition';

    protected const bool TRANSLATION_REQUIRED = true;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, PropertyAcquisition::class, $orderByBuilder);
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'properties' => 'SELECT property.name FROM property_property_acquisition INNER JOIN property ON property.id = property_property_acquisition.property_id WHERE property_property_acquisition.property_acquisition_id = :id ORDER BY property.name',
        ];
    }
}
