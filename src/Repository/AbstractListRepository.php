<?php

namespace App\Repository;

use App\Enum\FilterType;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\DBAL\Statement;
use Symfony\Component\HttpFoundation\InputBag;

/**
 * @template T of object
 * @extends AbstractRepository<T>
 * @phpstan-type Counter array{group: string, notNull?: string, order: string, select: string}
 * @phpstan-type Definition array{
 *     column?: string,
 *     conditions?: array<int, string>,
 *     counter?: Counter,
 *     exists?: array{0: string, 1: string},
 *     parameter?: string,
 *     search?: string,
 *     type: FilterType
 * }
 */
abstract class AbstractListRepository extends AbstractRepository
{
    protected const string COUNT = '';

    protected const string ENTITY = '';

    /** @var array<string, Definition> */
    protected const array FILTERS = [];

    protected const string FROM = '';

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function findFilters(array $filter, int $userId, int $localeId): array
    {
        $counters = [];

        foreach (static::FILTERS as $key => $definition) {
            if ($definition['type'] === FilterType::Choice) {
                $counters[$this->getParameterName($key)] = array_map(
                    fn(int $choice, string $condition): array => [$key => $choice] + $this->fetchCounter(
                        "SELECT " . static::COUNT . static::FROM . " WHERE " . $condition . $this->getQuery($filter, $key),
                        $filter, $key, $userId, $localeId
                    ),
                    array_keys($definition['conditions'] ?? []),
                    $definition['conditions'] ?? []
                );
            } elseif (isset($definition['counter'])) {
                $counter                               = $definition['counter'];
                $counters[$this->getParameterName($key)] = $this->fetchCounters(
                    "SELECT " . $counter['select'] . ", " . static::COUNT . static::FROM
                    . (isset($counter['notNull']) ? " WHERE " . $counter['notNull'] . " IS NOT NULL" . $this->getQuery($filter, $key) : $this->getQuery($filter, $key, true))
                    . " GROUP BY " . $counter['group'] . " ORDER BY " . $counter['order'],
                    $filter, $key, $userId, $localeId
                );
            }
        }

        return $counters;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefaultFilter(): array
    {
        return array_map(fn(array $definition): mixed => $definition['type']->getDefault(), static::FILTERS);
    }

    /**
     * @param InputBag<string> $query
     * @return array<string, mixed>
     */
    public function readFilter(InputBag $query): array
    {
        $filter = [];

        foreach (static::FILTERS as $key => $definition) {
            $filter[$key] = match ($definition['type']) {
                FilterType::Choice, FilterType::Id      => (int)$query->get($key),
                FilterType::Exclude, FilterType::Ids    => $query->all($key),
                FilterType::Flag                        => in_array($query->get($key), [null, 'null'], true) ? null : (bool)$query->get($key),
                FilterType::Number                      => in_array($query->get($key), [null, 'null'], true) ? null : (int)$query->get($key)
            };
        }

        return $filter;
    }

    /**
     * @param array<string, mixed> $filter
     * @param list<string> $skipped
     */
    protected function bindFilterValues(Statement $statement, array $filter, array $skipped = []): void
    {
        foreach (static::FILTERS as $key => $definition) {
            if (in_array($key, $skipped, true)) {
                continue;
            }

            switch ($definition['type']) {
                case FilterType::Exclude:
                case FilterType::Ids:
                    foreach ($filter[$key] as $index => $id) {
                        $statement->bindValue($this->getBindingName($key) . '_' . $index, $id);
                    }
                    break;
                case FilterType::Flag:
                    if ($filter[$key] !== null && !isset($definition['conditions'])) {
                        $statement->bindValue($key, $filter[$key]);
                    }
                    break;
                case FilterType::Id:
                    if ($filter[$key] !== 0) {
                        $statement->bindValue($key, $filter[$key]);
                    }
                    break;
                case FilterType::Number:
                    if ($filter[$key] !== null) {
                        $statement->bindValue($key, $filter[$key]);
                    }
                    break;
                case FilterType::Choice:
                    break;
            }
        }
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    protected function addValues(Statement $statement, array $filter, string $skipped, int $userId, int $localeId): void
    {
        $statement->bindValue('userId', $userId);
        $statement->bindValue('localeId', $localeId);

        $this->bindFilterValues($statement, $filter, [$skipped]);
    }

    /**
     * @param array<string, mixed> $filter
     * @param list<string> $skipped
     */
    protected function getListConditions(array $filter, array $skipped = []): string
    {
        $query = '';

        foreach (static::FILTERS as $key => $definition) {
            if (in_array($key, $skipped, true)) {
                continue;
            }

            if ($definition['type'] === FilterType::Exclude) {
                [$table, $column] = $definition['exists'] ?? ['', ''];

                foreach (array_keys($filter[$key]) as $index) {
                    $query .= " AND NOT EXISTS (SELECT 1 FROM " . $table . " " . $table . "_not WHERE " . $table . "_not." . static::ENTITY . "_id = "
                        . static::ENTITY . ".id AND " . $table . "_not." . $column . " = :" . $this->getBindingName($key) . "_" . $index . ")";
                }
            } elseif ($definition['type'] !== FilterType::Ids && ($condition = $this->getCondition($key, $definition, $filter[$key])) !== null) {
                $query .= " AND " . $condition;
            }
        }

        return $query;
    }

    /**
     * @param array<string, mixed> $filter
     */
    protected function getQuery(array $filter, string $skipped, bool $verifyValues = false): string
    {
        $conditions = [];

        foreach (static::FILTERS as $key => $definition) {
            if ($key === $skipped) {
                continue;
            }

            if ($definition['type'] === FilterType::Exclude) {
                foreach (array_keys($filter[$key]) as $index) {
                    $conditions[] = ($definition['column'] ?? '') . " <> :" . $this->getBindingName($key) . "_" . $index;
                }
            } elseif (($condition = $this->getCondition($key, $definition, $filter[$key])) !== null) {
                $conditions[] = $condition;
            }
        }

        if ($conditions === []) {
            return '';
        }

        return ($verifyValues ? ' WHERE ' : ' AND ') . implode(' AND ', $conditions);
    }

    /**
     * @param array<string, mixed> $filter
     */
    protected function getSearchConditions(array $filter, bool $hasValues): string
    {
        $query = '';

        foreach (static::FILTERS as $key => $definition) {
            if ($definition['type'] !== FilterType::Ids || $filter[$key] === []) {
                continue;
            }

            $query     .= ($hasValues ? " AND (" : " WHERE (") . implode(' OR ', array_map(
                fn(int|string $index): string => ($definition['search'] ?? '') . " = :" . $this->getBindingName($key) . "_" . $index,
                array_keys($filter[$key])
            )) . ")";
            $hasValues = true;
        }

        return $query;
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    private function fetchCounter(string $query, array $filter, string $skipped, int $userId, int $localeId): array
    {
        $statement = $this->getConnection()->prepare($query);

        $this->addValues($statement, $filter, $skipped, $userId, $localeId);

        return $statement->executeQuery()->fetchAssociative() ?: [];
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    private function fetchCounters(string $query, array $filter, string $skipped, int $userId, int $localeId): array
    {
        $statement = $this->getConnection()->prepare($query);

        $this->addValues($statement, $filter, $skipped, $userId, $localeId);

        return $statement->executeQuery()->fetchAllAssociative();
    }

    private function getBindingName(string $key): string
    {
        return substr($key, 0, -1);
    }

    /**
     * @param Definition $definition
     */
    private function getCondition(string $key, array $definition, mixed $value): ?string
    {
        return match ($definition['type']) {
            FilterType::Choice  => $value !== 0 ? ($definition['conditions'][$value] ?? '1 = 1') : null,
            FilterType::Exclude => null,
            FilterType::Flag    => $value === null ? null : (
                isset($definition['conditions']) ? $definition['conditions'][(int)$value] : ($definition['column'] ?? '') . " = :" . $key
            ),
            FilterType::Id      => $value !== 0 ? ($definition['column'] ?? '') . " = :" . $key : null,
            FilterType::Ids     => $value === [] ? null : '(' . implode(' OR ', array_map(
                fn(int|string $index): string => ($definition['column'] ?? '') . " = :" . $this->getBindingName($key) . "_" . $index,
                array_keys($value)
            )) . ')',
            FilterType::Number  => $value !== null ? ($definition['column'] ?? '') . " = :" . $key : null
        };
    }

    private function getParameterName(string $key): string
    {
        $definition = static::FILTERS[$key];

        return $definition['parameter'] ?? 'filter' . ucfirst($key) . (str_ends_with($key, 's') ? '' : 's');
    }
}
