<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HeistKortzCenter;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<HeistKortzCenter>
 */
class HeistKortzCenterRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, HeistKortzCenter::class, $orderByBuilder);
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
            SELECT heist_kortz_center_main_loot.id, heist_kortz_center_main_loot_locale.name, heist_kortz_center_main_loot.price
            FROM heist_kortz_center_main_loot
            LEFT JOIN heist_kortz_center_main_loot_locale
                ON heist_kortz_center_main_loot_locale.heist_kortz_center_main_loot_id = heist_kortz_center_main_loot.id
                AND heist_kortz_center_main_loot_locale.locale_id = :localeId
            ORDER BY heist_kortz_center_main_loot_locale.name
        ',
            ['localeId' => $localeId]
        );
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findSecondaryLoots(int $userId, int $localeId, ?bool $active = null, bool $solo = false): array
    {
        $query = "
            SELECT heist_kortz_center_secondary_loot.id,
                   MAX(IF(heist_kortz_center_heist_kortz_center_secondary_loot.user_id IS NOT NULL, heist_kortz_center_secondary_loot_name_locale.name, NULL)) AS name,
                   MAX(heist_kortz_center_heist_kortz_center_secondary_loot.price) AS price, heist_kortz_center_secondary_loot.percentage_bag AS percentageBag,
                   heist_kortz_center_secondary_loot.type, MAX(heist_kortz_center_heist_kortz_center_secondary_loot.active) AS active,
                   MAX(heist_kortz_center_heist_kortz_center_secondary_loot.buyer_request) AS buyerRequest,
                   GROUP_CONCAT(DISTINCT heist_kortz_center_secondary_loot_name.id ORDER BY heist_kortz_center_secondary_loot_name_locale.name ASC SEPARATOR '+') AS heistKortzCenterSecondaryLootNameIds,
                   GROUP_CONCAT(DISTINCT heist_kortz_center_secondary_loot_name_locale.name ORDER BY heist_kortz_center_secondary_loot_name_locale.name ASC SEPARATOR '+') AS heistKortzCenterSecondaryLootNameNames
            FROM heist_kortz_center_secondary_loot
            LEFT JOIN heist_kortz_center_secondary_loot_name
                ON heist_kortz_center_secondary_loot_name.heist_kortz_center_secondary_loot_id = heist_kortz_center_secondary_loot.id
            LEFT JOIN heist_kortz_center_secondary_loot_name_locale
                ON heist_kortz_center_secondary_loot_name_locale.heist_kortz_center_secondary_loot_name_id = heist_kortz_center_secondary_loot_name.id
                AND heist_kortz_center_secondary_loot_name_locale.locale_id = :localeId
            LEFT JOIN heist_kortz_center_heist_kortz_center_secondary_loot
                ON heist_kortz_center_heist_kortz_center_secondary_loot.heist_kortz_center_secondary_loot_name_id = heist_kortz_center_secondary_loot_name.id
                AND heist_kortz_center_heist_kortz_center_secondary_loot.user_id = :userId
        ";

        if ($solo) {
            $query .= ' WHERE heist_kortz_center_secondary_loot.id NOT BETWEEN 7 AND 13';
        }

        $query .= ' GROUP BY heist_kortz_center_secondary_loot.id';

        if (null !== $active) {
            $query .= ' HAVING active = :active';
        }

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('localeId', $localeId);
        $statement->bindValue('userId', $userId);

        if (null !== $active) {
            $statement->bindValue('active', $active);
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @throws DoctrineDBALException
     */
    public function hasMainLoot(string $value): bool
    {
        return (bool) $this->getConnection()->fetchOne('SELECT 1 FROM heist_kortz_center_main_loot WHERE id = ?', [$value]);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function hasSecondaryLootName(string $value, int $secondaryLootId): bool
    {
        return (bool) $this->getConnection()->fetchOne(
            'SELECT 1 FROM heist_kortz_center_secondary_loot_name WHERE id = ? AND heist_kortz_center_secondary_loot_id = ?', [$value, $secondaryLootId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function reset(int $userId): void
    {
        $this->getConnection()->executeStatement(
            '
                UPDATE heist_kortz_center
                SET heist_kortz_center.first_time_in_week = NULL, heist_kortz_center.difficulty = NULL, heist_kortz_center.material = NULL,
                    heist_kortz_center.weapon = NULL, heist_kortz_center.vehicle = NULL, heist_kortz_center.main_loot_id = NULL,
                    heist_kortz_center.updated_at = :updatedAt, heist_kortz_center.updated_by_id = :userId
                WHERE heist_kortz_center.user_id = :userId
            ',
            ['updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId]
        );

        $this->getConnection()->executeStatement(
            "
                UPDATE heist_kortz_center_heist_kortz_center_secondary_loot
                SET heist_kortz_center_heist_kortz_center_secondary_loot.active = '0', heist_kortz_center_heist_kortz_center_secondary_loot.buyer_request = '0',
                    heist_kortz_center_heist_kortz_center_secondary_loot.updated_at = :updatedAt, heist_kortz_center_heist_kortz_center_secondary_loot.updated_by_id = :userId
                WHERE heist_kortz_center_heist_kortz_center_secondary_loot.user_id = :userId
            ",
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
                UPDATE heist_kortz_center
                SET heist_kortz_center.'.$place.' = :value, heist_kortz_center.updated_at = :updatedAt, heist_kortz_center.updated_by_id = :userId
                WHERE heist_kortz_center.user_id = :userId
            ',
            ['updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId, 'value' => $value]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateSecondaryLoot(int $userId, int $secondaryLootId, string $type, ?string $value): void
    {
        $this->getConnection()->executeStatement(
            '
                UPDATE heist_kortz_center_heist_kortz_center_secondary_loot
                INNER JOIN heist_kortz_center_secondary_loot_name
                    ON heist_kortz_center_heist_kortz_center_secondary_loot.heist_kortz_center_secondary_loot_name_id = heist_kortz_center_secondary_loot_name.id
                SET heist_kortz_center_heist_kortz_center_secondary_loot.'.$type.' = :value, heist_kortz_center_heist_kortz_center_secondary_loot.updated_at = :updatedAt,
                    heist_kortz_center_heist_kortz_center_secondary_loot.updated_by_id = :userId
                WHERE heist_kortz_center_secondary_loot_name.heist_kortz_center_secondary_loot_id = :id
                AND heist_kortz_center_heist_kortz_center_secondary_loot.user_id = :userId
            ',
            ['id' => $secondaryLootId, 'updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId, 'value' => $value]
        );
    }
}
