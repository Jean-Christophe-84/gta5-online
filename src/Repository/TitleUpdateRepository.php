<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TitleUpdate;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<TitleUpdate>
 */
class TitleUpdateRepository extends AbstractReferenceRepository
{
    protected const array COLUMNS = ['title_update.release_date AS releaseDate'];

    protected const string TABLE = 'title_update';

    protected const bool TRANSLATED = false;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, TitleUpdate::class, $orderByBuilder);
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'businesses' => 'SELECT COALESCE(business_locale.name, business.id) FROM business LEFT JOIN business_locale ON business_locale.business_id = business.id AND business_locale.locale_id = :localeId WHERE business.title_update_id = :id ORDER BY 1',
            'properties' => 'SELECT property.name FROM property WHERE property.title_update_id = :id ORDER BY property.name',
            'vehicles' => 'SELECT vehicle.name FROM vehicle WHERE vehicle.title_update_id = :id ORDER BY vehicle.name',
            'weapons' => 'SELECT COALESCE(weapon_locale.name, weapon.id) FROM weapon LEFT JOIN weapon_locale ON weapon_locale.weapon_id = weapon.id AND weapon_locale.locale_id = :localeId WHERE weapon.title_update_id = :id ORDER BY 1',
        ];
    }
}
