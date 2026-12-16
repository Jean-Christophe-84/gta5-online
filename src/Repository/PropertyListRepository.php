<?php

namespace App\Repository;

use App\Entity\Property;
use App\Enum\FilterType;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractListRepository<Property>
 */
class PropertyListRepository extends AbstractListRepository
{
    protected const string COUNT = 'COUNT(DISTINCT property.id) AS numberProperties';

    protected const string ENTITY = 'property';

    protected const array FILTERS = [
        'businessId'             => [
            'column'  => 'business.id',
            'counter' => [
                'group'   => 'business.id',
                'notNull' => 'business.id',
                'order'   => 'business_locale.name',
                'select'  => 'business_locale.name, business.id'
            ],
            'type'    => FilterType::Id
        ],
        'capacityBicycles'       => [
            'column'  => 'property.capacity_bicycles',
            'counter' => [
                'group'   => 'property.capacity_bicycles',
                'notNull' => 'property.capacity_bicycles',
                'order'   => 'property.capacity_bicycles',
                'select'  => 'property.capacity_bicycles AS capacityBicycles'
            ],
            'type'    => FilterType::Number
        ],
        'capacityVehicles'       => [
            'column'  => 'property.capacity_vehicles',
            'counter' => [
                'group'   => 'property.capacity_vehicles',
                'notNull' => 'property.capacity_vehicles',
                'order'   => 'property.capacity_vehicles',
                'select'  => 'property.capacity_vehicles AS capacityVehicles'
            ],
            'type'    => FilterType::Number
        ],
        'owned'                  => [
            'column'  => 'property_user.owned',
            'counter' => [
                'group'  => 'property_user.owned',
                'order'  => 'property_user.owned',
                'select' => 'property_user.owned'
            ],
            'type'    => FilterType::Flag
        ],
        'propertyAcquisitionIds' => [
            'column'  => 'property_property_acquisition.property_acquisition_id',
            'counter' => [
                'group'   => 'property_acquisition.id',
                'notNull' => 'property_acquisition.id',
                'order'   => 'property_acquisition_locale.name',
                'select'  => 'property_acquisition_locale.name, property_acquisition.id'
            ],
            'search'  => 'property_property_acquisition_search.property_acquisition_id',
            'type'    => FilterType::Ids
        ],
        'propertyAreaId'         => [
            'column'  => 'property_area.id',
            'counter' => [
                'group'   => 'property_area.id',
                'notNull' => 'property_area.id',
                'order'   => 'property_area.name',
                'select'  => 'property_area.name, property_area.id'
            ],
            'type'    => FilterType::Id
        ],
        'propertyLocationId'     => [
            'column'  => 'property_location.id',
            'counter' => [
                'group'   => 'property_location.id',
                'notNull' => 'property_location.id',
                'order'   => 'property_location.name',
                'select'  => 'property_location.name, property_location.id'
            ],
            'type'    => FilterType::Id
        ],
        'propertyTypeId'         => [
            'column'  => 'property_type.id',
            'counter' => [
                'group'   => 'property_type.id',
                'notNull' => 'property_type.id',
                'order'   => 'property_type_locale.name',
                'select'  => 'property_type_locale.name, property_type.id'
            ],
            'type'    => FilterType::Id
        ],
        'titleUpdateId'          => [
            'column'  => 'title_update.id',
            'counter' => [
                'group'   => 'title_update.id',
                'notNull' => 'title_update.id',
                'order'   => 'title_update.name',
                'select'  => 'title_update.name, title_update.id'
            ],
            'type'    => FilterType::Id
        ],
        'wanted'                 => [
            'column'  => 'property_user.wanted',
            'counter' => [
                'group'  => 'property_user.wanted',
                'order'  => 'property_user.wanted',
                'select' => 'property_user.wanted'
            ],
            'type'    => FilterType::Flag
        ]
    ];

    protected const string FROM = '
        FROM property
        LEFT JOIN property_user ON property.id = property_user.property_id AND property_user.user_id = :userId
        LEFT JOIN property_type ON property_type.id = property.property_type_id
        LEFT JOIN property_type_locale
            ON property_type_locale.property_type_id = property_type.id AND property_type_locale.locale_id = :localeId
        LEFT JOIN business ON business.id = property.business_id
        LEFT JOIN business_locale ON business_locale.business_id = business.id AND business_locale.locale_id = :localeId
        LEFT JOIN property_type_storage_location ON property_type_storage_location.property_type_id = property_type.id
        LEFT JOIN property_area ON property_area.id = property.property_area_id
        LEFT JOIN property_location ON property_location.id = property.property_location_id
        LEFT JOIN title_update ON title_update.id = property.title_update_id
        LEFT JOIN property_property_acquisition ON property_property_acquisition.property_id = property.id
        LEFT JOIN property_acquisition ON property_acquisition.id = property_property_acquisition.property_acquisition_id
        LEFT JOIN property_acquisition_locale
            ON property_acquisition_locale.property_acquisition_id = property_acquisition.id AND property_acquisition_locale.locale_id = :localeId
    ';

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, Property::class, $orderByBuilder);
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function countList(array $filter, int $userId, int $localeId): int
    {
        return (int)$this->fetchList($filter, $userId, $localeId, 0, true, '');
    }











    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function findList(array $filter, int $userId, int $localeId, int $perPage): array
    {
        return $this->fetchList($filter, $userId, $localeId, $perPage, false, '');
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>|false
     * @throws DoctrineDBALException
     */
    public function findSummary(array $filter, int $userId, int $localeId): array|false
    {
        return $this->fetchList($filter, $userId, $localeId, 0, false, 'summary');
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function sumColumn(array $filter, int $userId, int $localeId, string $column): float|int
    {
        return $this->fetchList($filter, $userId, $localeId, 0, false, $column);
    }


    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|array<string, mixed>|int
     * @throws DoctrineDBALException
     */
    private function fetchList(array $filter, int $userId, int $localeId, int $perPage, bool $count, string $sum): array|int
    {
        $values    = $filter['search'] ? explode(' ', $filter['search']) : [];
        $hasValues = false;

        if ($count) {
            $query = "SELECT COUNT(DISTINCT property.id) AS count";
        } elseif ($sum === 'summary') {
            $query = "
                SELECT COALESCE(SUM(g.slots), 0) AS total, COALESCE(SUM(g.ownedSlots), 0) AS owned, COALESCE(SUM(g.ownedPrice), 0) AS ownedPrice,
                       COALESCE(SUM(IF(g.isFull = 0, g.toBuy, 0)), 0) AS toBuy, COALESCE(SUM(IF(g.isFull = 0, g.toBuyPrice, 0)), 0) AS toBuyPrice,
                       COALESCE(SUM(g.discounted), 0) AS discounted, COALESCE(SUM(IF(g.isFull = 0, g.discountedNotOwned, 0)), 0) AS discountedNotOwned,
                       COALESCE(SUM(IF(g.isFull = 0, g.toBuyDiscounted, 0)), 0) AS toBuyDiscounted,
                       COALESCE(SUM(IF(g.isFull = 0, g.discountedPrice, 0)), 0) AS discountedPrice,
                       COALESCE(SUM(IF(g.isFull = 0, g.discountedBasePrice, 0)), 0) AS discountedBasePrice,
                       COALESCE(SUM(IF(g.isFull = 0, g.toBuyDiscountedPrice, 0)), 0) AS toBuyDiscountedPrice,
                       COALESCE(SUM(IF(g.isFull = 0, g.toBuyDiscountedBasePrice, 0)), 0) AS toBuyDiscountedBasePrice,
                       COALESCE(SUM(g.ownedCapacityVehicles), 0) AS ownedCapacityVehicles,
                       COALESCE(SUM(g.ownedCapacityBicycles), 0) AS ownedCapacityBicycles,
                       COALESCE(SUM(g.wantedCapacityVehicles), 0) AS wantedCapacityVehicles,
                       COALESCE(SUM(g.wantedCapacityBicycles), 0) AS wantedCapacityBicycles,
                       COALESCE(SUM(g.storedVehicles), 0) AS storedVehicles, COALESCE(SUM(g.storedBicycles), 0) AS storedBicycles,
                       COALESCE(SUM(g.storedPrice), 0) AS storedPrice
                FROM (
                    SELECT h.*,
                           IF(
                               h.businessId IS NULL,
                               h.ownedSlots,
                               (
                                   SELECT COUNT(DISTINCT business_property.id)
                                   FROM property business_property
                                   INNER JOIN property_user business_property_user
                                       ON business_property_user.property_id = business_property.id AND business_property_user.user_id = :userId
                                       AND business_property_user.owned = 1
                                   WHERE business_property.business_id = h.businessId
                                   AND business_property.id NOT IN (SELECT business_property_property.property_two_id FROM property_property business_property_property)
                               )
                           ) >= h.maximumNumber AS isFull
                    FROM (
                        SELECT s.groupKey, MAX(s.business_id) AS businessId, MAX(s.maximum_number) AS maximumNumber,
                               LEAST(MAX(s.maximum_number), COUNT(s.id)) AS slots, LEAST(MAX(s.maximum_number), SUM(s.owned = 1)) AS ownedSlots,
                               SUM(IF(s.owned = 1, s.price, 0)) AS ownedPrice, SUM(s.owned = 0 AND s.wanted = 1) AS toBuy,
                               SUM(IF(s.owned = 0 AND s.wanted = 1, s.price * (100 - COALESCE(s.discounted_percentage, 0)) / 100, 0)) AS toBuyPrice,
                               SUM(s.discounted_percentage IS NOT NULL) AS discounted, SUM(s.owned = 0 AND s.discounted_percentage IS NOT NULL) AS discountedNotOwned,
                               SUM(s.owned = 0 AND s.wanted = 1 AND s.discounted_percentage IS NOT NULL) AS toBuyDiscounted,
                               SUM(IF(s.owned = 0 AND s.discounted_percentage IS NOT NULL, s.price * (100 - s.discounted_percentage) / 100, 0)) AS discountedPrice,
                               SUM(IF(s.owned = 0 AND s.discounted_percentage IS NOT NULL, s.price, 0)) AS discountedBasePrice,
                               SUM(
                                   IF(s.owned = 0 AND s.wanted = 1 AND s.discounted_percentage IS NOT NULL, s.price * (100 - s.discounted_percentage) / 100, 0)
                               ) AS toBuyDiscountedPrice,
                               SUM(IF(s.owned = 0 AND s.wanted = 1 AND s.discounted_percentage IS NOT NULL, s.price, 0)) AS toBuyDiscountedBasePrice,
                               SUM(s.owned_capacity_vehicles) AS ownedCapacityVehicles, SUM(s.owned_capacity_bicycles) AS ownedCapacityBicycles,
                               SUM(s.wanted_capacity_vehicles) AS wantedCapacityVehicles,
                               SUM(s.wanted_capacity_bicycles) AS wantedCapacityBicycles,
                               SUM(s.stored_vehicles) AS storedVehicles, SUM(s.stored_bicycles) AS storedBicycles, SUM(s.stored_price) AS storedPrice
                        FROM (
                            SELECT DISTINCT property.id, property_user.owned, property_user.wanted, property.price, property.discounted_percentage,
                                            property.business_id, COALESCE(business.maximum_number, 1) AS maximum_number,
                                            COALESCE(CONCAT('business_', property.business_id), CONCAT('property_', property.id)) AS groupKey,
                                            IF(
                                                property_user.owned = 1,
                                                COALESCE(property.capacity_vehicles, 0) + COALESCE(
                                                    (
                                                        SELECT SUM(sub_property.capacity_vehicles)
                                                        FROM property_property sub_property_property
                                                        INNER JOIN property sub_property ON sub_property.id = sub_property_property.property_two_id
                                                        INNER JOIN property_user sub_property_user
                                                            ON sub_property_user.property_id = sub_property.id AND sub_property_user.user_id = :userId
                                                            AND sub_property_user.owned = 1
                                                        WHERE sub_property_property.property_one_id = property.id
                                                    ),
                                                    0
                                                ),
                                                0
                                            ) AS owned_capacity_vehicles,
                                            IF(
                                                property_user.owned = 1,
                                                COALESCE(property.capacity_bicycles, 0) + COALESCE(
                                                    (
                                                        SELECT SUM(sub_property.capacity_bicycles)
                                                        FROM property_property sub_property_property
                                                        INNER JOIN property sub_property ON sub_property.id = sub_property_property.property_two_id
                                                        INNER JOIN property_user sub_property_user
                                                            ON sub_property_user.property_id = sub_property.id AND sub_property_user.user_id = :userId
                                                            AND sub_property_user.owned = 1
                                                        WHERE sub_property_property.property_one_id = property.id
                                                    ),
                                                    0
                                                ),
                                                0
                                            ) AS owned_capacity_bicycles,
                                            IF(
                                                property_user.wanted = 1,
                                                COALESCE(property.capacity_vehicles, 0) + COALESCE(
                                                    (
                                                        SELECT SUM(sub_property.capacity_vehicles)
                                                        FROM property_property sub_property_property
                                                        INNER JOIN property sub_property ON sub_property.id = sub_property_property.property_two_id
                                                        INNER JOIN property_user sub_property_user
                                                            ON sub_property_user.property_id = sub_property.id AND sub_property_user.user_id = :userId
                                                            AND sub_property_user.wanted = 1
                                                        WHERE sub_property_property.property_one_id = property.id
                                                    ),
                                                    0
                                                ),
                                                0
                                            ) AS wanted_capacity_vehicles,
                                            IF(
                                                property_user.wanted = 1,
                                                COALESCE(property.capacity_bicycles, 0) + COALESCE(
                                                    (
                                                        SELECT SUM(sub_property.capacity_bicycles)
                                                        FROM property_property sub_property_property
                                                        INNER JOIN property sub_property ON sub_property.id = sub_property_property.property_two_id
                                                        INNER JOIN property_user sub_property_user
                                                            ON sub_property_user.property_id = sub_property.id AND sub_property_user.user_id = :userId
                                                            AND sub_property_user.wanted = 1
                                                        WHERE sub_property_property.property_one_id = property.id
                                                    ),
                                                    0
                                                ),
                                                0
                                            ) AS wanted_capacity_bicycles,
                                            IF(
                                                property_user.owned = 1,
                                                (
                                                    SELECT COUNT(DISTINCT stored_vehicle_user.vehicle_id)
                                                    FROM vehicle_user stored_vehicle_user
                                                    WHERE stored_vehicle_user.user_id = :userId AND stored_vehicle_user.owned = 1
                                                    AND (
                                                        stored_vehicle_user.property_id = property.id
                                                        OR stored_vehicle_user.property_id IN (
                                                            SELECT stored_property_property.property_two_id
                                                            FROM property_property stored_property_property
                                                            WHERE stored_property_property.property_one_id = property.id
                                                        )
                                                    )
                                                    AND NOT EXISTS (
                                                        SELECT 1
                                                        FROM vehicle_vehicle_class stored_vehicle_class
                                                        INNER JOIN vehicle_class stored_class ON stored_class.id = stored_vehicle_class.vehicle_class_id
                                                        WHERE stored_vehicle_class.vehicle_id = stored_vehicle_user.vehicle_id
                                                        AND stored_class.bicycle = 1
                                                    )
                                                ),
                                                0
                                            ) AS stored_vehicles,
                                            IF(
                                                property_user.owned = 1,
                                                (
                                                    SELECT COUNT(DISTINCT stored_vehicle_user.vehicle_id)
                                                    FROM vehicle_user stored_vehicle_user
                                                    WHERE stored_vehicle_user.user_id = :userId AND stored_vehicle_user.owned = 1
                                                    AND (
                                                        stored_vehicle_user.property_id = property.id
                                                        OR stored_vehicle_user.property_id IN (
                                                            SELECT stored_property_property.property_two_id
                                                            FROM property_property stored_property_property
                                                            WHERE stored_property_property.property_one_id = property.id
                                                        )
                                                    )
                                                    AND EXISTS (
                                                        SELECT 1
                                                        FROM vehicle_vehicle_class stored_vehicle_class
                                                        INNER JOIN vehicle_class stored_class ON stored_class.id = stored_vehicle_class.vehicle_class_id
                                                        WHERE stored_vehicle_class.vehicle_id = stored_vehicle_user.vehicle_id
                                                        AND stored_class.bicycle = 1
                                                    )
                                                ),
                                                0
                                            ) AS stored_bicycles,
                                            IF(
                                                property_user.owned = 1,
                                                (
                                                    SELECT SUM(stored_price_vehicle.price)
                                                    FROM vehicle_user stored_price_vehicle_user
                                                    INNER JOIN vehicle stored_price_vehicle ON stored_price_vehicle.id = stored_price_vehicle_user.vehicle_id
                                                    WHERE stored_price_vehicle_user.user_id = :userId AND stored_price_vehicle_user.owned = 1
                                                    AND (
                                                        stored_price_vehicle_user.property_id = property.id
                                                        OR stored_price_vehicle_user.property_id IN (
                                                            SELECT stored_price_property_property.property_two_id
                                                            FROM property_property stored_price_property_property
                                                            WHERE stored_price_property_property.property_one_id = property.id
                                                        )
                                                    )
                                                ),
                                                0
                                            ) AS stored_price
            ";
        } elseif ($sum !== '') {
            $query = "
                SELECT SUM(s." . $sum . ") AS sum
                FROM ( SELECT DISTINCT property.id, property.capacity_vehicles, property.capacity_bicycles, property_user.owned, property_user.wanted,
                                       property.price,
                                       (
                                           SELECT SUM(vehicle_price.price)
                                           FROM vehicle_user vehicle_user_price
                                           INNER JOIN vehicle vehicle_price ON vehicle_price.id = vehicle_user_price.vehicle_id
                                           WHERE vehicle_user_price.user_id = :userId AND vehicle_user_price.owned = 1
                                           AND vehicle_user_price.property_id = property.id
                                       ) AS vehicles_price
            ";
        } else {
            $query = "
                SELECT property.id, CONCAT('uploads/property/', property.path) AS webPath, property.name, property_user.owned, property_user.wanted,
                property_type.id AS propertyTypeId, property_type_locale.name AS propertyTypeName, business_locale.name AS businessName,
                property_area.name AS propertyAreaName, property_location.name AS propertyLocationName, title_update.name AS titleUpdateName, property.price,
                property.discounted_price AS discountedPrice, property.discounted_percentage AS discountedPercentage,
                property.capacity_vehicles AS capacityVehicles, property.capacity_bicycles AS capacityBicycles, property.url, business.id AS businessId,
                business.maximum_number AS businessMaximumNumber,
                (
                    SELECT GROUP_CONCAT(parent_property.name ORDER BY parent_property.name SEPARATOR ', ')
                    FROM property_property parent_property_property
                    INNER JOIN property parent_property ON parent_property.id = parent_property_property.property_one_id
                    WHERE parent_property_property.property_two_id = property.id
                ) AS parentPropertyNames,
                (
                    SELECT COUNT(*)
                    FROM property_property parent_property_property
                    INNER JOIN property_user parent_property_user
                        ON parent_property_user.property_id = parent_property_property.property_one_id AND parent_property_user.user_id = :userId
                        AND parent_property_user.owned = 1
                    WHERE parent_property_property.property_two_id = property.id
                ) > 0 AS parentPropertyOwned,
                (
                    SELECT COUNT(DISTINCT business_property.id)
                    FROM property business_property
                    INNER JOIN property_user business_property_user
                        ON business_property_user.property_id = business_property.id AND business_property_user.user_id = :userId AND business_property_user.owned = 1
                    WHERE business_property.business_id = property.business_id
                    AND business_property.id NOT IN (SELECT business_property_property.property_two_id FROM property_property business_property_property)
                ) AS businessOwned,
                (
                    SELECT COUNT(DISTINCT business_property.id)
                    FROM property business_property
                    INNER JOIN property_user business_property_user
                        ON business_property_user.property_id = business_property.id AND business_property_user.user_id = :userId
                        AND business_property_user.wanted = 1
                    WHERE business_property.business_id = property.business_id
                    AND business_property.id NOT IN (SELECT business_property_property.property_two_id FROM property_property business_property_property)
                ) AS businessWanted,
                (
                    SELECT SUM(vehicle_price.price)
                    FROM vehicle_user vehicle_user_price
                    INNER JOIN vehicle vehicle_price ON vehicle_price.id = vehicle_user_price.vehicle_id
                    WHERE vehicle_user_price.user_id = :userId AND vehicle_user_price.owned = 1 AND vehicle_user_price.property_id = property.id
                ) AS vehiclesPrice,
                GROUP_CONCAT(DISTINCT property_acquisition_locale.name ORDER BY property_property_acquisition.position ASC SEPARATOR '+') AS propertyAcquisitionNames,
                GROUP_CONCAT(DISTINCT property_two.name ORDER BY property_property.position ASC SEPARATOR '+') AS propertyTwoNames,
                property_locale.comment, GROUP_CONCAT(DISTINCT property_two.id ORDER BY property_two.id ASC SEPARATOR '+') AS propertyTwoIds,
                GROUP_CONCAT(
                    DISTINCT NULLIF(CONCAT_WS(' ', vehicle_manufacturer.name, vehicle.name), '')
                    ORDER BY
                        (
                            IF(vehicle.speed IS NOT NULL, 1, 0) +
                            IF(vehicle.acceleration IS NOT NULL, 1, 0) +
                            IF(vehicle.braking IS NOT NULL, 1, 0) +
                            IF(vehicle.handling IS NOT NULL, 1, 0)
                        ) = 0 DESC,
                        (
                            (
                                COALESCE(vehicle.speed, 0) +
                                COALESCE(vehicle.acceleration, 0) +
                                COALESCE(vehicle.braking, 0) +
                                COALESCE(vehicle.handling, 0)
                            ) * 1.0
                        ) / NULLIF(
                            (
                                IF(vehicle.speed IS NOT NULL, 1, 0) +
                                IF(vehicle.acceleration IS NOT NULL, 1, 0) +
                                IF(vehicle.braking IS NOT NULL, 1, 0) +
                                IF(vehicle.handling IS NOT NULL, 1, 0)
                            ),
                            0
                        ) DESC
                    SEPARATOR '+'
                ) AS vehicleNames
            ";
        }

        $query .= "
            FROM property
            LEFT JOIN property_locale ON property_locale.property_id = property.id AND property_locale.locale_id = :localeId
            LEFT JOIN property_type ON property_type.id = property.property_type_id
            LEFT JOIN property_type_locale ON property_type_locale.property_type_id = property_type.id AND property_type_locale.locale_id = :localeId
            LEFT JOIN business ON business.id = property.business_id
            LEFT JOIN business_locale ON business_locale.business_id = business.id AND business_locale.locale_id = :localeId
            LEFT JOIN property_area ON property_area.id = property.property_area_id
            LEFT JOIN property_location ON property_location.id = property.property_location_id
            LEFT JOIN title_update ON title_update.id = property.title_update_id
            LEFT JOIN property_property_acquisition ON property_property_acquisition.property_id = property.id
            LEFT JOIN property_acquisition ON property_acquisition.id = property_property_acquisition.property_acquisition_id
            LEFT JOIN property_acquisition_locale
                ON property_acquisition_locale.property_acquisition_id = property_acquisition.id AND property_acquisition_locale.locale_id = :localeId
            LEFT JOIN property_property ON property_property.property_one_id = property.id
            LEFT JOIN property property_two ON property_two.id = property_property.property_two_id
            LEFT JOIN property_user ON property.id = property_user.property_id AND property_user.user_id = :userId
            LEFT JOIN vehicle_user ON vehicle_user.property_id = property.id AND vehicle_user.user_id = :userId
            LEFT JOIN vehicle ON vehicle_user.vehicle_id = vehicle.id
            LEFT JOIN vehicle_manufacturer ON vehicle_manufacturer.id = vehicle.vehicle_manufacturer_id
            WHERE
        ";

        if (!in_array($sum, ['capacity_vehicles', 'capacity_bicycles', 'vehicles_price'], true)) {
            $query .= " property.id NOT IN (SELECT DISTINCT(property_property.property_two_id) FROM property_property) AND";
        }

        $query .= " property.id IN (
                SELECT /*+ NO_SEMIJOIN() */ DISTINCT property_search.id
                FROM property AS property_search
                LEFT JOIN property_property_acquisition AS property_property_acquisition_search
                    ON property_property_acquisition_search.property_id = property_search.id
                LEFT JOIN property_acquisition property_acquisition_search
                    ON property_acquisition_search.id = property_property_acquisition_search.property_acquisition_id
                LEFT JOIN property_acquisition_locale property_acquisition_search_locale
                    ON property_acquisition_search_locale.property_acquisition_id = property_acquisition_search.id
                    AND property_acquisition_search_locale.locale_id = :localeId
                LEFT JOIN vehicle_user vehicle_search_user ON vehicle_search_user.property_id = property_search.id AND vehicle_search_user.user_id = :userId
                LEFT JOIN vehicle vehicle_search ON vehicle_search_user.vehicle_id = vehicle_search.id
                LEFT JOIN vehicle_user vehicle_two_search_user
                    ON vehicle_two_search_user.property_id = property_search.id AND vehicle_two_search_user.user_id = :userId
                LEFT JOIN vehicle vehicle_two_search ON vehicle_two_search_user.vehicle_id = vehicle_two_search.id
                LEFT JOIN property_type_locale property_type_search_locale
                    ON property_type_search_locale.property_type_id = property_search.property_type_id AND property_type_search_locale.locale_id = :localeId
                LEFT JOIN business_locale business_search_locale
                    ON business_search_locale.business_id = property_search.business_id AND business_search_locale.locale_id = :localeId
                LEFT JOIN property_area property_area_search ON property_area_search.id = property_search.property_area_id
                LEFT JOIN property_location property_location_search ON property_location_search.id = property_search.property_location_id
                LEFT JOIN title_update title_update_search ON title_update_search.id = property_search.title_update_id
                LEFT JOIN property_locale property_search_locale
                    ON property_search_locale.property_id = property_search.id AND property_search_locale.locale_id = :localeId
        ";

        if ($values !== []) {
            foreach ($values as $key => $value) {
                if ($key) {
                    $query .= "
                        AND (
                            property_search.name LIKE :search_" . $key . "
                            OR property_type_search_locale.name LIKE :search_" . $key . "
                            OR business_search_locale.name LIKE :search_" . $key . "
                            OR property_area_search.name LIKE :search_" . $key . "
                            OR property_location_search.name LIKE :search_" . $key . "
                            OR title_update_search.name LIKE :search_" . $key . "
                            OR property_search.price LIKE :search_" . $key . "
                            OR property_search.discounted_price LIKE :search_" . $key . "
                            OR property_search.discounted_percentage LIKE :search_" . $key . "
                            OR property_acquisition_search_locale.name LIKE :search_" . $key . "
                            OR property_search_locale.comment LIKE :search_" . $key . "
                            OR vehicle_search.name LIKE :search_" . $key . "
                            OR vehicle_two_search.name LIKE :search_" . $key . "
                        )
                    ";
                } else {
                    $query .= "
                        WHERE (
                            property_search.name LIKE :search_" . $key . "
                            OR property_type_search_locale.name LIKE :search_" . $key . "
                            OR business_search_locale.name LIKE :search_" . $key . "
                            OR property_area_search.name LIKE :search_" . $key . "
                            OR property_location_search.name LIKE :search_" . $key . "
                            OR title_update_search.name LIKE :search_" . $key . "
                            OR property_search.price LIKE :search_" . $key . "
                            OR property_search.discounted_price LIKE :search_" . $key . "
                            OR property_search.discounted_percentage LIKE :search_" . $key . "
                            OR property_acquisition_search_locale.name LIKE :search_" . $key . "
                            OR property_search_locale.comment LIKE :search_" . $key . "
                            OR vehicle_search.name LIKE :search_" . $key . "
                            OR vehicle_two_search.name LIKE :search_" . $key . "
                        )
                    ";
                }
            }

            $hasValues = true;
        }

        $query .= $this->getSearchConditions($filter, $hasValues);

        $query .= ")";

        if (!in_array($sum, ['', 'wanted', 'summary'], true)) {
            $query .= " AND property_user.owned = 1";
        } elseif ($filter['owned'] !== null) {
            $query .= " AND property_user.owned = :owned";
        }

        $query .= $this->getListConditions($filter, ['owned']);

        $query .= $count || $sum !== '' ? "" : " GROUP BY property.id";

        if (!$count && $sum === '' && !empty($filter['order'])) {
            $query .= $this->orderByBuilder->build($query, $filter['order'], ['property-vehicles_price' => 'vehiclesPrice']);
        }

        $query .= $count || $sum !== '' ? "" : " LIMIT " . $perPage . " OFFSET " . ($perPage * ($filter['page'] - 1));

        if ($sum === 'summary') {
            $query .= ") s GROUP BY s.groupKey) h) g";
        } elseif ($sum !== '') {
            $query .= ") s";
        }

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('userId', $userId);
        $statement->bindValue('localeId', $localeId);

        foreach ($values as $key => $value) {
            $statement->bindValue('search_' . $key, '%' . $value . '%');
        }

        if (in_array($sum, ['', 'wanted', 'summary'], true) && $filter['owned'] !== null) {
            $statement->bindValue('owned', $filter['owned']);
        }

        $this->bindFilterValues($statement, $filter, ['owned']);

        if ($count) {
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
