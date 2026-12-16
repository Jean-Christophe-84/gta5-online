<?php

namespace App\Repository;

use App\Entity\Weapon;
use App\Enum\FilterType;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractListRepository<Weapon>
 */
class WeaponListRepository extends AbstractListRepository
{
    protected const string COUNT = 'COUNT(DISTINCT weapon.id) AS numberWeapons';

    protected const string ENTITY = 'weapon';

    protected const array FILTERS = [
        'evolution'               => [
            'conditions' => [
                Weapon::FILTER_EVOLUTION_YES             => 'weapon.evolution = 1',
                Weapon::FILTER_EVOLUTION_YES_WITH_OTHERS => 'weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon LEFT JOIN weapon v ON weapon_weapon.weapon_two_id = v.id WHERE v.evolution = 1)',
                Weapon::FILTER_EVOLUTION_NO_WITH_OTHERS  => 'weapon.evolution = 0',
                Weapon::FILTER_EVOLUTION_NO              => 'weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon LEFT JOIN weapon v ON weapon_weapon.weapon_two_id = v.id WHERE v.evolution = 1)'
            ],
            'type'       => FilterType::Choice
        ],
        'notWeaponAcquisitionIds' => [
            'column'  => 'weapon_weapon_acquisition.weapon_acquisition_id',
            'counter' => [
                'group'   => 'weapon_acquisition.id',
                'notNull' => 'weapon_acquisition.id',
                'order'   => 'weapon_acquisition_locale.name',
                'select'  => 'weapon_acquisition_locale.name, weapon_acquisition.id'
            ],
            'exists'  => ['weapon_weapon_acquisition', 'weapon_acquisition_id'],
            'type'    => FilterType::Exclude
        ],
        'notWeaponClassIds'       => [
            'column'  => 'weapon_class.id',
            'counter' => [
                'group'   => 'weapon_class.id',
                'notNull' => 'weapon_class.id',
                'order'   => 'weapon_class.position',
                'select'  => 'weapon_class_locale.name, weapon_class.id'
            ],
            'exists'  => ['weapon_weapon_class', 'weapon_class_id'],
            'type'    => FilterType::Exclude
        ],
        'owned'                   => [
            'column'  => 'weapon_user.owned',
            'counter' => [
                'group'  => 'weapon_user.owned',
                'order'  => 'weapon_user.owned',
                'select' => 'weapon_user.owned'
            ],
            'type'    => FilterType::Flag
        ],
        'titleUpdateId'           => [
            'column'  => 'title_update.id',
            'counter' => [
                'group'   => 'title_update.id',
                'notNull' => 'title_update.id',
                'order'   => 'title_update.name',
                'select'  => 'title_update.name, title_update.id'
            ],
            'type'    => FilterType::Id
        ],
        'weaponAcquisitionIds'    => [
            'column'  => 'weapon_weapon_acquisition.weapon_acquisition_id',
            'counter' => [
                'group'   => 'weapon_acquisition.id',
                'notNull' => 'weapon_acquisition.id',
                'order'   => 'weapon_acquisition_locale.name',
                'select'  => 'weapon_acquisition_locale.name, weapon_acquisition.id'
            ],
            'search'  => 'weapon_weapon_acquisition_search.weapon_acquisition_id',
            'type'    => FilterType::Ids
        ],
        'weaponClassIds'          => [
            'column'  => 'weapon_class.id',
            'counter' => [
                'group'   => 'weapon_class.id',
                'notNull' => 'weapon_class.id',
                'order'   => 'weapon_class.position',
                'select'  => 'weapon_class_locale.name, weapon_class.id'
            ],
            'search'  => 'weapon_class_search.id',
            'type'    => FilterType::Ids
        ],
        'weaponManufacturerId'    => [
            'column'  => 'weapon_manufacturer.id',
            'counter' => [
                'group'   => 'weapon_manufacturer.id',
                'notNull' => 'weapon_manufacturer.id',
                'order'   => 'weapon_manufacturer.name',
                'select'  => 'weapon_manufacturer.name, weapon_manufacturer.id'
            ],
            'type'    => FilterType::Id
        ],
        'weaponTwo'               => [
            'conditions' => [
                Weapon::FILTER_WEAPON_TWO_YES             => 'weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)',
                Weapon::FILTER_WEAPON_TWO_YES_WITH_OTHERS => '(weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon) OR weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon))',
                Weapon::FILTER_WEAPON_TWO_NO_WITH_OTHERS  => 'weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)',
                Weapon::FILTER_WEAPON_TWO_NO              => 'weapon.id IN (SELECT DISTINCT(weapon_weapon.weapon_one_id) FROM weapon_weapon) AND weapon.id NOT IN (SELECT DISTINCT(weapon_weapon.weapon_two_id) FROM weapon_weapon)'
            ],
            'type'       => FilterType::Choice
        ]
    ];

    protected const string FROM = '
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

        $query .= $this->getSearchConditions($filter, $hasValues);

        $query .= ")";

        $query .= $this->getListConditions($filter, ['owned']);

        if ($sum !== '' && $sum !== 'summary') {
            $query .= " AND weapon_user.owned = 1";
        } elseif ($filter['owned'] !== null) {
            $query .= " AND weapon_user.owned = :owned";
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

        $this->bindFilterValues($statement, $filter, ['owned']);

        if (($sum === '' || $sum === 'summary') && $filter['owned'] !== null) {
            $statement->bindValue('owned', $filter['owned']);
        }

        foreach ($values as $key => $value) {
            $statement->bindValue('search_' . $key, '%' . $value . '%');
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

}
