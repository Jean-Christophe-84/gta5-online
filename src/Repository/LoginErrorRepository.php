<?php

namespace App\Repository;

use App\Entity\LoginError;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<LoginError>
 */
class LoginErrorRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, LoginError::class, $orderByBuilder);
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws DoctrineDBALException
     */
    public function countList(array $filter): int
    {
        return (int) $this->fetchList($filter, 0, true);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function deleteOlderThan(string $limit): int
    {
        return (int) $this->getConnection()->executeStatement('DELETE FROM login_error WHERE date < :limit', ['limit' => $limit]);
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findList(array $filter, int $perPage): array
    {
        return $this->fetchList($filter, $perPage, false);
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>|array<string, mixed>|int
     *
     * @throws DoctrineDBALException
     */
    private function fetchList(array $filter, int $perPage, bool $count): array|int
    {
        $values = $filter['search'] ? explode(' ', $filter['search']) : [];

        if ($count) {
            $query = 'SELECT COUNT(login_error.id) AS count';
        } else {
            $query = 'SELECT login_error.id, login_error.email, login_error.date, login_error.ip';
        }

        $query .= ' FROM login_error';

        foreach ($values as $key => $value) {
            $query .= ($key ? ' AND' : ' WHERE').' (login_error.email LIKE :search_'.$key.' OR login_error.ip LIKE :search_'.$key.')';
        }

        if (!$count && !empty($filter['order'])) {
            $query .= $this->orderByBuilder->build($query, $filter['order']);
        }

        $query .= $count ? '' : ' LIMIT '.$perPage.' OFFSET '.($perPage * ($filter['page'] - 1));

        $statement = $this->getConnection()->prepare($query);

        foreach ($values as $key => $value) {
            $statement->bindValue('search_'.$key, '%'.$value.'%');
        }

        if ($count) {
            return $statement->executeQuery()->fetchAssociative()['count'] ?? 0;
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }
}
