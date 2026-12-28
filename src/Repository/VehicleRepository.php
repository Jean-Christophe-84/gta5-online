<?php

namespace App\Repository;

use App\Entity\Vehicle;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<Vehicle>
 */
class VehicleRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, Vehicle::class, $orderByBuilder);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function clearDiscountedPercentages(): void
    {
        $this->getConnection()->executeStatement('UPDATE vehicle SET discounted_percentage = NULL WHERE discounted_percentage IS NOT NULL');
    }

    /**
     * @return array<string, int>
     *
     * @throws DoctrineDBALException
     */
    public function countDeletionWarnings(int $vehicleId): array
    {
        return [
            'deletion_removed_from_users' => (int) $this->getConnection()->fetchOne('SELECT COUNT(*) FROM vehicle_user WHERE vehicle_id = :id AND owned = 1', ['id' => $vehicleId]),
        ];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $vehicleId): void
    {
        $this->deleteRows(
            [
                'DELETE FROM vehicle_locale WHERE vehicle_id = :id',
                'DELETE FROM vehicle_delivery_method WHERE vehicle_id = :id',
                'DELETE FROM vehicle_modification_location WHERE vehicle_id = :id',
                'DELETE FROM vehicle_storage_location WHERE vehicle_id = :id',
                'DELETE FROM vehicle_vehicle WHERE vehicle_two_id = :id',
                'DELETE FROM vehicle_vehicle_acquisition WHERE vehicle_id = :id',
                'DELETE FROM vehicle_vehicle_class WHERE vehicle_id = :id',
                'DELETE FROM vehicle_user WHERE vehicle_id = :id',
                'DELETE FROM vehicle WHERE id = :id',
            ],
            $vehicleId
        );
    }

    /**
     * @return list<array{count: int, names: list<mixed>, type: string}>
     *
     * @throws DoctrineDBALException
     */
    public function findDeletionBlockers(int $vehicleId, int $localeId): array
    {
        return $this->fetchDeletionBlockers(
            [
                'child_vehicles' => 'SELECT vehicle.name FROM vehicle_vehicle INNER JOIN vehicle ON vehicle.id = vehicle_vehicle.vehicle_two_id WHERE vehicle_vehicle.vehicle_one_id = :id ORDER BY vehicle.name',
                'casino_drivers' => 'SELECT DISTINCT heist_casino_driver.name FROM heist_casino_driver_vehicle INNER JOIN heist_casino_driver ON heist_casino_driver.id = heist_casino_driver_vehicle.heist_casino_driver_id WHERE heist_casino_driver_vehicle.vehicle_id = :id ORDER BY heist_casino_driver.name',
            ],
            $vehicleId,
            $localeId
        );
    }

    /**
     * @return array<string, mixed>|false
     *
     * @throws DoctrineDBALException
     */
    public function findNameAndAverage(int $vehicleId): array|false
    {
        return $this->getConnection()->fetchAssociative(
            '
            SELECT vehicle.name,
                (
                    (
                        COALESCE(vehicle.speed, 0) +
                        COALESCE(vehicle.acceleration, 0) +
                        COALESCE(vehicle.braking, 0) +
                        COALESCE(vehicle.handling, 0)
                    ) * 1.0
                ) / (
                    (IF(vehicle.speed IS NOT NULL, 1, 0)) +
                    (IF(vehicle.acceleration IS NOT NULL, 1, 0)) +
                    (IF(vehicle.braking IS NOT NULL, 1, 0)) +
                    (IF(vehicle.handling IS NOT NULL, 1, 0))
                ) AS average
            FROM vehicle
            WHERE vehicle.id = :vehicleId
        ',
            ['vehicleId' => $vehicleId]
        );
    }

    /**
     * @return array<string, mixed>|false
     *
     * @throws DoctrineDBALException
     */
    public function findOneTranslated(int $vehicleId, int $userId, int $localeId): array|false
    {
        $query = "
            SELECT vehicle.id, vehicle.url, vehicle.real_life_vehicle AS realLifeVehicle, vehicle.name, vehicle_manufacturer.id AS vehicleManufacturerId,
                   vehicle_manufacturer.name AS vehicleManufacturerName, vehicle_user.owned, property.id AS propertyId,
                   wanted_property.id AS wantedPropertyId, wanted_property.name AS wantedPropertyName,
                   GROUP_CONCAT(DISTINCT vehicle_one.id ORDER BY vehicle_vehicle.position ASC SEPARATOR '+') AS vehicleOneIds,
                   GROUP_CONCAT(DISTINCT vehicle_one.name ORDER BY vehicle_vehicle.position ASC SEPARATOR '+') AS vehicleOneNames,
                   COALESCE(MAX(vehicle_class.bicycle), 0) AS bicycle,
                   GROUP_CONCAT(DISTINCT vehicle_class.id ORDER BY vehicle_vehicle_class.position ASC SEPARATOR '+') AS vehicleClassIds,
                   GROUP_CONCAT(DISTINCT vehicle_class_locale.name ORDER BY vehicle_vehicle_class.position ASC SEPARATOR '+') AS vehicleClassNames,
                   vehicle_drivetrain.id AS vehicleDrivetrainId, title_update.id AS titleUpdateId, vehicle.price, vehicle.discounted_price AS discountedPrice,
                   vehicle.discounted_percentage AS discountedPercentage, vehicle.top_speed_kilometers AS topSpeedKilometers, vehicle.top_speed_miles AS topSpeedMiles,
                   vehicle.seats, vehicle.weight, vehicle.gears, vehicle.top_speed_kilometers_maximum AS topSpeedKilometersMaximum,
                   vehicle.top_speed_miles_maximum AS topSpeedMilesMaximum, vehicle.speed, vehicle.acceleration, vehicle.braking,
                   vehicle.handling, GROUP_CONCAT(DISTINCT vehicle_acquisition.id ORDER BY vehicle_vehicle_acquisition.position ASC SEPARATOR '+') AS vehicleAcquisitionIds,
                   GROUP_CONCAT(DISTINCT vehicle_acquisition_locale.name ORDER BY vehicle_vehicle_acquisition.position ASC SEPARATOR '+') AS vehicleAcquisitionNames,
                   GROUP_CONCAT(DISTINCT storage_location.id ORDER BY vehicle_storage_location.position ASC SEPARATOR '+') AS storageLocationIds,
                   GROUP_CONCAT(DISTINCT storage_location_locale.name ORDER BY vehicle_storage_location.position ASC SEPARATOR '+') AS storageLocationNames,
                   GROUP_CONCAT(DISTINCT delivery_method.id ORDER BY vehicle_delivery_method.position ASC SEPARATOR '+') AS deliveryMethodIds,
                   GROUP_CONCAT(DISTINCT delivery_method_locale.name ORDER BY vehicle_delivery_method.position ASC SEPARATOR '+') AS deliveryMethodNames,
                   GROUP_CONCAT(DISTINCT modification_location.id ORDER BY vehicle_modification_location.position ASC SEPARATOR '+') AS modificationLocationIds,
                   GROUP_CONCAT(DISTINCT modification_location_locale.name ORDER BY vehicle_modification_location.position ASC SEPARATOR '+') AS modificationLocationNames,
                   vehicle.optimized, vehicle_locale.comment, vehicle_locale.unlock_vehicle AS unlockVehicle, vehicle.evolution
            FROM vehicle
            LEFT JOIN vehicle_locale ON vehicle_locale.vehicle_id = vehicle.id AND vehicle_locale.locale_id = :localeId
            LEFT JOIN vehicle_user ON vehicle.id = vehicle_user.vehicle_id AND vehicle_user.user_id = :userId
            LEFT JOIN property ON property.id = vehicle_user.property_id
            LEFT JOIN property wanted_property ON wanted_property.id = vehicle_user.wanted_property_id
            LEFT JOIN property_type ON property_type.id = property.property_type_id
            LEFT JOIN vehicle_manufacturer ON vehicle_manufacturer.id = vehicle.vehicle_manufacturer_id
            LEFT JOIN vehicle_vehicle ON vehicle_vehicle.vehicle_two_id = vehicle.id
            LEFT JOIN vehicle vehicle_one ON vehicle_one.id = vehicle_vehicle.vehicle_one_id
            LEFT JOIN vehicle_vehicle_class ON vehicle_vehicle_class.vehicle_id = vehicle.id
            LEFT JOIN vehicle_class ON vehicle_class.id = vehicle_vehicle_class.vehicle_class_id
            LEFT JOIN vehicle_class_locale ON vehicle_class_locale.vehicle_class_id = vehicle_class.id AND vehicle_class_locale.locale_id = :localeId
            LEFT JOIN vehicle_drivetrain ON vehicle_drivetrain.id = vehicle.vehicle_drivetrain_id
            LEFT JOIN title_update ON title_update.id = vehicle.title_update_id
            LEFT JOIN vehicle_vehicle_acquisition ON vehicle_vehicle_acquisition.vehicle_id = vehicle.id
            LEFT JOIN vehicle_acquisition ON vehicle_acquisition.id = vehicle_vehicle_acquisition.vehicle_acquisition_id
            LEFT JOIN vehicle_acquisition_locale
                ON vehicle_acquisition_locale.vehicle_acquisition_id = vehicle_acquisition.id AND vehicle_acquisition_locale.locale_id = :localeId
            LEFT JOIN vehicle_storage_location ON vehicle_storage_location.vehicle_id = vehicle.id
            LEFT JOIN storage_location ON storage_location.id = vehicle_storage_location.storage_location_id
            LEFT JOIN storage_location_locale
                ON storage_location_locale.storage_location_id = storage_location.id AND storage_location_locale.locale_id = :localeId
            LEFT JOIN vehicle_delivery_method ON vehicle_delivery_method.vehicle_id = vehicle.id
            LEFT JOIN delivery_method ON delivery_method.id = vehicle_delivery_method.delivery_method_id
            LEFT JOIN delivery_method_locale
                ON delivery_method_locale.delivery_method_id = delivery_method.id AND delivery_method_locale.locale_id = :localeId
            LEFT JOIN vehicle_modification_location ON vehicle_modification_location.vehicle_id = vehicle.id
            LEFT JOIN modification_location ON modification_location.id = vehicle_modification_location.modification_location_id
            LEFT JOIN modification_location_locale
                ON modification_location_locale.modification_location_id = modification_location.id AND modification_location_locale.locale_id = :localeId
            WHERE vehicle.id = :vehicleId
            GROUP BY vehicle.id
        ";

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('userId', $userId);
        $statement->bindValue('localeId', $localeId);
        $statement->bindValue('vehicleId', $vehicleId);

        return $statement->executeQuery()->fetchAssociative();
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findOwnedProperties(int $userId, int $localeId): array
    {
        $query = "
            SELECT property.id, property.name, COALESCE(property.capacity_vehicles, 0) AS capacityVehicles,
                   COALESCE(property.capacity_bicycles, 0) AS capacityBicycles, property.property_type_id AS propertyTypeId,
                   COUNT(DISTINCT CASE WHEN vehicle_class.bicycle = 0 THEN vehicle.id END) AS numberVehiclesNotBicycles,
                   COUNT(DISTINCT CASE WHEN vehicle_class.bicycle = 1 THEN vehicle.id END) AS numberVehiclesBicycles, COUNT(DISTINCT vehicle.id) AS numberVehicles,
                   GROUP_CONCAT(DISTINCT property_two.id ORDER BY property_two.id ASC SEPARATOR '+') AS propertyTwoIds,
                   GROUP_CONCAT(DISTINCT property_type_storage_location.storage_location_id ORDER BY property_type_storage_location.storage_location_id ASC SEPARATOR ',') AS storageLocationIds
            FROM property
            LEFT JOIN property_user ON property.id = property_user.property_id AND property_user.user_id = :userId
            LEFT JOIN vehicle_user ON vehicle_user.property_id = property.id AND vehicle_user.user_id = :userId
            LEFT JOIN vehicle ON vehicle_user.vehicle_id = vehicle.id
            LEFT JOIN vehicle_vehicle_class ON vehicle_vehicle_class.vehicle_id = vehicle.id
            LEFT JOIN vehicle_class ON vehicle_class.id = vehicle_vehicle_class.vehicle_class_id
            LEFT JOIN vehicle_class_locale ON vehicle_class_locale.vehicle_class_id = vehicle_class.id AND vehicle_class_locale.locale_id = :localeId
            LEFT JOIN property_type ON property_type.id = property.property_type_id
            LEFT JOIN property_type_storage_location ON property_type_storage_location.property_type_id = property_type.id
            LEFT JOIN property_property ON property_property.property_one_id = property.id
            LEFT JOIN property property_two ON property_two.id = property_property.property_two_id
            WHERE property_user.owned = 1 AND property.id NOT IN (SELECT DISTINCT(property_property.property_two_id) FROM property_property)
            GROUP BY property.id
            ORDER BY property.name
        ";

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('userId', $userId);
        $statement->bindValue('localeId', $localeId);

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @throws DoctrineDBALException
     */
    public function findPath(int $vehicleId): ?string
    {
        return $this->getConnection()->fetchOne('SELECT path FROM vehicle WHERE id = :id', ['id' => $vehicleId]) ?: null;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws DoctrineDBALException
     */
    public function findPlaces(int $userId): array
    {
        $query = '
            SELECT COALESCE(SUM(property.capacity_vehicles), 0) AS placesCapacity,
                   (
                       SELECT COUNT(DISTINCT stored_vehicle_user.vehicle_id)
                       FROM vehicle_user stored_vehicle_user
                       INNER JOIN property_user stored_property_user
                           ON stored_property_user.property_id = stored_vehicle_user.property_id AND stored_property_user.user_id = :userId
                           AND stored_property_user.owned = 1
                       WHERE stored_vehicle_user.user_id = :userId AND stored_vehicle_user.owned = 1
                       AND NOT EXISTS (
                           SELECT 1 FROM vehicle_vehicle_class bicycle
                           INNER JOIN vehicle_class bicycle_class ON bicycle_class.id = bicycle.vehicle_class_id
                           WHERE bicycle.vehicle_id = stored_vehicle_user.vehicle_id AND bicycle_class.bicycle = 1
                       )
                   ) AS placesStored
            FROM property
            INNER JOIN property_user ON property_user.property_id = property.id AND property_user.user_id = :userId AND property_user.owned = 1
        ';

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('userId', $userId);

        return $statement->executeQuery()->fetchAssociative();
    }

    /**
     * @return list<mixed>
     *
     * @throws DoctrineDBALException
     */
    public function findUrls(): array
    {
        $query = 'SELECT vehicle.url FROM vehicle WHERE vehicle.url IS NOT NULL';

        $statement = $this->getConnection()->prepare($query);

        return $statement->executeQuery()->fetchFirstColumn();
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findWantedProperties(int $userId, int $localeId): array
    {
        $query = "
            SELECT property.id, property.name, COALESCE(property.capacity_vehicles, 0) AS capacityVehicles,
                   COALESCE(property.capacity_bicycles, 0) AS capacityBicycles, property.property_type_id AS propertyTypeId,
                   COUNT(DISTINCT CASE WHEN vehicle_class.bicycle = 0 THEN vehicle.id END) AS numberVehiclesNotBicycles,
                   COUNT(DISTINCT CASE WHEN vehicle_class.bicycle = 1 THEN vehicle.id END) AS numberVehiclesBicycles, COUNT(DISTINCT vehicle.id) AS numberVehicles,
                   GROUP_CONCAT(DISTINCT property_two.id ORDER BY property_two.id ASC SEPARATOR '+') AS propertyTwoIds,
                   GROUP_CONCAT(DISTINCT property_type_storage_location.storage_location_id ORDER BY property_type_storage_location.storage_location_id ASC SEPARATOR ',') AS storageLocationIds
            FROM property
            LEFT JOIN property_user ON property.id = property_user.property_id AND property_user.user_id = :userId
            LEFT JOIN vehicle_user ON vehicle_user.wanted_property_id = property.id AND vehicle_user.user_id = :userId
            LEFT JOIN vehicle ON vehicle_user.vehicle_id = vehicle.id
            LEFT JOIN vehicle_vehicle_class ON vehicle_vehicle_class.vehicle_id = vehicle.id
            LEFT JOIN vehicle_class ON vehicle_class.id = vehicle_vehicle_class.vehicle_class_id
            LEFT JOIN vehicle_class_locale ON vehicle_class_locale.vehicle_class_id = vehicle_class.id AND vehicle_class_locale.locale_id = :localeId
            LEFT JOIN property_type ON property_type.id = property.property_type_id
            LEFT JOIN property_type_storage_location ON property_type_storage_location.property_type_id = property_type.id
            LEFT JOIN property_property ON property_property.property_one_id = property.id
            LEFT JOIN property property_two ON property_two.id = property_property.property_two_id
            WHERE property_user.wanted = 1 AND property.id NOT IN (SELECT DISTINCT(property_property.property_two_id) FROM property_property)
            GROUP BY property.id
            ORDER BY property.name
        ";

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('userId', $userId);
        $statement->bindValue('localeId', $localeId);

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @throws DoctrineDBALException
     */
    public function insertMissingUserRows(int $userId): void
    {
        $this->getConnection()->executeStatement(
            '
                INSERT INTO vehicle_user (user_id, vehicle_id, created_at, created_by_id, updated_at, updated_by_id)
                SELECT :userId, vehicle.id, :createdAt, :userId, :createdAt, :userId FROM vehicle
                WHERE NOT EXISTS (SELECT 1 FROM vehicle_user WHERE user_id = :userId AND vehicle_id = vehicle.id)
            ',
            ['createdAt' => date('Y-m-d H:i:s'), 'userId' => $userId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function releaseLinkedEvolutions(int $vehicleId, int $userId): void
    {
        $query = '
            UPDATE vehicle_user
            SET vehicle_user.owned = 0, vehicle_user.property_id = NULL, vehicle_user.updated_at = :updatedAt, vehicle_user.updated_by_id = :userId
            WHERE vehicle_user.user_id = :userId
            AND vehicle_user.vehicle_id IN (
                SELECT vehicle_vehicle.vehicle_one_id
                FROM vehicle_vehicle
                INNER JOIN vehicle evolution ON evolution.id = vehicle_vehicle.vehicle_two_id AND evolution.evolution = 1
                WHERE vehicle_vehicle.vehicle_two_id = :vehicleId
                UNION
                SELECT vehicle_vehicle.vehicle_two_id
                FROM vehicle_vehicle
                INNER JOIN vehicle evolution ON evolution.id = vehicle_vehicle.vehicle_two_id AND evolution.evolution = 1
                WHERE vehicle_vehicle.vehicle_one_id = :vehicleId
            )
        ';

        $this->getConnection()->executeStatement(
            $query, ['updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId, 'vehicleId' => $vehicleId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateOwnership(int $vehicleId, int $userId, bool $owned, ?int $propertyId, ?int $wantedPropertyId): void
    {
        $query = '
            UPDATE vehicle
            LEFT JOIN vehicle_user ON vehicle.id = vehicle_user.vehicle_id AND vehicle_user.user_id = :userId
            SET vehicle_user.owned = :owned, vehicle_user.updated_at = :updatedAt, vehicle_user.updated_by_id = :userId,
                vehicle_user.wanted_property_id = :wantedPropertyId
        ';
        $parameters = [
            'owned' => (int) $owned,
            'updatedAt' => date('Y-m-d H:i:s'),
            'userId' => $userId,
            'vehicleId' => $vehicleId,
            'wantedPropertyId' => $wantedPropertyId,
        ];

        if (!$owned) {
            $query .= ', vehicle_user.property_id = NULL';
        } elseif (null !== $propertyId) {
            $query .= ', vehicle_user.property_id = :propertyId';
            $parameters['propertyId'] = $propertyId;
        }

        $this->getConnection()->executeStatement($query.' WHERE vehicle.id = :vehicleId', $parameters);
    }
}
