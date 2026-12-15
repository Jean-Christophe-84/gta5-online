<?php

namespace App\Repository;

use App\Entity\BountyTarget;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<BountyTarget>
 */
class BountyTargetRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, BountyTarget::class, $orderByBuilder);
    }

    /**
     * @return array<string, int>
     * @throws DoctrineDBALException
     */
    public function countDeletionWarnings(int $bountyTargetId): array
    {
        return [
            'deletion_removed_from_users' => (int)$this->getConnection()->fetchOne("SELECT COUNT(*) FROM bounty_target_user WHERE bounty_target_id = :id AND done = 1", ['id' => $bountyTargetId])
        ];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function delete(int $bountyTargetId): void
    {
        $this->deleteRows(
            [
                "DELETE FROM bounty_target_user WHERE bounty_target_id = :id",
                "DELETE FROM bounty_target WHERE id = :id"
            ],
            $bountyTargetId
        );
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|array<string, mixed>|int
     * @throws DoctrineDBALException
     */
    public function findList(array $filter, int $userId, int $localeId, int $perPage, string $type = ''): array|int
    {
        $values  = $filter['search'] ? explode(' ', $filter['search']) : [];

        if ($type === 'count') {
            $query = "SELECT COUNT(DISTINCT bounty_target.id) AS count";
        } elseif ($type === 'summary') {
            $query = "
                SELECT COUNT(bounty_target.id) AS total, COALESCE(SUM(bounty_target_user.done = 1), 0) AS owned,
                       COALESCE(SUM(IF(bounty_target_user.done = 1, " . $this->getPriceExpression(false) . ", 0)), 0) AS ownedPriceMin,
                       COALESCE(SUM(IF(bounty_target_user.done = 1, " . $this->getPriceExpression(true) . ", 0)), 0) AS ownedPriceMax,
                       COALESCE(SUM(COALESCE(bounty_target_user.done, 0) = 0), 0) AS toBuy,
                       COALESCE(SUM(IF(COALESCE(bounty_target_user.done, 0) = 0, " . $this->getPriceExpression(false) . ", 0)), 0) AS toBuyPriceMin,
                       COALESCE(SUM(IF(COALESCE(bounty_target_user.done, 0) = 0, " . $this->getPriceExpression(true) . ", 0)), 0) AS toBuyPriceMax,
                       COALESCE(SUM(bounty_target.most_wanted = 1), 0) AS mostWanted,
                       COALESCE(SUM(bounty_target.most_wanted = 1 AND bounty_target_user.done = 1), 0) AS mostWantedOwned
            ";
        } else {
            $query = "
                SELECT bounty_target.id, bounty_target.name, bounty_target.most_wanted AS mostWanted,
                       " . $this->getPriceExpression(false) . " AS priceMin, " . $this->getPriceExpression(true) . " AS priceMax,
                       bounty_mission_locale.name AS bountyMissionName, bounty_target_user.done
            ";
        }

        $query .= "
            FROM bounty_target
            LEFT JOIN bounty_mission ON bounty_mission.id = bounty_target.bounty_mission_id
            LEFT JOIN bounty_mission_locale
                ON bounty_mission_locale.bounty_mission_id = bounty_mission.id AND bounty_mission_locale.locale_id = :localeId
            LEFT JOIN bounty_target_user ON bounty_target_user.bounty_target_id = bounty_target.id AND bounty_target_user.user_id = :userId
        ";

        foreach ($values as $key => $value) {
            $query .= ($key ? " AND" : " WHERE") . " (bounty_target.name LIKE :search_" . $key . " OR bounty_mission_locale.name LIKE :search_" . $key . ")";
        }

        if ($type === '') {
            if (!empty($filter['order'])) {
                $query .= $this->orderByBuilder->build($query, $filter['order'], ['bounty_target-price' => 'priceMin']);
            }

            $query .= " LIMIT " . $perPage . " OFFSET " . ($perPage * ($filter['page'] - 1));
        }

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('localeId', $localeId);
        $statement->bindValue('userId', $userId);
        foreach ($values as $key => $value) {
            $statement->bindValue('search_' . $key, '%' . $value . '%');
        }

        if ($type === 'count') {
            return $statement->executeQuery()->fetchAssociative()['count'] ?? 0;
        }

        if ($type === 'summary') {
            return $statement->executeQuery()->fetchAssociative();
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @return array<string, mixed>|false
     * @throws DoctrineDBALException
     */
    public function findOneTranslated(int $bountyTargetId, int $userId, int $localeId): array|false
    {
        $query = "
            SELECT bounty_target.id, bounty_target.name, bounty_target.most_wanted AS mostWanted,
                   bounty_mission.id AS bountyMissionId, bounty_mission_locale.name AS bountyMissionName, bounty_target_user.done
            FROM bounty_target
            LEFT JOIN bounty_mission ON bounty_mission.id = bounty_target.bounty_mission_id
            LEFT JOIN bounty_mission_locale
                ON bounty_mission_locale.bounty_mission_id = bounty_mission.id AND bounty_mission_locale.locale_id = :localeId
            LEFT JOIN bounty_target_user ON bounty_target_user.bounty_target_id = bounty_target.id AND bounty_target_user.user_id = :userId
            WHERE bounty_target.id = :bountyTargetId
        ";

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('bountyTargetId', $bountyTargetId);
        $statement->bindValue('localeId', $localeId);
        $statement->bindValue('userId', $userId);

        return $statement->executeQuery()->fetchAssociative();
    }

    /**
     * @throws DoctrineDBALException
     */
    public function insertMissingUserRows(int $userId): void
    {
        $this->getConnection()->executeStatement(
            "
                INSERT INTO bounty_target_user (user_id, bounty_target_id, created_at, created_by_id, updated_at, updated_by_id)
                SELECT :userId, bounty_target.id, :createdAt, :userId, :createdAt, :userId FROM bounty_target
                WHERE NOT EXISTS (SELECT 1 FROM bounty_target_user WHERE user_id = :userId AND bounty_target_id = bounty_target.id)
            ",
            ['createdAt' => date('Y-m-d H:i:s'), 'userId' => $userId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateDone(int $bountyTargetId, int $userId, bool $done): void
    {
        $this->getConnection()->executeStatement(
            "
                INSERT INTO bounty_target_user (user_id, bounty_target_id, done, created_at, created_by_id, updated_at, updated_by_id)
                VALUES (:userId, :bountyTargetId, :done, :updatedAt, :userId, :updatedAt, :userId)
                ON DUPLICATE KEY UPDATE done = :done, updated_at = :updatedAt, updated_by_id = :userId
            ",
            ['bountyTargetId' => $bountyTargetId, 'done' => (int)$done, 'updatedAt' => date('Y-m-d H:i:s'), 'userId' => $userId]
        );
    }

    private function getPriceExpression(bool $max): string
    {
        if ($max) {
            return "IF(bounty_target.most_wanted = 1, " . BountyTarget::PRICE_MOST_WANTED_MAX . ", " . BountyTarget::PRICE_MAX . ")";
        }

        return "IF(bounty_target.most_wanted = 1, " . BountyTarget::PRICE_MOST_WANTED_MIN . ", " . BountyTarget::PRICE_MIN . ")";
    }
}
