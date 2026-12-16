<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HeistCayoPerico;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<HeistCayoPerico>
 */
class HeistCayoPericoRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, HeistCayoPerico::class, $orderByBuilder);
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findMainLoots(int $localeId): array
    {
        return $this->getConnection()->fetchAllAssociative(
            '
            SELECT heist_cayo_perico_main_loot.id, heist_cayo_perico_main_loot_locale.name, heist_cayo_perico_main_loot.price,
                   heist_cayo_perico_main_loot.percentage_first_heist_week AS percentageFirstWeek,
                   heist_cayo_perico_main_loot.percentage_other_heist_week AS percentageOtherWeek,
                   heist_cayo_perico_main_loot.percentage_bonus_secondary_loot AS percentageBonusSecondaryLoot
            FROM heist_cayo_perico_main_loot
            LEFT JOIN heist_cayo_perico_main_loot_locale
                ON heist_cayo_perico_main_loot_locale.heist_cayo_perico_main_loot_id = heist_cayo_perico_main_loot.id
                AND heist_cayo_perico_main_loot_locale.locale_id = :localeId
            ORDER BY heist_cayo_perico_main_loot.price DESC
        ',
            ['localeId' => $localeId]
        );
    }

    /**
     * @return array<string, mixed>|false
     *
     * @throws DoctrineDBALException
     */
    public function findSecondaryLoot(string $heistCayoPericoSecondaryLootName): array|false
    {
        return $this->getConnection()->fetchAssociative(
            '
            SELECT heist_cayo_perico_secondary_loot.id, heist_cayo_perico_secondary_loot.name, heist_cayo_perico_secondary_loot.price_minimum AS priceMinimum,
                   heist_cayo_perico_secondary_loot.price_maximum AS priceMaximum, heist_cayo_perico_secondary_loot.percentage_bag AS percentageBag
            FROM heist_cayo_perico_secondary_loot
            WHERE heist_cayo_perico_secondary_loot.name = :heistCayoPericoSecondaryLootName
        ',
            ['heistCayoPericoSecondaryLootName' => $heistCayoPericoSecondaryLootName]
        );
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findSecondaryLoots(): array
    {
        return $this->getConnection()->fetchAllAssociative(
            '
            SELECT heist_cayo_perico_secondary_loot.id, heist_cayo_perico_secondary_loot.name, heist_cayo_perico_secondary_loot.price_minimum AS priceMinimum,
                   heist_cayo_perico_secondary_loot.price_maximum AS priceMaximum, heist_cayo_perico_secondary_loot.percentage_bag AS percentageBag,
                   (heist_cayo_perico_secondary_loot.price_minimum * 100 / heist_cayo_perico_secondary_loot.percentage_bag) AS priceMinimumTotal,
                   (heist_cayo_perico_secondary_loot.price_maximum * 100 / heist_cayo_perico_secondary_loot.percentage_bag) AS priceMaximumTotal
            FROM heist_cayo_perico_secondary_loot
            ORDER BY (heist_cayo_perico_secondary_loot.price_minimum * 100 / heist_cayo_perico_secondary_loot.percentage_bag) DESC,
                     (heist_cayo_perico_secondary_loot.price_maximum * 100 / heist_cayo_perico_secondary_loot.percentage_bag) DESC
        '
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function hasMainLoot(string $value): bool
    {
        return (bool) $this->getConnection()->fetchOne('SELECT 1 FROM heist_cayo_perico_main_loot WHERE id = ?', [$value]);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function reset(int $userId): void
    {
        $this->getConnection()->executeStatement(
            '
                UPDATE heist_cayo_perico
                SET heist_cayo_perico.difficulty = NULL, heist_cayo_perico.cocaine_zone_one = 0, heist_cayo_perico.weed_zone_one = 0,
                    heist_cayo_perico.cash_zone_one = 0, heist_cayo_perico.cocaine_zone_three = 0, heist_cayo_perico.weed_zone_three = 0,
                    heist_cayo_perico.cash_zone_three = 0, heist_cayo_perico.cocaine_zone_six = 0, heist_cayo_perico.weed_zone_six = 0,
                    heist_cayo_perico.cash_zone_six = 0, heist_cayo_perico.main_loot_id = NULL, heist_cayo_perico.gold_main_basement = 0,
                    heist_cayo_perico.cocaine_main_basement = 0, heist_cayo_perico.weed_main_basement = 0, heist_cayo_perico.artwork_main_basement = 0,
                    heist_cayo_perico.cash_main_basement = 0, heist_cayo_perico.artwork_main_desktop = 0, heist_cayo_perico.gold_main_west = 0,
                    heist_cayo_perico.cocaine_main_west = 0, heist_cayo_perico.weed_main_west = 0, heist_cayo_perico.artwork_main_west = 0,
                    heist_cayo_perico.cash_main_west = 0, heist_cayo_perico.gold_main_north = 0, heist_cayo_perico.cocaine_main_north = 0,
                    heist_cayo_perico.weed_main_north = 0, heist_cayo_perico.artwork_main_north = 0, heist_cayo_perico.cash_main_north = 0,
                    heist_cayo_perico.gold_main_south = 0, heist_cayo_perico.cocaine_main_south = 0, heist_cayo_perico.weed_main_south = 0,
                    heist_cayo_perico.artwork_main_south = 0, heist_cayo_perico.cash_main_south = 0,
                    heist_cayo_perico.updated_at = :updatedAt, heist_cayo_perico.updated_by_id = :userId
                WHERE heist_cayo_perico.user_id = :userId
            ',
            ['updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateChoice(int $userId, string $place, ?string $value): void
    {
        $this->getConnection()->executeStatement(
            '
                UPDATE heist_cayo_perico
                SET heist_cayo_perico.'.$place.' = :value, heist_cayo_perico.updated_at = :updatedAt, heist_cayo_perico.updated_by_id = :userId
                WHERE heist_cayo_perico.user_id = :userId
            ',
            ['updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId, 'value' => $value]
        );
    }
}
