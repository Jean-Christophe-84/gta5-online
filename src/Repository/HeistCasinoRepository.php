<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HeistCasino;
use App\Enum\HeistCasinoApproach;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<HeistCasino>
 */
class HeistCasinoRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, HeistCasino::class, $orderByBuilder);
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findDrivers(): array
    {
        return $this->getConnection()->fetchAllAssociative(
            "
            SELECT heist_casino_driver.id, heist_casino_driver.name, heist_casino_driver.percent,
                   GROUP_CONCAT(DISTINCT heist_casino_driver_vehicle.vehicle_id ORDER BY heist_casino_driver_vehicle.position SEPARATOR '+') AS heistCasinoDriverVehicles
            FROM heist_casino_driver
            LEFT JOIN heist_casino_driver_vehicle ON heist_casino_driver_vehicle.heist_casino_driver_id = heist_casino_driver.id
            GROUP BY heist_casino_driver.id
            ORDER BY heist_casino_driver.percent DESC
        "
        );
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findGunmen(): array
    {
        return $this->getConnection()->fetchAllAssociative(
            "
            SELECT heist_casino_gunman.id, heist_casino_gunman.name, heist_casino_gunman.percent,
                   GROUP_CONCAT(DISTINCT CONCAT(heist_casino_gunman_weapon.weapon_id, ':', heist_casino_gunman_weapon.approach)
                   ORDER BY CASE heist_casino_gunman_weapon.approach WHEN :approachCunning THEN 1 WHEN :approachStealthy THEN 2 WHEN :approachBrutal THEN 3 ELSE 99 END,
                            heist_casino_gunman_weapon.position SEPARATOR '+') AS heistCasinoGunmanWeapons
            FROM heist_casino_gunman
            LEFT JOIN heist_casino_gunman_weapon ON heist_casino_gunman_weapon.heist_casino_gunman_id = heist_casino_gunman.id
            GROUP BY heist_casino_gunman.id
            ORDER BY heist_casino_gunman.percent DESC
        ",
            ['approachBrutal' => HeistCasinoApproach::BRUTAL->value, 'approachCunning' => HeistCasinoApproach::CUNNING->value, 'approachStealthy' => HeistCasinoApproach::STEALTHY->value]
        );
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findHackers(): array
    {
        return $this->getConnection()->fetchAllAssociative(
            '
            SELECT heist_casino_hacker.id, heist_casino_hacker.name, heist_casino_hacker.percent, heist_casino_hacker.time_if_not_detected AS timeIfNotDetected,
                   heist_casino_hacker.time_if_detected AS timeIfDetected
            FROM heist_casino_hacker
            GROUP BY heist_casino_hacker.id
            ORDER BY heist_casino_hacker.percent DESC
        '
        );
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
            SELECT heist_casino_main_loot.id, heist_casino_main_loot_locale.name, heist_casino_main_loot.price
            FROM heist_casino_main_loot
            LEFT JOIN heist_casino_main_loot_locale
                ON heist_casino_main_loot_locale.heist_casino_main_loot_id = heist_casino_main_loot.id
                AND heist_casino_main_loot_locale.locale_id = :localeId
            ORDER BY heist_casino_main_loot.price DESC
        ',
            ['localeId' => $localeId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function hasCrewOrLoot(string $place, string $value): bool
    {
        return (bool) $this->getConnection()->fetchOne('SELECT 1 FROM heist_casino_'.substr($place, 0, -3).' WHERE id = ?', [$value]);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function reset(int $userId): void
    {
        $this->getConnection()->executeStatement(
            '
                UPDATE heist_casino
                SET heist_casino.first_time_in_week = NULL, heist_casino.main_loot_id = NULL, heist_casino.difficulty = NULL, heist_casino.approach = NULL,
                    heist_casino.hacker_id = NULL, heist_casino.driver_id = NULL, heist_casino.gunman_id = NULL, heist_casino.updated_at = :updatedAt,
                    heist_casino.updated_by_id = :userId
                WHERE heist_casino.user_id = :userId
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
                UPDATE heist_casino
                SET heist_casino.'.$place.' = :value, heist_casino.updated_at = :updatedAt, heist_casino.updated_by_id = :userId
                WHERE heist_casino.user_id = :userId
            ',
            ['updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId, 'value' => $value]
        );
    }
}
