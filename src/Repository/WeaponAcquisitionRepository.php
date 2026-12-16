<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WeaponAcquisition;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<WeaponAcquisition>
 */
class WeaponAcquisitionRepository extends AbstractReferenceRepository
{
    protected const array COLUMNS = ['weapon_acquisition.promotion'];

    protected const string TABLE = 'weapon_acquisition';

    protected const bool TRANSLATION_REQUIRED = true;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, WeaponAcquisition::class, $orderByBuilder);
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'weapons' => 'SELECT COALESCE(weapon_locale.name, weapon.id) FROM weapon_weapon_acquisition INNER JOIN weapon ON weapon.id = weapon_weapon_acquisition.weapon_id LEFT JOIN weapon_locale ON weapon_locale.weapon_id = weapon.id AND weapon_locale.locale_id = :localeId WHERE weapon_weapon_acquisition.weapon_acquisition_id = :id ORDER BY 1',
        ];
    }
}
