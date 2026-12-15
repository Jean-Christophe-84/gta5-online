<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\UserStatistic;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<UserStatistic>
 */
class UserStatisticRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, UserStatistic::class, $orderByBuilder);
    }

    /**
     * @return array<string, int>
     * @throws DoctrineDBALException
     */
    public function findNumberUsers(string $period, string $condition, string $start, string $end): array
    {
        return array_column(
            $this->getConnection()->fetchAllAssociative(
                "
                SELECT " . $period . " AS period, number_users AS numberUsers
                FROM user_statistic
                WHERE " . $condition . " AND " . $period . " BETWEEN :start AND :end
            ",
                ['end' => $end, 'start' => $start]
            ),
            'numberUsers',
            'period'
        );
    }
}
