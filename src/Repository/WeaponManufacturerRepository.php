<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WeaponManufacturer;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<WeaponManufacturer>
 */
class WeaponManufacturerRepository extends AbstractReferenceRepository
{
    protected const string TABLE = 'weapon_manufacturer';

    protected const bool TRANSLATED = false;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, WeaponManufacturer::class, $orderByBuilder);
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'weapons' => 'SELECT COALESCE(weapon_locale.name, weapon.id) FROM weapon LEFT JOIN weapon_locale ON weapon_locale.weapon_id = weapon.id AND weapon_locale.locale_id = :localeId WHERE weapon.weapon_manufacturer_id = :id ORDER BY 1',
        ];
    }
}
