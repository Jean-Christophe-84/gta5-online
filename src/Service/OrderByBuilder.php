<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DoctrineDBALException;

class OrderByBuilder
{
    /** @var array<string, int>|null */
    private ?array $columns = null;

    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * @param array<int|string, string> $orders
     * @param array<string, string> $expressions
     * @throws DoctrineDBALException
     */
    public function build(string $query, array $orders, array $expressions = []): string
    {
        $this->columns ??= array_flip($this->connection->fetchFirstColumn(
            "SELECT CONCAT(TABLE_NAME, '.', COLUMN_NAME) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()"
        ));

        $orderBy = [];

        foreach ($orders as $column => $direction) {
            if (!is_string($column) || !preg_match('/^[a-z0-9_]+-[a-z0-9_]+$/', $column) || !in_array($direction, ['ASC', 'DESC'], true)) {
                continue;
            }

            if (isset($expressions[$column])) {
                $orderBy[] = $expressions[$column] . ' ' . $direction;

                continue;
            }

            $sqlColumn = str_replace('-', '.', $column);
            $table     = strstr($sqlColumn, '.', true);

            if (!preg_match('/\b' . $table . '\b/', $query) || (!isset($this->columns[$sqlColumn]) && !str_contains($query, $sqlColumn))) {
                continue;
            }

            $orderBy[] = $sqlColumn . ' ' . $direction;
        }

        if ($orderBy === []) {
            return '';
        }

        $tieBreaker = $this->getTieBreaker($query);

        if ($tieBreaker !== null && !preg_grep('/^' . preg_quote($tieBreaker, '/') . ' /', $orderBy)) {
            $orderBy[] = $tieBreaker . ' ASC';
        }

        return ' ORDER BY ' . implode(', ', $orderBy);
    }

    private function getTieBreaker(string $query): ?string
    {
        $opened = [];

        foreach (str_split($query) as $position => $character) {
            if ($character === '(') {
                $opened[] = $position;
            } elseif ($character === ')') {
                array_pop($opened);
            }
        }

        $level   = $opened === [] ? $query : substr($query, end($opened) + 1);
        $flat    = preg_replace('/\([^()]*+(?:(?R)[^()]*+)*\)/', '()', $level);
        $matched = preg_match('/\bFROM\s+`?([a-z0-9_]+)`?/i', (string)$flat, $matches);

        return $matched && isset($this->columns[$matches[1] . '.id']) ? $matches[1] . '.id' : null;
    }
}
