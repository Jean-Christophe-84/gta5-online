<?php

declare(strict_types=1);

namespace App\Repository;

use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\DBAL\Result;

/**
 * @template T of object
 * @extends AbstractRepository<T>
 */
abstract class AbstractReferenceRepository extends AbstractRepository
{
    /** @var list<string> */
    protected const array COLUMNS = [];

    /** @var list<string> */
    protected const array SEARCH_COLUMNS = [];

    protected const string TABLE = '';

    protected const bool TRANSLATED = true;

    protected const bool TRANSLATION_REQUIRED = false;

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function countList(array $filter, int $localeId): int
    {
        return (int)($this->executeList($filter, $localeId, true)->fetchAssociative()['count'] ?? 0);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $id): void
    {
        $queries = static::TRANSLATED ? ['DELETE FROM ' . static::TABLE . '_locale WHERE ' . static::TABLE . '_id = :id'] : [];

        $this->deleteRows([...$queries, 'DELETE FROM ' . static::TABLE . ' WHERE id = :id'], $id);
    }

    /**
     * @return list<array{count: int, names: list<mixed>, type: string}>
     * @throws DoctrineDBALException
     */
    public function findDeletionBlockers(int $id, int $localeId): array
    {
        return $this->fetchDeletionBlockers($this->getDeletionBlockerQueries(), $id, $localeId);
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function findList(array $filter, int $localeId, int $perPage): array
    {
        return $this->executeList($filter, $localeId, false, $perPage)->fetchAllAssociative();
    }

    /**
     * @return array<string, mixed>|false
     * @throws DoctrineDBALException
     */
    public function findOne(int $id, int $localeId): array|false
    {
        return $this->getConnection()->fetchAssociative(
            'SELECT ' . $this->getSelect() . $this->getFrom() . ' WHERE ' . static::TABLE . '.id = :id',
            ['id' => $id, ...$this->getLocaleParameter($localeId)]
        );
    }

    /**
     * @return array<string, string>
     */
    public function getDefaultOrder(): array
    {
        return [$this->getNameSortKey() => 'ASC'];
    }

    public function getNameSortKey(): string
    {
        return str_replace('.', '-', $this->getNameColumn());
    }

    public function getTable(): string
    {
        return static::TABLE;
    }

    /**
     * @return array<string, string>
     */
    abstract protected function getDeletionBlockerQueries(): array;

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    private function executeList(array $filter, int $localeId, bool $count, int $perPage = 0): Result
    {
        $values = $filter['search'] ? explode(' ', $filter['search']) : [];
        $query  = ($count ? 'SELECT COUNT(DISTINCT ' . static::TABLE . '.id) AS count' : 'SELECT ' . $this->getSelect()) . $this->getFrom();

        foreach ($values as $key => $value) {
            $query .= ($key ? ' AND ' : ' WHERE ') . '(' . implode(
                ' OR ', array_map(fn(string $column): string => $column . ' LIKE :search_' . $key, [$this->getNameColumn(), ...static::SEARCH_COLUMNS])
            ) . ')';
        }

        if (!$count) {
            $query .= empty($filter['order']) ? '' : $this->orderByBuilder->build($query, $filter['order']);
            $query .= ' LIMIT ' . $perPage . ' OFFSET ' . ($perPage * ($filter['page'] - 1));
        }

        $parameters = $this->getLocaleParameter($localeId);

        foreach ($values as $key => $value) {
            $parameters['search_' . $key] = '%' . $value . '%';
        }

        return $this->getConnection()->executeQuery($query, $parameters);
    }

    private function getFrom(): string
    {
        if (!static::TRANSLATED) {
            return ' FROM ' . static::TABLE;
        }

        return sprintf(
            ' FROM %1$s %2$s JOIN %1$s_locale ON %1$s_locale.%1$s_id = %1$s.id AND %1$s_locale.locale_id = :localeId',
            static::TABLE,
            static::TRANSLATION_REQUIRED ? 'INNER' : 'LEFT'
        );
    }

    /**
     * @return array<string, int>
     */
    private function getLocaleParameter(int $localeId): array
    {
        return static::TRANSLATED ? ['localeId' => $localeId] : [];
    }

    private function getNameColumn(): string
    {
        return static::TABLE . (static::TRANSLATED ? '_locale' : '') . '.name';
    }

    private function getSelect(): string
    {
        return implode(', ', [static::TABLE . '.id', $this->getNameColumn(), ...static::COLUMNS]);
    }
}
