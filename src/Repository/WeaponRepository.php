<?php

namespace App\Repository;

use App\Entity\Weapon;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<Weapon>
 */
class WeaponRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, Weapon::class, $orderByBuilder);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function clearDiscountedPercentages(): void
    {
        $this->getConnection()->executeStatement('UPDATE weapon SET discounted_percentage = NULL WHERE discounted_percentage IS NOT NULL');
    }

    /**
     * @return array<string, int>
     *
     * @throws DoctrineDBALException
     */
    public function countDeletionWarnings(int $weaponId): array
    {
        return [
            'deletion_removed_from_users' => (int) $this->getConnection()->fetchOne(
                'SELECT COUNT(*) FROM weapon_user WHERE weapon_id = :id AND owned = 1', ['id' => $weaponId]
            ),
        ];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $weaponId): void
    {
        $this->deleteRows(
            [
                'DELETE FROM weapon_locale WHERE weapon_id = :id',
                'DELETE FROM weapon_customization WHERE weapon_id = :id',
                'DELETE FROM weapon_weapon WHERE weapon_two_id = :id',
                'DELETE FROM weapon_weapon_acquisition WHERE weapon_id = :id',
                'DELETE FROM weapon_weapon_class WHERE weapon_id = :id',
                'DELETE FROM weapon_user WHERE weapon_id = :id',
                'DELETE FROM weapon WHERE id = :id',
            ],
            $weaponId
        );
    }

    /**
     * @return list<array{count: int, names: list<mixed>, type: string}>
     *
     * @throws DoctrineDBALException
     */
    public function findDeletionBlockers(int $weaponId, int $localeId): array
    {
        return $this->fetchDeletionBlockers(
            [
                'child_weapons' => 'SELECT COALESCE(weapon_locale.name, weapon.id) FROM weapon_weapon INNER JOIN weapon ON weapon.id = weapon_weapon.weapon_two_id LEFT JOIN weapon_locale ON weapon_locale.weapon_id = weapon.id AND weapon_locale.locale_id = :localeId WHERE weapon_weapon.weapon_one_id = :id ORDER BY 1',
                'casino_gunmen' => 'SELECT DISTINCT heist_casino_gunman.name FROM heist_casino_gunman_weapon INNER JOIN heist_casino_gunman ON heist_casino_gunman.id = heist_casino_gunman_weapon.heist_casino_gunman_id WHERE heist_casino_gunman_weapon.weapon_id = :id ORDER BY heist_casino_gunman.name',
            ],
            $weaponId,
            $localeId
        );
    }

    /**
     * @return array<string, mixed>|false
     *
     * @throws DoctrineDBALException
     */
    public function findNameAndAverage(int $weaponId, int $localeId): array|false
    {
        return $this->getConnection()->fetchAssociative(
            '
            SELECT weapon_locale.name,
                (
                    (
                        COALESCE(weapon.damage, 0) +
                        COALESCE(weapon.fire_rate, 0) +
                        COALESCE(weapon.accuracy, 0) +
                        COALESCE(weapon.range_weapon, 0) +
                        COALESCE(weapon.clip_size, 0)
                    ) * 1.0
                ) / (
                    (IF(weapon.damage IS NOT NULL, 1, 0)) +
                    (IF(weapon.fire_rate IS NOT NULL, 1, 0)) +
                    (IF(weapon.accuracy IS NOT NULL, 1, 0)) +
                    (IF(weapon.range_weapon IS NOT NULL, 1, 0)) +
                    (IF(weapon.clip_size IS NOT NULL, 1, 0))
                ) AS average
            FROM weapon
            LEFT JOIN weapon_locale ON weapon_locale.weapon_id = weapon.id AND weapon_locale.locale_id = :localeId
            WHERE weapon_locale.weapon_id = :weaponId
        ',
            ['localeId' => $localeId, 'weaponId' => $weaponId]
        );
    }

    /**
     * @return array<string, mixed>|false
     *
     * @throws DoctrineDBALException
     */
    public function findOneTranslated(int $weaponId, int $userId, int $localeId): array|false
    {
        $query = "
            SELECT weapon.id, weapon.url, weapon.real_life_weapon AS realLifeWeapon, weapon_locale.name, weapon_manufacturer.id AS weaponManufacturerId,
                   weapon_manufacturer.name AS weaponManufacturerName, weapon.real_life_weapon AS realLifeWeapon, weapon_user.owned,
                   GROUP_CONCAT(DISTINCT weapon_one.id ORDER BY weapon_weapon.position ASC SEPARATOR '+') AS weaponOneIds,
                   GROUP_CONCAT(DISTINCT weapon_one_locale.name ORDER BY weapon_weapon.position ASC SEPARATOR '+') AS weaponOneNames,
                   GROUP_CONCAT(DISTINCT weapon_class.id ORDER BY weapon_weapon_class.position ASC SEPARATOR '+') AS weaponClassIds,
                   GROUP_CONCAT(DISTINCT weapon_class_locale.name ORDER BY weapon_weapon_class.position ASC SEPARATOR '+') AS weaponClassNames,
                   title_update.id AS titleUpdateId, weapon.price, weapon.discounted_price AS discountedPrice,
                   weapon.discounted_percentage AS discountedPercentage, weapon.damage, weapon.fire_rate AS fireRate, weapon.accuracy,
                   weapon.range_weapon AS rangeWeapon, weapon.clip_size AS clipSize,
                   GROUP_CONCAT(DISTINCT weapon_acquisition.id ORDER BY weapon_weapon_acquisition.position ASC SEPARATOR '+') AS weaponAcquisitionIds,
                   GROUP_CONCAT(DISTINCT weapon_acquisition_locale.name ORDER BY weapon_weapon_acquisition.position ASC SEPARATOR '+') AS weaponAcquisitionNames,
                   GROUP_CONCAT(DISTINCT customization.id ORDER BY weapon_customization.position ASC SEPARATOR '+') AS customizationIds,
                   GROUP_CONCAT(DISTINCT customization_locale.name ORDER BY weapon_customization.position ASC SEPARATOR '+') AS customizationNames,
                   weapon.unlock_rank AS unlockRank, weapon_locale.comment, weapon_locale.unlock_weapon AS unlockWeapon, weapon.evolution
            FROM weapon
            LEFT JOIN weapon_locale ON weapon_locale.weapon_id = weapon.id AND weapon_locale.locale_id = :localeId
            LEFT JOIN weapon_user On weapon.id = weapon_user.weapon_id AND weapon_user.user_id = :userId
            LEFT JOIN weapon_weapon ON weapon_weapon.weapon_two_id = weapon.id
            LEFT JOIN weapon weapon_one ON weapon_one.id = weapon_weapon.weapon_one_id
            LEFT JOIN weapon_locale weapon_one_locale ON weapon_one_locale.weapon_id = weapon_one.id AND weapon_one_locale.locale_id = :localeId
            LEFT JOIN weapon_manufacturer ON weapon_manufacturer.id = weapon.weapon_manufacturer_id
            LEFT JOIN weapon_weapon_class ON weapon_weapon_class.weapon_id = weapon.id
            LEFT JOIN weapon_class ON weapon_class.id = weapon_weapon_class.weapon_class_id
            LEFT JOIN weapon_class_locale ON weapon_class_locale.weapon_class_id = weapon_class.id AND weapon_class_locale.locale_id = :localeId
            LEFT JOIN title_update ON title_update.id = weapon.title_update_id
            LEFT JOIN weapon_weapon_acquisition ON weapon_weapon_acquisition.weapon_id = weapon.id
            LEFT JOIN weapon_acquisition ON weapon_acquisition.id = weapon_weapon_acquisition.weapon_acquisition_id
            LEFT JOIN weapon_acquisition_locale
                ON weapon_acquisition_locale.weapon_acquisition_id = weapon_acquisition.id AND weapon_acquisition_locale.locale_id = :localeId
            LEFT JOIN weapon_customization ON weapon_customization.weapon_id = weapon.id
            LEFT JOIN customization ON customization.id = weapon_customization.customization_id
            LEFT JOIN customization_locale
                ON customization_locale.customization_id = customization.id AND customization_locale.locale_id = :localeId
            WHERE weapon.id = :weaponId
            GROUP BY weapon.id
        ";

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('userId', $userId);
        $statement->bindValue('localeId', $localeId);
        $statement->bindValue('weaponId', $weaponId);

        return $statement->executeQuery()->fetchAssociative();
    }

    /**
     * @throws DoctrineDBALException
     */
    public function findPath(int $weaponId): ?string
    {
        return $this->getConnection()->fetchOne('SELECT path FROM weapon WHERE id = :id', ['id' => $weaponId]) ?: null;
    }

    /**
     * @return list<mixed>
     *
     * @throws DoctrineDBALException
     */
    public function findUrls(): array
    {
        $query = 'SELECT weapon.url FROM weapon WHERE weapon.url IS NOT NULL';

        $statement = $this->getConnection()->prepare($query);

        return $statement->executeQuery()->fetchFirstColumn();
    }

    /**
     * @throws DoctrineDBALException
     */
    public function insertMissingUserRows(int $userId): void
    {
        $this->getConnection()->executeStatement(
            '
                INSERT INTO weapon_user (user_id, weapon_id, created_at, created_by_id, updated_at, updated_by_id)
                SELECT :userId, weapon.id, :createdAt, :userId, :createdAt, :userId FROM weapon
                WHERE NOT EXISTS (SELECT 1 FROM weapon_user WHERE user_id = :userId AND weapon_id = weapon.id)
            ',
            ['createdAt' => date('Y-m-d H:i:s'), 'userId' => $userId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function releaseLinkedEvolutions(int $weaponId, int $userId): void
    {
        $query = '
            UPDATE weapon_user
            SET weapon_user.owned = 0, weapon_user.updated_at = :updatedAt, weapon_user.updated_by_id = :userId
            WHERE weapon_user.user_id = :userId
            AND weapon_user.weapon_id IN (
                SELECT weapon_weapon.weapon_one_id
                FROM weapon_weapon
                INNER JOIN weapon evolution ON evolution.id = weapon_weapon.weapon_two_id AND evolution.evolution = 1
                WHERE weapon_weapon.weapon_two_id = :weaponId
                UNION
                SELECT weapon_weapon.weapon_two_id
                FROM weapon_weapon
                INNER JOIN weapon evolution ON evolution.id = weapon_weapon.weapon_two_id AND evolution.evolution = 1
                WHERE weapon_weapon.weapon_one_id = :weaponId
            )
        ';

        $this->getConnection()->executeStatement(
            $query, ['updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId, 'weaponId' => $weaponId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateOwnership(int $weaponId, int $userId, bool $owned): void
    {
        $this->getConnection()->executeStatement(
            '
                UPDATE weapon
                LEFT JOIN weapon_user ON weapon.id = weapon_user.weapon_id AND weapon_user.user_id = :userId
                SET weapon_user.owned = :owned, weapon_user.updated_at = :updatedAt, weapon_user.updated_by_id = :userId
                WHERE weapon.id = :weaponId
            ',
            ['owned' => (int) $owned, 'updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId, 'weaponId' => $weaponId]
        );
    }
}
