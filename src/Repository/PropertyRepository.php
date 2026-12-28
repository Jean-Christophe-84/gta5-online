<?php

namespace App\Repository;

use App\Entity\Property;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<Property>
 */
class PropertyRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, Property::class, $orderByBuilder);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function clearDiscountedPercentages(): void
    {
        $this->getConnection()->executeStatement('UPDATE property SET discounted_percentage = NULL WHERE discounted_percentage IS NOT NULL');
    }

    /**
     * @return array<string, int>
     *
     * @throws DoctrineDBALException
     */
    public function countDeletionWarnings(int $propertyId): array
    {
        return [
            'deletion_removed_from_users' => (int) $this->getConnection()->fetchOne('SELECT COUNT(*) FROM property_user WHERE property_id = :id AND (owned = 1 OR wanted = 1)', ['id' => $propertyId]),
            'deletion_vehicles_taken_out' => (int) $this->getConnection()->fetchOne('SELECT COUNT(*) FROM vehicle_user WHERE property_id = :id OR wanted_property_id = :id', ['id' => $propertyId]),
        ];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $propertyId): void
    {
        $this->deleteRows(
            [
                'DELETE FROM property_locale WHERE property_id = :id',
                'DELETE FROM property_property WHERE property_one_id = :id',
                'DELETE FROM property_property_acquisition WHERE property_id = :id',
                'DELETE FROM property_user WHERE property_id = :id',
                'UPDATE vehicle_user SET property_id = NULL WHERE property_id = :id',
                'UPDATE vehicle_user SET wanted_property_id = NULL WHERE wanted_property_id = :id',
                'DELETE FROM property WHERE id = :id',
            ],
            $propertyId
        );
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findBusinessMaximums(?int $propertyId, int $userId, int $localeId): array
    {
        return $this->getConnection()->fetchAllAssociative(
            '
            SELECT business.id, business.property_type_id AS propertyTypeId, business.maximum_number AS maximumNumber, business_locale.name AS businessName,
                   COUNT(DISTINCT IF(property_user.owned = 1, property.id, NULL)) AS owned,
                   COUNT(DISTINCT IF(property_user.wanted = 1, property.id, NULL)) AS wanted
            FROM business
            LEFT JOIN business_locale ON business_locale.business_id = business.id AND business_locale.locale_id = :localeId
            LEFT JOIN property ON property.business_id = business.id AND property.id <> :propertyId
                AND property.id NOT IN (SELECT property_property.property_two_id FROM property_property)
            LEFT JOIN property_user ON property_user.property_id = property.id AND property_user.user_id = :userId
            GROUP BY business.id
            ORDER BY business_locale.name
        ',
            ['localeId' => $localeId, 'propertyId' => $propertyId ?? 0, 'userId' => $userId]
        );
    }

    /**
     * @param array<int|string> $propertyIds
     *
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findByIds(array $propertyIds, int $userId, int $localeId): array
    {
        if ([] === $propertyIds) {
            return [];
        }

        return $this->getConnection()->executeQuery(
            "
            SELECT property.id, property.name, property.property_type_id AS propertyTypeId, business.id AS businessId, business_locale.name AS businessName,
                   COUNT(DISTINCT CASE WHEN vehicle_class.bicycle = 0 THEN vehicle.id END) AS numberVehiclesNotBicycles,
                   COUNT(DISTINCT CASE WHEN vehicle_class.bicycle = 1 THEN vehicle.id END) AS numberVehiclesBicycles, property_user.owned,
                   property_user.wanted, property_type.id AS propertyTypeId, property_type_locale.name AS propertyTypeName,
                   property_area.id AS propertyAreaId, property_area.name AS propertyAreaName, property_location.id AS propertyLocationId,
                   property_location.name AS propertyLocationName, title_update.id AS titleUpdateId, title_update.name AS titleUpdateName, property.price,
                   property.discounted_price AS discountedPrice, property.discounted_percentage AS discountedPercentage, property.url,
                   COALESCE(property.capacity_vehicles, 0) AS capacityVehicles, COALESCE(property.capacity_bicycles, 0) AS capacityBicycles,
                   business.maximum_number AS businessMaximumNumber,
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
                   GROUP_CONCAT(DISTINCT property_acquisition.id ORDER BY property_property_acquisition.position ASC SEPARATOR '+') AS propertyAcquisitionIds,
                   GROUP_CONCAT(DISTINCT property_acquisition_locale.name ORDER BY property_property_acquisition.position ASC SEPARATOR '+') AS propertyAcquisitionNames,
                   GROUP_CONCAT(DISTINCT property_two.id ORDER BY property_property.position ASC SEPARATOR '+') AS propertyTwoIds,
                   GROUP_CONCAT(DISTINCT property_type_storage_location.storage_location_id ORDER BY property_type_storage_location.storage_location_id ASC SEPARATOR ',') AS storageLocationIds,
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
                   ) AS vehicleNames,
                   property_locale.comment
            FROM property
            LEFT JOIN property_locale ON property_locale.property_id = property.id AND property_locale.locale_id = :localeId
            LEFT JOIN property_user ON property.id = property_user.property_id AND property_user.user_id = :userId
            LEFT JOIN vehicle_user ON vehicle_user.property_id = property.id AND vehicle_user.user_id = :userId
            LEFT JOIN vehicle ON vehicle_user.vehicle_id = vehicle.id
            LEFT JOIN vehicle_vehicle_class ON vehicle_vehicle_class.vehicle_id = vehicle.id
            LEFT JOIN vehicle_class ON vehicle_class.id = vehicle_vehicle_class.vehicle_class_id
            LEFT JOIN vehicle_class_locale ON vehicle_class_locale.vehicle_class_id = vehicle_class.id AND vehicle_class_locale.locale_id = :localeId
            LEFT JOIN vehicle_manufacturer ON vehicle_manufacturer.id = vehicle.vehicle_manufacturer_id
            LEFT JOIN property_type ON property_type.id = property.property_type_id
            LEFT JOIN property_type_locale ON property_type_locale.property_type_id = property_type.id AND property_type_locale.locale_id = :localeId
            LEFT JOIN business ON business.id = property.business_id
            LEFT JOIN business_locale ON business_locale.business_id = business.id AND business_locale.locale_id = :localeId
            LEFT JOIN property_type_storage_location ON property_type_storage_location.property_type_id = property_type.id
            LEFT JOIN property_area ON property_area.id = property.property_area_id
            LEFT JOIN property_location ON property_location.id = property.property_location_id
            LEFT JOIN title_update ON title_update.id = property.title_update_id
            LEFT JOIN property_property_acquisition ON property_property_acquisition.property_id = property.id
            LEFT JOIN property_acquisition ON property_acquisition.id = property_property_acquisition.property_acquisition_id
            LEFT JOIN property_acquisition_locale ON property_acquisition_locale.property_acquisition_id = property_acquisition.id AND property_acquisition_locale.locale_id = :localeId
            LEFT JOIN property_property ON property_property.property_one_id = property.id
            LEFT JOIN property property_two ON property_two.id = property_property.property_two_id
            WHERE property.id IN (:propertyIds)
            GROUP BY property.id
        ",
            [
                'localeId' => $localeId,
                'propertyIds' => array_map(intval(...), $propertyIds),
                'userId' => $userId,
            ],
            ['propertyIds' => ArrayParameterType::INTEGER]
        )->fetchAllAssociative();
    }

    /**
     * @return list<array{count: int, names: list<mixed>, type: string}>
     *
     * @throws DoctrineDBALException
     */
    public function findDeletionBlockers(int $propertyId, int $localeId): array
    {
        return $this->fetchDeletionBlockers(
            [
                'parent_properties' => 'SELECT property.name FROM property_property INNER JOIN property ON property.id = property_property.property_one_id WHERE property_property.property_two_id = :id ORDER BY property.name',
            ],
            $propertyId,
            $localeId
        );
    }

    /**
     * @return array<string, mixed>|false
     *
     * @throws DoctrineDBALException
     */
    public function findParentProperties(int $propertyId, int $userId): array|false
    {
        return $this->getConnection()->fetchAssociative(
            "
                SELECT GROUP_CONCAT(property.name ORDER BY property.name SEPARATOR ', ') AS names, MAX(COALESCE(property_user.owned, 0)) AS owned
                FROM property_property
                INNER JOIN property ON property.id = property_property.property_one_id
                LEFT JOIN property_user ON property_user.property_id = property.id AND property_user.user_id = :userId
                WHERE property_property.property_two_id = :propertyId
            ",
            ['propertyId' => $propertyId, 'userId' => $userId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function findPath(int $propertyId): ?string
    {
        return $this->getConnection()->fetchOne('SELECT path FROM property WHERE id = :id', ['id' => $propertyId]) ?: null;
    }

    /**
     * @return list<mixed>
     *
     * @throws DoctrineDBALException
     */
    public function findUrls(): array
    {
        $query = 'SELECT property.url FROM property WHERE property.url IS NOT NULL';

        $statement = $this->getConnection()->prepare($query);

        return $statement->executeQuery()->fetchFirstColumn();
    }

    /**
     * @return array<string, mixed>|int
     *
     * @throws DoctrineDBALException
     */
    public function findWantedProperty(int $propertyId, int $userId, int $localeId): array|int
    {
        $query = "
            SELECT property.id, property.name, property.property_type_id AS propertyTypeId, business_locale.name AS businessName,
                   COUNT(DISTINCT CASE WHEN vehicle_class.bicycle = 0 THEN vehicle.id END) AS numberVehiclesNotBicycles,
                   COUNT(DISTINCT CASE WHEN vehicle_class.bicycle = 1 THEN vehicle.id END) AS numberVehiclesBicycles, property_user.owned,
                   property_user.wanted, property_type.id AS propertyTypeId, property_type_locale.name AS propertyTypeName,
                   property_area.id AS propertyAreaId, property_area.name AS propertyAreaName, property_location.id AS propertyLocationId,
                   property_location.name AS propertyLocationName, title_update.id AS titleUpdateId, title_update.name AS titleUpdateName, property.price,
                   property.discounted_price AS discountedPrice, property.discounted_percentage AS discountedPercentage,
                   COALESCE(property.capacity_vehicles, 0) AS capacityVehicles, COALESCE(property.capacity_bicycles, 0) AS capacityBicycles,
                   GROUP_CONCAT(DISTINCT property_acquisition.id ORDER BY property_property_acquisition.position ASC SEPARATOR '+') AS propertyAcquisitionIds,
                   GROUP_CONCAT(DISTINCT property_acquisition_locale.name ORDER BY property_property_acquisition.position ASC SEPARATOR '+') AS propertyAcquisitionNames,
                   GROUP_CONCAT(DISTINCT property_two.id ORDER BY property_property.position ASC SEPARATOR '+') AS propertyTwoIds,
                   GROUP_CONCAT(DISTINCT property_type_storage_location.storage_location_id ORDER BY property_type_storage_location.storage_location_id ASC SEPARATOR ',') AS storageLocationIds,
                   GROUP_CONCAT(
                       DISTINCT vehicle.name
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
                   ) AS vehicleNames,
                   property_locale.comment
            FROM property
            LEFT JOIN property_locale ON property_locale.property_id = property.id AND property_locale.locale_id = :localeId
            LEFT JOIN property_user ON property.id = property_user.property_id AND property_user.user_id = :userId
            LEFT JOIN vehicle_user ON vehicle_user.wanted_property_id = property.id AND vehicle_user.user_id = :userId
            LEFT JOIN vehicle ON vehicle_user.vehicle_id = vehicle.id
            LEFT JOIN vehicle_vehicle_class ON vehicle_vehicle_class.vehicle_id = vehicle.id
            LEFT JOIN vehicle_class ON vehicle_class.id = vehicle_vehicle_class.vehicle_class_id
            LEFT JOIN vehicle_class_locale ON vehicle_class_locale.vehicle_class_id = vehicle_class.id AND vehicle_class_locale.locale_id = :localeId
            LEFT JOIN property_type ON property_type.id = property.property_type_id
            LEFT JOIN property_type_locale ON property_type_locale.property_type_id = property_type.id AND property_type_locale.locale_id = :localeId
            LEFT JOIN business ON business.id = property.business_id
            LEFT JOIN business_locale ON business_locale.business_id = business.id AND business_locale.locale_id = :localeId
            LEFT JOIN property_type_storage_location ON property_type_storage_location.property_type_id = property_type.id
            LEFT JOIN property_area ON property_area.id = property.property_area_id
            LEFT JOIN property_location ON property_location.id = property.property_location_id
            LEFT JOIN title_update ON title_update.id = property.title_update_id
            LEFT JOIN property_property_acquisition ON property_property_acquisition.property_id = property.id
            LEFT JOIN property_acquisition ON property_acquisition.id = property_property_acquisition.property_acquisition_id
            LEFT JOIN property_acquisition_locale ON property_acquisition_locale.property_acquisition_id = property_acquisition.id AND property_acquisition_locale.locale_id = :localeId
            LEFT JOIN property_property ON property_property.property_one_id = property.id
            LEFT JOIN property property_two ON property_two.id = property_property.property_two_id
            WHERE property.id = :propertyId
            GROUP BY property.id
        ";

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('userId', $userId);
        $statement->bindValue('localeId', $localeId);
        $statement->bindValue('propertyId', $propertyId);

        return $statement->executeQuery()->fetchAssociative();
    }

    /**
     * @throws DoctrineDBALException
     */
    public function insertMissingUserRows(int $userId): void
    {
        $this->getConnection()->executeStatement(
            '
                INSERT INTO property_user (user_id, property_id, created_at, created_by_id, updated_at, updated_by_id)
                SELECT :userId, property.id, :createdAt, :userId, :createdAt, :userId FROM property
                WHERE NOT EXISTS (SELECT 1 FROM property_user WHERE user_id = :userId AND property_id = property.id)
            ',
            ['createdAt' => date('Y-m-d H:i:s'), 'userId' => $userId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function isPropertyTwo(int $propertyId): bool
    {
        return (bool) $this->getConnection()->fetchOne('SELECT 1 FROM property_property WHERE property_two_id = :propertyId LIMIT 1', ['propertyId' => $propertyId]);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function releaseSubproperties(int $propertyId, int $userId): void
    {
        $this->getConnection()->executeStatement(
            '
                UPDATE property
                LEFT JOIN property_user ON property.id = property_user.property_id AND property_user.user_id = :userId
                SET property_user.owned = :owned, property_user.updated_at = :updatedAt, property_user.updated_by_id = :userId
                WHERE property.id IN (SELECT property_property.property_two_id FROM property_property WHERE property_property.property_one_id = :propertyId)
                AND property.id NOT IN (
                    SELECT owned_parent.id
                    FROM (
                        SELECT parent_property_property.property_two_id AS id
                        FROM property_property parent_property_property
                        INNER JOIN property_user parent_property_user
                            ON parent_property_user.property_id = parent_property_property.property_one_id AND parent_property_user.user_id = :userId
                            AND parent_property_user.owned = 1
                    ) AS owned_parent
                )
            ',
            ['owned' => 0, 'propertyId' => $propertyId, 'updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateOwnership(int $propertyId, int $userId, bool $owned, bool $wanted): void
    {
        $this->getConnection()->executeStatement(
            '
                UPDATE property
                LEFT JOIN property_user ON property.id = property_user.property_id AND property_user.user_id = :userId
                SET property_user.owned = :owned, property_user.wanted = :wanted, property_user.updated_at = :updatedAt, property_user.updated_by_id = :userId
                WHERE property.id = :propertyId
            ',
            ['owned' => (int) $owned, 'propertyId' => $propertyId, 'updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId, 'wanted' => (int) $wanted]
        );
    }
}
