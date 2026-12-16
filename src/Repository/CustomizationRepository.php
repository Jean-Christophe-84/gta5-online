<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Customization;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<Customization>
 */
class CustomizationRepository extends AbstractReferenceRepository
{
    protected const string TABLE = 'customization';

    protected const bool TRANSLATION_REQUIRED = true;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, Customization::class, $orderByBuilder);
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'weapons' => 'SELECT COALESCE(weapon_locale.name, weapon.id) FROM weapon_customization INNER JOIN weapon ON weapon.id = weapon_customization.weapon_id LEFT JOIN weapon_locale ON weapon_locale.weapon_id = weapon.id AND weapon_locale.locale_id = :localeId WHERE weapon_customization.customization_id = :id ORDER BY 1',
        ];
    }
}
