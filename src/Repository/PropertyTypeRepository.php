<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropertyType;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<PropertyType>
 */
class PropertyTypeRepository extends AbstractReferenceRepository
{
    protected const string TABLE = 'property_type';

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, PropertyType::class, $orderByBuilder);
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws DoctrineDBALException
     */
    public function countList(array $filter, int $localeId): int
    {
        return (int) $this->fetchList($filter, $localeId, 0, true);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $propertyTypeId): void
    {
        $this->deleteRows(
            [
                'DELETE FROM property_type_locale WHERE property_type_id = :id',
                'DELETE FROM property_type_storage_location WHERE property_type_id = :id',
                'DELETE FROM property_type WHERE id = :id',
            ],
            $propertyTypeId
        );
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>|int
     *
     * @throws DoctrineDBALException
     */
    public function findFilterStorageLocations(array $filter, int $localeId): array|int
    {
        $values = $filter['search'] ? explode(' ', $filter['search']) : [];

        $query = '
            SELECT storage_location_locale.name, storage_location.id, COUNT(property_type.id) AS numberPropertyTypes
            FROM property_type
            LEFT JOIN property_type_locale ON property_type_locale.property_type_id = property_type.id AND property_type_locale.locale_id = :localeId
            LEFT JOIN property_type_storage_location ON property_type_storage_location.property_type_id = property_type.id
            LEFT JOIN storage_location ON storage_location.id = property_type_storage_location.storage_location_id
            LEFT JOIN storage_location_locale ON storage_location_locale.storage_location_id = storage_location.id
                AND storage_location_locale.locale_id = :localeId
            WHERE storage_location.id IS NOT NULL
        ';

        foreach ($values as $key => $value) {
            $query .= ' AND property_type_locale.name LIKE :search_'.$key;
        }

        $query .= ' GROUP BY storage_location.id ORDER BY storage_location_locale.name';

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('localeId', $localeId);

        foreach ($values as $key => $value) {
            $statement->bindValue('search_'.$key, '%'.$value.'%');
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws DoctrineDBALException
     */
    public function findList(array $filter, int $localeId, int $perPage): array
    {
        return $this->fetchList($filter, $localeId, $perPage, false);
    }

    /**
     * @return array<string, mixed>|false
     *
     * @throws DoctrineDBALException
     */
    public function findOne(int $propertyTypeId, int $localeId): array|false
    {
        $query = "
            SELECT property_type.id, property_type_locale.name,
                   GROUP_CONCAT(DISTINCT storage_location.id ORDER BY storage_location_locale.name ASC SEPARATOR '+') AS storageLocationIds
            FROM property_type
            LEFT JOIN property_type_locale ON property_type_locale.property_type_id = property_type.id AND property_type_locale.locale_id = :localeId
            LEFT JOIN property_type_storage_location ON property_type_storage_location.property_type_id = property_type.id
            LEFT JOIN storage_location ON storage_location.id = property_type_storage_location.storage_location_id
            LEFT JOIN storage_location_locale ON storage_location_locale.storage_location_id = storage_location.id
                AND storage_location_locale.locale_id = :localeId
            WHERE property_type.id = :propertyTypeId
            GROUP BY property_type.id
        ";

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('localeId', $localeId);
        $statement->bindValue('propertyTypeId', $propertyTypeId);

        return $statement->executeQuery()->fetchAssociative();
    }

    protected function getDeletionBlockerQueries(): array
    {
        return [
            'businesses' => 'SELECT COALESCE(business_locale.name, business.id) FROM business LEFT JOIN business_locale ON business_locale.business_id = business.id AND business_locale.locale_id = :localeId WHERE business.property_type_id = :id ORDER BY 1',
            'properties' => 'SELECT property.name FROM property WHERE property.property_type_id = :id ORDER BY property.name',
        ];
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>|array<string, mixed>|int
     *
     * @throws DoctrineDBALException
     */
    private function fetchList(array $filter, int $localeId, int $perPage, bool $count): array|int
    {
        $values = $filter['search'] ? explode(' ', $filter['search']) : [];
        $hasValues = false;

        if ($count) {
            $query = 'SELECT COUNT(DISTINCT property_type.id) AS count';
        } else {
            $query = "
                SELECT property_type.id, property_type_locale.name,
                       GROUP_CONCAT(DISTINCT storage_location_locale.name ORDER BY storage_location_locale.name ASC SEPARATOR '+') AS storageLocationNames
            ";
        }

        $query .= '
            FROM property_type
            LEFT JOIN property_type_locale ON property_type_locale.property_type_id = property_type.id AND property_type_locale.locale_id = :localeId
            LEFT JOIN property_type_storage_location ON property_type_storage_location.property_type_id = property_type.id
            LEFT JOIN storage_location ON storage_location.id = property_type_storage_location.storage_location_id
            LEFT JOIN storage_location_locale ON storage_location_locale.storage_location_id = storage_location.id
                AND storage_location_locale.locale_id = :localeId
            WHERE property_type.id IN (
                SELECT DISTINCT property_type_search.id
                FROM property_type AS property_type_search
            LEFT JOIN property_type_locale property_type_locale_search
                    ON property_type_locale_search.property_type_id = property_type_search.id AND property_type_locale_search.locale_id = :localeId
                LEFT JOIN property_type_storage_location property_type_storage_location_search
                    ON property_type_storage_location_search.property_type_id = property_type_search.id
                LEFT JOIN storage_location storage_location_search ON storage_location_search.id = property_type_storage_location_search.storage_location_id
                LEFT JOIN storage_location_locale storage_location_search_locale
                    ON storage_location_search_locale.storage_location_id = storage_location_search.id AND storage_location_search_locale.locale_id = :localeId
        ';

        if ([] !== $values) {
            foreach ($values as $key => $value) {
                if ($key) {
                    $query .= ' AND (property_type_locale_search.name LIKE :search_'.$key.' OR storage_location_search_locale.name LIKE :search_'.$key.')';
                } else {
                    $query .= ' WHERE (property_type_locale_search.name LIKE :search_'.$key.' OR storage_location_search_locale.name LIKE :search_'.$key.')';
                }
            }

            $hasValues = true;
        }

        if (!empty($filter['storageLocationIds'])) {
            foreach ($filter['storageLocationIds'] as $key => $storageLocationId) {
                if ($key) {
                    $query .= ' OR property_type_storage_location_search.storage_location_id = :storageLocationId_'.$key;
                } else {
                    if ($hasValues) {
                        $query .= ' AND (property_type_storage_location_search.storage_location_id = :storageLocationId_'.$key;
                    } else {
                        $query .= ' WHERE (property_type_storage_location_search.storage_location_id = :storageLocationId_'.$key;
                    }
                }
            }

            $query .= ')';
        }

        $query .= $count ? ')' : ') GROUP BY property_type.id';

        if (!$count && !empty($filter['order'])) {
            $query .= $this->orderByBuilder->build($query, $filter['order']);
        }

        $query .= $count ? '' : ' LIMIT '.$perPage.' OFFSET '.($perPage * ($filter['page'] - 1));

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('localeId', $localeId);

        foreach ($values as $key => $value) {
            $statement->bindValue('search_'.$key, '%'.$value.'%');
        }

        if (!empty($filter['storageLocationIds'])) {
            foreach ($filter['storageLocationIds'] as $key => $storageLocationId) {
                $statement->bindValue('storageLocationId_'.$key, $storageLocationId);
            }
        }

        if ($count) {
            return $statement->executeQuery()->fetchAssociative()['count'] ?? 0;
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }
}
