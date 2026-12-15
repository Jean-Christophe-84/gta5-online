<?php

namespace App\Repository;

use App\Entity\Weapon;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\DBAL\Statement;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<Weapon>
 */
class WeaponListRepository extends AbstractRepository
{
    private const string FROM = '
        FROM weapon
        LEFT JOIN weapon_user ON weapon.id = weapon_user.weapon_id AND weapon_user.user_id = :userId
        LEFT JOIN weapon_manufacturer ON weapon_manufacturer.id = weapon.weapon_manufacturer_id
        LEFT JOIN title_update ON title_update.id = weapon.title_update_id
        LEFT JOIN weapon_weapon_class ON weapon_weapon_class.weapon_id = weapon.id
        LEFT JOIN weapon_class ON weapon_class.id = weapon_weapon_class.weapon_class_id
        LEFT JOIN weapon_class_locale
            ON weapon_class_locale.weapon_class_id = weapon_class.id AND weapon_class_locale.locale_id = :localeId
        LEFT JOIN weapon_weapon_acquisition ON weapon_weapon_acquisition.weapon_id = weapon.id
        LEFT JOIN weapon_acquisition ON weapon_acquisition.id = weapon_weapon_acquisition.weapon_acquisition_id
        LEFT JOIN weapon_acquisition_locale
            ON weapon_acquisition_locale.weapon_acquisition_id = weapon_acquisition.id AND weapon_acquisition_locale.locale_id = :localeId
        LEFT JOIN weapon_customization ON weapon_customization.weapon_id = weapon.id
        LEFT JOIN customization ON customization.id = weapon_customization.customization_id
        LEFT JOIN customization_locale
            ON customization_locale.customization_id = customization.id AND customization_locale.locale_id = :localeId
    ';

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, Weapon::class, $orderByBuilder);
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function countList(array $filter, int $userId, int $localeId): int
    {
        return (int)$this->fetchList($filter, $userId, $localeId, 0, 'id', '');
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function findFilterEvolutions(array $filter, int $evolution, int $userId, int $localeId): int
    {
        $query = "
            SELECT COUNT(DISTINCT weapon.id) AS numberWeapons
            " . self::FROM . "
        ";

        switch ($evolution) {
            case Weapon::FILTER_EVOLUTION_YES:
                $query .= " WHERE weapon.evolution = 1";
                break;
            case Weapon::FILTER_EVOLUTION_YES_WITH_OTHERS:
                $query .= " WHERE weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon LEFT JOIN weapon v ON weapon_weapon.weapon_two_id = v.id WHERE v.evolution = 1)";
                break;
            case Weapon::FILTER_EVOLUTION_NO_WITH_OTHERS:
                $query .= " WHERE weapon.evolution = 0";
                break;
            case Weapon::FILTER_EVOLUTION_NO:
                $query .= " WHERE weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon LEFT JOIN weapon v ON weapon_weapon.weapon_two_id = v.id WHERE v.evolution = 1)";
                break;
        }

        $query .= $this->getQuery($filter, 'Evolution');

        $statement = $this->getConnection()->prepare($query);

        $this->addValues($statement, $filter, 'Evolution', $userId, $localeId);

        return $statement->executeQuery()->fetchOne();
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function findFilterNotWeaponAcquisitionIds(array $filter, int $userId, int $localeId): array|int
    {
        $query = "
            SELECT weapon_acquisition_locale.name, weapon_acquisition.id, COUNT(DISTINCT weapon.id) AS numberWeapons
            " . self::FROM . "
            WHERE weapon_acquisition.id IS NOT NULL
        ";

        $query .= $this->getQuery($filter, 'NotWeaponAcquisitionId') . " GROUP BY weapon_acquisition.id ORDER BY weapon_acquisition_locale.name";

        $statement = $this->getConnection()->prepare($query);

        $this->addValues($statement, $filter, 'NotWeaponAcquisitionId', $userId, $localeId);

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function findFilterNotWeaponClassIds(array $filter, int $userId, int $localeId): array|int
    {
        $query = "
            SELECT weapon_class_locale.name, weapon_class.id, COUNT(DISTINCT weapon.id) AS numberWeapons
            " . self::FROM . "
            WHERE weapon_class.id IS NOT NULL
        ";

        $query .= $this->getQuery($filter, 'NotWeaponClassId') . " GROUP BY weapon_class.id ORDER BY weapon_class.position";

        $statement = $this->getConnection()->prepare($query);

        $this->addValues($statement, $filter, 'NotWeaponClassId', $userId, $localeId);

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function findFilterOwneds(array $filter, int $userId, int $localeId): array
    {
        $query = "
            SELECT weapon_user.owned, COUNT(DISTINCT weapon.id) AS numberWeapons
            " . self::FROM . "
        ";

        $query .= $this->getQuery($filter, 'Owned', true) . " GROUP BY weapon_user.owned ORDER BY weapon_user.owned";

        $statement = $this->getConnection()->prepare($query);

        $this->addValues($statement, $filter, 'Owned', $userId, $localeId);

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function findFilterTitleUpdateIds(array $filter, int $userId, int $localeId): array|int
    {
        $query = "
            SELECT title_update.name, title_update.id, COUNT(DISTINCT weapon.id) AS numberWeapons
            " . self::FROM . "
            WHERE title_update.id IS NOT NULL
        ";

        $query .= $this->getQuery($filter, 'TitleUpdateId') . " GROUP BY title_update.id ORDER BY title_update.name";

        $statement = $this->getConnection()->prepare($query);

        $this->addValues($statement, $filter, 'TitleUpdateId', $userId, $localeId);

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function findFilterWeaponAcquisitionIds(array $filter, int $userId, int $localeId): array|int
    {
        $query = "
            SELECT weapon_acquisition_locale.name, weapon_acquisition.id, COUNT(DISTINCT weapon.id) AS numberWeapons
            " . self::FROM . "
            WHERE weapon_acquisition.id IS NOT NULL
        ";

        $query .= $this->getQuery($filter, 'AcquisitionId') . " GROUP BY weapon_acquisition.id ORDER BY weapon_acquisition_locale.name";

        $statement = $this->getConnection()->prepare($query);

        $this->addValues($statement, $filter, 'AcquisitionId', $userId, $localeId);

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function findFilterWeaponClassIds(array $filter, int $userId, int $localeId): array|int
    {
        $query = "
            SELECT weapon_class_locale.name, weapon_class.id, COUNT(DISTINCT weapon.id) AS numberWeapons
            " . self::FROM . "
            WHERE weapon_class.id IS NOT NULL
        ";

        $query .= $this->getQuery($filter, 'WeaponClassId') . " GROUP BY weapon_class.id ORDER BY weapon_class.position";

        $statement = $this->getConnection()->prepare($query);

        $this->addValues($statement, $filter, 'WeaponClassId', $userId, $localeId);

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|int
     * @throws DoctrineDBALException
     */
    public function findFilterWeaponManufacturerIds(array $filter, int $userId, int $localeId): array|int
    {
        $query = "
            SELECT weapon_manufacturer.name, weapon_manufacturer.id, COUNT(DISTINCT weapon.id) AS numberWeapons
            " . self::FROM . "
            WHERE weapon_manufacturer.id IS NOT NULL
        ";

        $query .= $this->getQuery($filter, 'WeaponManufacturerId') . " GROUP BY weapon_manufacturer.id ORDER BY weapon_manufacturer.name";

        $statement = $this->getConnection()->prepare($query);

        $this->addValues($statement, $filter, 'WeaponManufacturerId', $userId, $localeId);

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function findFilterWeaponTwos(array $filter, int $weaponTwo, int $userId, int $localeId): int
    {
        $query = "
            SELECT COUNT(DISTINCT weapon.id) AS numberWeapons
            " . self::FROM . "
        ";

        switch ($weaponTwo) {
            case Weapon::FILTER_WEAPON_TWO_YES:
                $query .= " WHERE weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)";
                break;
            case Weapon::FILTER_WEAPON_TWO_YES_WITH_OTHERS:
                $query .= " WHERE (weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon) OR weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon))";
                break;
            case Weapon::FILTER_WEAPON_TWO_NO_WITH_OTHERS:
                $query .= " WHERE weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)";
                break;
            case Weapon::FILTER_WEAPON_TWO_NO:
                $query .= " WHERE weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon) AND weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)";
                break;
        }

        $query .= $this->getQuery($filter, 'WeaponTwo');

        $statement = $this->getConnection()->prepare($query);

        $this->addValues($statement, $filter, 'WeaponTwo', $userId, $localeId);

        return $statement->executeQuery()->fetchOne();
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function findList(array $filter, int $userId, int $localeId, int $perPage): array
    {
        return $this->fetchList($filter, $userId, $localeId, $perPage, '', '');
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>|false
     * @throws DoctrineDBALException
     */
    public function findSummary(array $filter, int $userId, int $localeId): array|false
    {
        return $this->fetchList($filter, $userId, $localeId, 0, '', 'summary');
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    private function addValues(Statement $statement, array $filter, string $type, int $userId, int $localeId): void
    {
        $statement->bindValue('userId', $userId);
        $statement->bindValue('localeId', $localeId);

        if ($type !== 'WeaponManufacturerId' && $filter['weaponManufacturerId'] !== 0) {
            $statement->bindValue('weaponManufacturerId', $filter['weaponManufacturerId']);
        }

        if ($type !== 'TitleUpdateId' && $filter['titleUpdateId'] !== 0) {
            $statement->bindValue('titleUpdateId', $filter['titleUpdateId']);
        }

        if ($type !== 'Owned' && $filter['owned'] !== null) {
            $statement->bindValue('owned', $filter['owned']);
        }

        if ($type !== 'WeaponClassId' && !empty($filter['weaponClassIds'])) {
            foreach ($filter['weaponClassIds'] as $key => $weaponClassId) {
                $statement->bindValue('weaponClassId_' . $key, $weaponClassId);
            }
        }

        if ($type !== 'WeaponAcquisitionId' && !empty($filter['weaponAcquisitionIds'])) {
            foreach ($filter['weaponAcquisitionIds'] as $key => $weaponAcquisitionId) {
                $statement->bindValue('weaponAcquisitionId_' . $key, $weaponAcquisitionId);
            }
        }

        if ($type !== 'NotWeaponClassId' && !empty($filter['notWeaponClassIds'])) {
            foreach ($filter['notWeaponClassIds'] as $key => $notWeaponClassId) {
                $statement->bindValue('notWeaponClassId_' . $key, $notWeaponClassId);
            }
        }

        if ($type !== 'NotWeaponAcquisitionId' && !empty($filter['notWeaponAcquisitionIds'])) {
            foreach ($filter['notWeaponAcquisitionIds'] as $key => $notWeaponAcquisitionId) {
                $statement->bindValue('notWeaponAcquisitionId_' . $key, $notWeaponAcquisitionId);
            }
        }
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|array<string, mixed>|float
     * @throws DoctrineDBALException
     */
    private function fetchList(array $filter, int $userId, int $localeId, int $perPage, string $count, string $sum): array|float
    {
        $values    = $filter['search'] ? explode(' ', $filter['search']) : [];
        $hasValues = false;

        if ($count !== '') {
            if ($count === 'owned') {
                $query = "SELECT COUNT(DISTINCT weapon_user." . $count . ") AS count";
            } else {
                $query = "SELECT COUNT(DISTINCT weapon." . $count . ") AS count";
            }
        } elseif ($sum === 'summary') {
            $query = "
                SELECT COUNT(g.groupId) AS total, COALESCE(SUM(g.groupOwned), 0) AS owned, COALESCE(SUM(g.ownedPrice), 0) AS ownedPrice,
                       COALESCE(SUM(g.groupOwned = 0), 0) AS toBuy, COALESCE(SUM(IF(g.groupOwned = 0, g.price, 0)), 0) AS toBuyPrice,
                       COALESCE(SUM(g.discounted), 0) AS discounted, COALESCE(SUM(IF(g.groupOwned = 0, g.discounted, 0)), 0) AS discountedNotOwned,
                       COALESCE(SUM(IF(g.groupOwned = 0, g.discounted, 0)), 0) AS toBuyDiscounted,
                       COALESCE(SUM(IF(g.groupOwned = 0, g.discountedPrice, 0)), 0) AS discountedPrice,
                       COALESCE(SUM(IF(g.groupOwned = 0, g.discountedBasePrice, 0)), 0) AS discountedBasePrice,
                       COALESCE(SUM(g.evolutionPrice IS NOT NULL), 0) AS evolutions, COALESCE(SUM(g.evolutionOwned), 0) AS evolutionsOwned,
                       COALESCE(SUM(IF(g.evolutionOwned = 0, g.evolutionPrice, 0)), 0) AS evolutionsToBuyPrice,
                       COALESCE(
                           SUM(
                               IF(
                                   g.evolutionPrice IS NOT NULL,
                                   IF(g.evolutionOwned = 1, 0, g.evolutionPrice + IF(g.baseOwned = 1, 0, COALESCE(g.basePrice, 0))),
                                   IF(g.groupOwned = 1, 0, g.price)
                               )
                           ),
                           0
                       ) AS allEvolvedPrice
                FROM (
                    SELECT s.groupId,
                           EXISTS (
                               SELECT 1
                               FROM weapon_user group_user
                               LEFT JOIN weapon group_weapon ON group_weapon.id = group_user.weapon_id
                               LEFT JOIN weapon_weapon group_weapon_weapon ON group_weapon_weapon.weapon_two_id = group_user.weapon_id
                               WHERE group_user.user_id = :userId AND group_user.owned = 1
                               AND (group_user.weapon_id = s.groupId OR (group_weapon.evolution = 1 AND group_weapon_weapon.weapon_one_id = s.groupId))
                           ) AS groupOwned,
                           EXISTS (
                               SELECT 1 FROM weapon_user base_user
                               WHERE base_user.user_id = :userId AND base_user.owned = 1 AND base_user.weapon_id = s.groupId
                           ) AS baseOwned,
                           (
                               SELECT base.price * (100 - COALESCE(base.discounted_percentage, 0)) / 100 FROM weapon base WHERE base.id = s.groupId
                           ) AS basePrice,
                           EXISTS (
                               SELECT 1
                               FROM weapon_weapon evolution_weapon_weapon
                               INNER JOIN weapon evolution ON evolution.id = evolution_weapon_weapon.weapon_two_id AND evolution.evolution = 1
                               INNER JOIN weapon_user evolution_user
                                   ON evolution_user.weapon_id = evolution.id AND evolution_user.user_id = :userId AND evolution_user.owned = 1
                               WHERE evolution_weapon_weapon.weapon_one_id = s.groupId
                           ) AS evolutionOwned,
                           (
                               SELECT MIN(evolution.price * (100 - COALESCE(evolution.discounted_percentage, 0)) / 100)
                               FROM weapon_weapon evolution_weapon_weapon
                               INNER JOIN weapon evolution ON evolution.id = evolution_weapon_weapon.weapon_two_id AND evolution.evolution = 1
                               WHERE evolution_weapon_weapon.weapon_one_id = s.groupId
                           ) AS evolutionPrice,
                           SUM(IF(s.owned = 1, s.price, 0)) AS ownedPrice,
                           MIN(s.price * (100 - COALESCE(s.discounted_percentage, 0)) / 100) AS price,
                           SUM(s.discounted_percentage IS NOT NULL) AS discounted,
                           SUM(IF(s.discounted_percentage IS NOT NULL, s.price * (100 - s.discounted_percentage) / 100, 0)) AS discountedPrice,
                           SUM(IF(s.discounted_percentage IS NOT NULL, s.price, 0)) AS discountedBasePrice
                    FROM (
                        SELECT DISTINCT weapon.id, weapon_user.owned, weapon.price, weapon.discounted_percentage,
                                        COALESCE(
                                            (
                                                SELECT weapon_weapon_group.weapon_one_id
                                                FROM weapon_weapon weapon_weapon_group
                                                WHERE weapon_weapon_group.weapon_two_id = weapon.id AND weapon.evolution = 1
                                                ORDER BY weapon_weapon_group.position
                                                LIMIT 1
                                            ),
                                            weapon.id
                                        ) AS groupId
            ";
        } elseif ($sum !== '') {
            $query = "SELECT SUM(s." . $sum . ") AS sum FROM ( SELECT DISTINCT weapon.id, weapon_user.owned, weapon.price";
        } else {
            $query = "
                SELECT weapon.id, CONCAT('uploads/weapon/', weapon.path) AS webPath, weapon.url, weapon.real_life_weapon AS realLifeWeapon, weapon_locale.name,
                GROUP_CONCAT(DISTINCT NULLIF(CONCAT_WS(' ', weapon_one_manufacturer.name, weapon_one_locale.name), '') ORDER BY weapon_weapon.position ASC SEPARATOR '+') AS weaponOneNames,
                weapon.evolution, weapon_manufacturer.name AS weaponManufacturerName, title_update.name AS titleUpdateName, weapon_user.owned,
                GROUP_CONCAT(DISTINCT weapon_class_locale.name ORDER BY weapon_weapon_class.position ASC SEPARATOR '+') AS weaponClassNames,
                weapon.price, weapon.discounted_price AS discountedPrice, weapon.discounted_percentage AS discountedPercentage,
                weapon.unlock_rank AS unlockRank, weapon_locale.comment, weapon_locale.unlock_weapon AS unlockWeapon, weapon.damage,
                weapon.fire_rate AS fireRate, weapon.accuracy, weapon.range_weapon AS rangeWeapon, weapon.clip_size AS clipSize,
                GROUP_CONCAT(DISTINCT weapon_acquisition_locale.name ORDER BY weapon_weapon_acquisition.position ASC SEPARATOR '+') AS weaponAcquisitionNames,
                GROUP_CONCAT(DISTINCT customization_locale.name ORDER BY weapon_customization.position ASC SEPARATOR '+') AS customizationNames
            ";
        }

        $query .= "
            FROM weapon
            LEFT JOIN weapon_locale ON weapon_locale.weapon_id = weapon.id AND weapon_locale.locale_id = :localeId
            LEFT JOIN weapon_user ON weapon.id = weapon_user.weapon_id AND weapon_user.user_id = :userId
            LEFT JOIN weapon_weapon ON weapon_weapon.weapon_two_id = weapon.id
            LEFT JOIN weapon weapon_one ON weapon_one.id = weapon_weapon.weapon_one_id
            LEFT JOIN weapon_locale weapon_one_locale ON weapon_one_locale.weapon_id = weapon_one.id AND weapon_one_locale.locale_id = :localeId
            LEFT JOIN weapon_manufacturer ON weapon_manufacturer.id = weapon.weapon_manufacturer_id
            LEFT JOIN weapon_manufacturer weapon_one_manufacturer ON weapon_one_manufacturer.id = weapon_one.weapon_manufacturer_id
            LEFT JOIN title_update ON title_update.id = weapon.title_update_id
            LEFT JOIN weapon_weapon_class ON weapon_weapon_class.weapon_id = weapon.id
            LEFT JOIN weapon_class ON weapon_class.id = weapon_weapon_class.weapon_class_id
            LEFT JOIN weapon_class_locale ON weapon_class_locale.weapon_class_id = weapon_class.id AND weapon_class_locale.locale_id = :localeId
            LEFT JOIN weapon_weapon_acquisition ON weapon_weapon_acquisition.weapon_id = weapon.id
            LEFT JOIN weapon_acquisition ON weapon_acquisition.id = weapon_weapon_acquisition.weapon_acquisition_id
            LEFT JOIN weapon_acquisition_locale
            ON weapon_acquisition_locale.weapon_acquisition_id = weapon_acquisition.id AND weapon_acquisition_locale.locale_id = :localeId
            LEFT JOIN weapon_customization ON weapon_customization.weapon_id = weapon.id
            LEFT JOIN customization ON customization.id = weapon_customization.customization_id
            LEFT JOIN customization_locale
                ON customization_locale.customization_id = customization.id AND customization_locale.locale_id = :localeId
            WHERE weapon.id IN (
                SELECT /*+ NO_SEMIJOIN() */ DISTINCT weapon_search.id
                FROM weapon AS weapon_search
                LEFT JOIN weapon_weapon_class weapon_weapon_class_search ON weapon_weapon_class_search.weapon_id = weapon_search.id
                LEFT JOIN weapon_class weapon_class_search ON weapon_class_search.id = weapon_weapon_class_search.weapon_class_id
                LEFT JOIN weapon_class_locale weapon_class_search_locale
                    ON weapon_class_search_locale.weapon_class_id = weapon_class_search.id AND weapon_class_search_locale.locale_id = :localeId
                LEFT JOIN weapon_weapon_acquisition weapon_weapon_acquisition_search ON weapon_weapon_acquisition_search.weapon_id = weapon_search.id
                LEFT JOIN weapon_acquisition weapon_acquisition_search ON weapon_acquisition_search.id = weapon_weapon_acquisition_search.weapon_acquisition_id
                LEFT JOIN weapon_acquisition_locale weapon_acquisition_search_locale
                    ON weapon_acquisition_search_locale.weapon_acquisition_id = weapon_acquisition_search.id
                    AND weapon_acquisition_search_locale.locale_id = :localeId
                LEFT JOIN weapon_customization weapon_customization_search ON weapon_customization_search.weapon_id = weapon_search.id
                LEFT JOIN customization customization_search ON customization_search.id = weapon_customization_search.customization_id
                LEFT JOIN customization_locale customization_search_locale
                    ON customization_search_locale.customization_id = customization_search.id AND customization_search_locale.locale_id = :localeId
                LEFT JOIN weapon_locale weapon_search_locale
                    ON weapon_search_locale.weapon_id = weapon_search.id AND weapon_search_locale.locale_id = :localeId
                LEFT JOIN weapon_manufacturer weapon_manufacturer_search ON weapon_manufacturer_search.id = weapon_search.weapon_manufacturer_id
                LEFT JOIN title_update title_update_search ON title_update_search.id = weapon_search.title_update_id
        ";

        if ($values !== []) {
            foreach ($values as $key => $value) {
                if ($key) {
                    $query .= "
                        AND (
                            weapon_search_locale.name LIKE :search_" . $key . "
                            OR weapon_search.real_life_weapon LIKE :search_" . $key . "
                            OR weapon_manufacturer_search.name LIKE :search_" . $key . "
                            OR title_update_search.name LIKE :search_" . $key . "
                            OR weapon_class_search_locale.name LIKE :search_" . $key . "
                            OR weapon_search.price LIKE :search_" . $key . "
                            OR weapon_search.discounted_price LIKE :search_" . $key . "
                            OR weapon_search.discounted_percentage LIKE :search_" . $key . "
                            OR weapon_search.unlock_rank LIKE :search_" . $key . "
                            OR weapon_search_locale.comment LIKE :search_" . $key . "
                            OR weapon_search_locale.unlock_weapon LIKE :search_" . $key . "
                            OR weapon_acquisition_search_locale.name LIKE :search_" . $key . "
                            OR customization_search_locale.name LIKE :search_" . $key . "
                        )
                    ";
                } else {
                    $query .= "
                        WHERE (
                            weapon_search_locale.name LIKE :search_" . $key . "
                            OR weapon_search.real_life_weapon LIKE :search_" . $key . "
                            OR weapon_manufacturer_search.name LIKE :search_" . $key . "
                            OR title_update_search.name LIKE :search_" . $key . "
                            OR weapon_class_search_locale.name LIKE :search_" . $key . "
                            OR weapon_search.price LIKE :search_" . $key . "
                            OR weapon_search.discounted_price LIKE :search_" . $key . "
                            OR weapon_search.discounted_percentage LIKE :search_" . $key . "
                            OR weapon_search.unlock_rank LIKE :search_" . $key . "
                            OR weapon_search_locale.comment LIKE :search_" . $key . "
                            OR weapon_search_locale.unlock_weapon LIKE :search_" . $key . "
                            OR weapon_acquisition_search_locale.name LIKE :search_" . $key . "
                            OR customization_search_locale.name LIKE :search_" . $key . "
                        )
                    ";
                }
            }

            $hasValues = true;
        }

        if (!empty($filter['weaponClassIds'])) {
            foreach ($filter['weaponClassIds'] as $key => $weaponClassId) {
                if ($key) {
                    $query .= " OR weapon_class_search.id = :weaponClassId_" . $key;
                } else {
                    if ($hasValues) {
                        $query .= " AND (weapon_class_search.id = :weaponClassId_" . $key;
                    } else {
                        $query .= " WHERE (weapon_class_search.id = :weaponClassId_" . $key;
                    }
                }
            }

            $query     .= ")";
            $hasValues = true;
        }

        if (!empty($filter['weaponAcquisitionIds'])) {
            foreach ($filter['weaponAcquisitionIds'] as $key => $weaponAcquisitionId) {
                if ($key) {
                    $query .= " OR weapon_weapon_acquisition_search.weapon_acquisition_id = :weaponAcquisitionId_" . $key;
                } else {
                    if ($hasValues) {
                        $query .= " AND (weapon_weapon_acquisition_search.weapon_acquisition_id = :weaponAcquisitionId_" . $key;
                    } else {
                        $query .= " WHERE (weapon_weapon_acquisition_search.weapon_acquisition_id = :weaponAcquisitionId_" . $key;
                    }
                }
            }

            $query .= ")";
        }

        $query .= ")";

        if ($filter['weaponManufacturerId'] !== 0) {
            $query .= " AND weapon_manufacturer.id = :weaponManufacturerId";
        }

        if ($filter['titleUpdateId'] !== 0) {
            $query .= " AND title_update.id = :titleUpdateId";
        }

        if ($sum !== '' && $sum !== 'summary') {
            $query .= " AND weapon_user.owned = 1";
        } elseif ($filter['owned'] !== null) {
            $query .= " AND weapon_user.owned = :owned";
        }

        if ($filter['weaponTwo'] !== 0) {
            switch ($filter['weaponTwo']) {
                case Weapon::FILTER_WEAPON_TWO_YES:
                    $query .= " AND weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)";
                    break;
                case Weapon::FILTER_WEAPON_TWO_YES_WITH_OTHERS:
                    $query .= " AND (weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon) OR weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon))";
                    break;
                case Weapon::FILTER_WEAPON_TWO_NO_WITH_OTHERS:
                    $query .= " AND weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)";
                    break;
                case Weapon::FILTER_WEAPON_TWO_NO:
                    $query .= " AND weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon) AND weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)";
                    break;
            }
        }

        if ($filter['evolution'] !== 0) {
            switch ($filter['evolution']) {
                case Weapon::FILTER_EVOLUTION_YES:
                    $query .= " AND weapon.evolution = 1";
                    break;
                case Weapon::FILTER_EVOLUTION_YES_WITH_OTHERS:
                    $query .= " AND weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon LEFT JOIN weapon v ON weapon_weapon.weapon_two_id = v.id WHERE v.evolution = 1)";
                    break;
                case Weapon::FILTER_EVOLUTION_NO_WITH_OTHERS:
                    $query .= " AND weapon.evolution = 0";
                    break;
                case Weapon::FILTER_EVOLUTION_NO:
                    $query .= " AND weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon LEFT JOIN weapon v ON weapon_weapon.weapon_two_id = v.id WHERE v.evolution = 1)";
                    break;
            }
        }

        if (!empty($filter['notWeaponClassIds'])) {
            foreach ($filter['notWeaponClassIds'] as $key => $notWeaponClassId) {
                $query .= "
                    AND NOT EXISTS (
                        SELECT 1
                        FROM weapon_weapon_class weapon_weapon_class_not
                        WHERE weapon_weapon_class_not.weapon_id = weapon.id
                        AND weapon_weapon_class_not.weapon_class_id = :notWeaponClassId_" . $key . "
                    )
                ";
            }
        }

        if (!empty($filter['notWeaponAcquisitionIds'])) {
            foreach ($filter['notWeaponAcquisitionIds'] as $key => $notWeaponAcquisitionId) {
                $query .= "
                    AND NOT EXISTS (
                        SELECT 1
                        FROM weapon_weapon_acquisition weapon_weapon_acquisition_not
                        WHERE weapon_weapon_acquisition_not.weapon_id = weapon.id
                        AND weapon_weapon_acquisition_not.weapon_acquisition_id = :notWeaponAcquisitionId_" . $key . "
                    )
                ";
            }
        }

        $query .= $count !== '' || $sum !== '' ? "" : " GROUP BY weapon.id";

        if ($count === '' && $sum === '' && !empty($filter['order'])) {
            $query .= $this->orderByBuilder->build(
                $query, $filter['order'], [
                    'weapon-average' => '(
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
                    )'
                ]
            );
        }

        $query .= $count !== '' || $sum !== '' ? "" : " LIMIT " . $perPage . " OFFSET " . ($perPage * ($filter['page'] - 1));

        if ($sum === 'summary') {
            $query .= ') s GROUP BY s.groupId) g';
        } elseif ($sum !== '') {
            $query .= ') s';
        }

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('userId', $userId);
        $statement->bindValue('localeId', $localeId);

        if ($filter['weaponManufacturerId'] !== 0) {
            $statement->bindValue('weaponManufacturerId', $filter['weaponManufacturerId']);
        }

        if ($filter['titleUpdateId'] !== 0) {
            $statement->bindValue('titleUpdateId', $filter['titleUpdateId']);
        }

        if (($sum === '' || $sum === 'summary') && $filter['owned'] !== null) {
            $statement->bindValue('owned', $filter['owned']);
        }

        if (!empty($filter['weaponClassIds'])) {
            foreach ($filter['weaponClassIds'] as $key => $weaponClassId) {
                $statement->bindValue('weaponClassId_' . $key, $weaponClassId);
            }
        }

        if (!empty($filter['weaponAcquisitionIds'])) {
            foreach ($filter['weaponAcquisitionIds'] as $key => $weaponAcquisitionId) {
                $statement->bindValue('weaponAcquisitionId_' . $key, $weaponAcquisitionId);
            }
        }

        foreach ($values as $key => $value) {
            $statement->bindValue('search_' . $key, '%' . $value . '%');
        }

        if (!empty($filter['notWeaponClassIds'])) {
            foreach ($filter['notWeaponClassIds'] as $key => $notWeaponClassId) {
                $statement->bindValue('notWeaponClassId_' . $key, $notWeaponClassId);
            }
        }

        if (!empty($filter['notWeaponAcquisitionIds'])) {
            foreach ($filter['notWeaponAcquisitionIds'] as $key => $notWeaponAcquisitionId) {
                $statement->bindValue('notWeaponAcquisitionId_' . $key, $notWeaponAcquisitionId);
            }
        }

        if ($count !== '') {
            return $statement->executeQuery()->fetchAssociative()['count'] ?? 0;
        }

        if ($sum === 'summary') {
            return $statement->executeQuery()->fetchAssociative();
        }

        if ($sum !== '') {
            return $statement->executeQuery()->fetchAssociative()['sum'] ?? 0;
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $filter
     */
    private function getQuery(array $filter, string $type, bool $verifyValues = false): string
    {
        $conditions = [];

        if ($type !== 'WeaponManufacturerId' && $filter['weaponManufacturerId'] !== 0) {
            $conditions[] = "weapon_manufacturer.id = :weaponManufacturerId";
        }

        if ($type !== 'TitleUpdateId' && $filter['titleUpdateId'] !== 0) {
            $conditions[] = "title_update.id = :titleUpdateId";
        }

        if ($type !== 'Owned' && $filter['owned'] !== null) {
            $conditions[] = "weapon_user.owned = :owned";
        }

        if ($type !== 'WeaponClassId' && !empty($filter['weaponClassIds'])) {
            $conditions[] = '(' . implode(' OR ', array_map(
                fn(int|string $key): string => "weapon_class.id = :weaponClassId_" . $key,
                array_keys($filter['weaponClassIds'])
            )) . ')';
        }

        if ($type !== 'WeaponAcquisitionId' && !empty($filter['weaponAcquisitionIds'])) {
            $conditions[] = '(' . implode(' OR ', array_map(
                fn(int|string $key): string => "weapon_weapon_acquisition.weapon_acquisition_id = :weaponAcquisitionId_" . $key,
                array_keys($filter['weaponAcquisitionIds'])
            )) . ')';
        }

        if ($type !== 'WeaponTwo' && $filter['weaponTwo'] !== 0) {
            $conditions[] = match ($filter['weaponTwo']) {
                Weapon::FILTER_WEAPON_TWO_YES             => "weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)",
                Weapon::FILTER_WEAPON_TWO_YES_WITH_OTHERS => "(weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon) OR weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon))",
                Weapon::FILTER_WEAPON_TWO_NO_WITH_OTHERS  => "weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)",
                Weapon::FILTER_WEAPON_TWO_NO              => "weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon) AND weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)",
                default                                   => '1 = 1'
            };
        }

        if ($type !== 'Evolution' && $filter['evolution'] !== 0) {
            $conditions[] = match ($filter['evolution']) {
                Weapon::FILTER_EVOLUTION_YES             => "weapon.evolution = 1",
                Weapon::FILTER_EVOLUTION_YES_WITH_OTHERS => "weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon LEFT JOIN weapon v ON weapon_weapon.weapon_two_id = v.id WHERE v.evolution = 1)",
                Weapon::FILTER_EVOLUTION_NO_WITH_OTHERS  => "weapon.evolution = 0",
                Weapon::FILTER_EVOLUTION_NO              => "weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon LEFT JOIN weapon v ON weapon_weapon.weapon_two_id = v.id WHERE v.evolution = 1)",
                default                                  => '1 = 1'
            };
        }

        if ($type !== 'NotWeaponClassId' && !empty($filter['notWeaponClassIds'])) {
            foreach (array_keys($filter['notWeaponClassIds']) as $key) {
                $conditions[] = "weapon_class.id <> :notWeaponClassId_" . $key;
            }
        }

        if ($type !== 'NotWeaponAcquisitionId' && !empty($filter['notWeaponAcquisitionIds'])) {
            foreach (array_keys($filter['notWeaponAcquisitionIds']) as $key) {
                $conditions[] = "weapon_weapon_acquisition.weapon_acquisition_id <> :notWeaponAcquisitionId_" . $key;
            }
        }

        if ($conditions === []) {
            return '';
        }

        return ($verifyValues ? ' WHERE ' : ' AND ') . implode(' AND ', $conditions);
    }
}
