<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Service\OrderByBuilder;
use DateTime;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends AbstractRepository<User>
 */
class UserRepository extends AbstractRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, User::class, $orderByBuilder);
    }

    /**
     * @param list<string> $userTables
     * @throws DoctrineDBALException
     */
    public function anonymize(User $user, array $userTables, string $anonymizedDomain): void
    {
        $connection = $this->getConnection();
        $id         = $user->id;

        foreach ($userTables as $table) {
            $connection->executeStatement('DELETE FROM ' . $table . ' WHERE user_id = :id', ['id' => $id]);
        }

        $connection->executeStatement(
            'DELETE FROM login_error WHERE email IN (:mail, :username)', ['mail' => $user->getMail(), 'username' => $user->getUsername()]
        );
        $connection->executeStatement(
            "UPDATE user SET lastname = :name, firstname = :name, mail = :mail, username = :username, password = :password, salt = NULL, active = 0,
             roles = :roles, last_activity = NULL, verify_mail = 0, verify_code = '', verify_code_expires_at = NULL, verify_attempts = 0, personal_datas = 0,
             inactivity_warned_at = NULL WHERE id = :id",
            [
                'id'       => $id,
                'mail'     => 'user-' . $id . '@' . $anonymizedDomain,
                'name'     => 'anonymized',
                'password' => bin2hex(random_bytes(32)),
                'roles'    => json_encode(['ROLE_USER']),
                'username' => 'anonymized-' . $id
            ]
        );
    }

    /**
     * @param array<string, mixed> $filter
     * @throws DoctrineDBALException
     */
    public function countList(array $filter, int $localeId): int
    {
        return (int)$this->fetchList($filter, $localeId, 0, true);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function countOtherActiveAdmins(int $userId): int
    {
        return (int)$this->getConnection()->fetchOne(
            "SELECT COUNT(*) FROM user WHERE active = 1 AND roles LIKE '%ROLE_ADMIN%' AND id <> :id", ['id' => $userId]
        );
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function findFilterActives(array $filter, int $localeId): array
    {
        $hasValues = false;

        $query = "
            SELECT user.active, COUNT(DISTINCT user.id) AS numberUsers
            FROM user
            LEFT JOIN group_gta ON user.group_gta_id = group_gta.id
            LEFT JOIN group_gta_locale ON group_gta_locale.group_gta_id = group_gta.id AND group_gta_locale.locale_id = :localeId
        ";

        if ($filter['groupGtaId'] !== 0) {
            $query     .= " WHERE group_gta.id = :groupGtaId";
            $hasValues = true;
        }

        if ($filter['role'] !== '0') {
            $query .= $hasValues ? " AND user.roles LIKE :role" : " WHERE user.roles LIKE :role";
        }

        $query .= " GROUP BY user.active ORDER BY user.active";

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('localeId', $localeId);

        if ($filter['groupGtaId'] !== 0) {
            $statement->bindValue('groupGtaId', $filter['groupGtaId']);
        }

        if ($filter['role'] !== '0') {
            $statement->bindValue('role', '%' . $filter['role'] . '%');
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function findFilterGroupGtaIds(array $filter, int $localeId): array
    {
        $query = "
            SELECT group_gta_locale.name, user.id, COUNT(DISTINCT user.id) AS numberUsers
            FROM user
            LEFT JOIN group_gta ON user.group_gta_id = group_gta.id
            LEFT JOIN group_gta_locale ON group_gta_locale.group_gta_id = group_gta.id AND group_gta_locale.locale_id = :localeId
            WHERE group_gta.id IS NOT NULL
        ";

        if ($filter['active'] !== null) {
            $query .= " AND user.active = :active";
        }

        if ($filter['role'] !== '0') {
            $query .= " AND user.roles LIKE :role";
        }

        $query .= " GROUP BY group_gta.id ORDER BY group_gta_locale.name";

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('localeId', $localeId);

        if ($filter['active'] !== null) {
            $statement->bindValue('active', $filter['active']);
        }

        if ($filter['role'] !== '0') {
            $statement->bindValue('role', '%' . $filter['role'] . '%');
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function findFilterRoles(array $filter, int $localeId): array
    {
        $hasValues = false;

        $query = "
            SELECT user.roles, user.id, COUNT(DISTINCT user.id) AS numberUsers
            FROM user
            LEFT JOIN group_gta ON user.group_gta_id = group_gta.id
            LEFT JOIN group_gta_locale ON group_gta_locale.group_gta_id = group_gta.id AND group_gta_locale.locale_id = :localeId
        ";

        if ($filter['groupGtaId'] !== 0) {
            $query     .= " WHERE group_gta.id = :groupGtaId";
            $hasValues = true;
        }

        if ($filter['active'] !== null) {
            $query .= $hasValues ? " AND user.active = :active" : " WHERE user.active = :active";
        }

        $query .= " GROUP BY user.roles ORDER BY user.roles";

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('localeId', $localeId);

        if ($filter['groupGtaId'] !== 0) {
            $statement->bindValue('groupGtaId', $filter['groupGtaId']);
        }

        if ($filter['active'] !== null) {
            $statement->bindValue('active', $filter['active']);
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @return list<User>
     * @throws DoctrineDBALException
     */
    public function findInactiveToAnonymize(string $limit, string $warned, string $anonymizedDomain): array
    {
        return $this->findForPurge(
            'COALESCE(last_activity, created_at) < :limit AND inactivity_warned_at IS NOT NULL AND inactivity_warned_at < :warned',
            ['limit' => $limit, 'warned' => $warned], $anonymizedDomain
        );
    }

    /**
     * @return list<User>
     * @throws DoctrineDBALException
     */
    public function findInactiveToWarn(string $limit, string $anonymizedDomain): array
    {
        return $this->findForPurge(
            'COALESCE(last_activity, created_at) < :limit AND (inactivity_warned_at IS NULL OR inactivity_warned_at < COALESCE(last_activity, created_at))',
            ['limit' => $limit], $anonymizedDomain
        );
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    public function findList(array $filter, int $localeId, int $perPage): array
    {
        return $this->fetchList($filter, $localeId, $perPage, false);
    }

    /**
     * @return array<string, mixed>|false
     * @throws DoctrineDBALException
     */
    public function findOneRow(int $userId): array|false
    {
        return $this->getConnection()->fetchAssociative(
            "
            SELECT user.id, user.lastname, user.firstname, user.mail, user.username, user.active, group_gta.id AS groupGtaId, user.roles
            FROM user
            LEFT JOIN group_gta ON user.group_gta_id = group_gta.id
            WHERE user.id = :userId
            GROUP BY user.id
        ",
            ['userId' => $userId]
        );
    }

    /**
     * @param list<string> $userTables
     * @return array<string, mixed>
     * @throws DoctrineDBALException
     */
    public function findPersonalDatas(User $user, array $userTables): array
    {
        $connection = $this->getConnection();
        $datas      = [
            'account' => $connection->fetchAssociative(
                'SELECT lastname, firstname, mail, username, roles, last_activity, verify_mail, personal_datas, created_at, updated_at FROM user WHERE id = :id',
                ['id' => $user->id]
            )
        ];

        foreach ($userTables as $table) {
            $datas[$table] = $connection->fetchAllAssociative('SELECT * FROM ' . $table . ' WHERE user_id = :id', ['id' => $user->id]);
        }

        $datas['login_error'] = $connection->fetchAllAssociative(
            'SELECT * FROM login_error WHERE email IN (:mail, :username)', ['mail' => $user->getMail(), 'username' => $user->getUsername()]
        );

        return $datas;
    }

    /**
     * @return list<User>
     * @throws DoctrineDBALException
     */
    public function findUnverified(string $limit, string $anonymizedDomain): array
    {
        return $this->findForPurge('verify_mail = 0 AND created_at < :limit', ['limit' => $limit], $anonymizedDomain);
    }

    /**
     * @throws Exception
     */
    public function getUsersOnline(int $timeOut = 5): mixed
    {
        $time = new DateTime('- ' . $timeOut . ' minutes');

        return $this->createQueryBuilder('user')
            ->select('COUNT(user)')
            ->where('user.lastActivity >= :time')
            ->setParameter('time', $time)
            ->getQuery()->getOneOrNullResult();
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateActive(int $userId, bool $active, int $updatedById): void
    {
        $this->getConnection()->executeStatement(
            "UPDATE user SET user.active = :active, user.updated_at = :updatedAt, user.updated_by_id = :updatedById WHERE user.id = :userId",
            ['active' => (int)$active, 'updatedAt' => date('Y-m-d H:i:s'), 'updatedById' => $updatedById, 'userId' => $userId]
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateLastActivity(int $userId): void
    {
        $this->getConnection()->executeStatement(
            'UPDATE user SET last_activity = :lastActivity WHERE id = :userId', ['lastActivity' => date('Y-m-d H:i:s'), 'userId' => $userId]
        );
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>|array<string, mixed>|int
     * @throws DoctrineDBALException
     */
    private function fetchList(array $filter, int $localeId, int $perPage, bool $count): array|int
    {
        $values = $filter['search'] ? explode(' ', $filter['search']) : [];

        if ($count) {
            $query = "SELECT COUNT(DISTINCT user.id) AS count";
        } else {
            $query = "SELECT user.id, user.lastname, user.firstname, user.mail, user.username, user.active, group_gta_locale.name AS groupGtaName, user.roles";
        }

        $query .= "
            FROM user
            LEFT JOIN group_gta ON group_gta.id = user.group_gta_id
            LEFT JOIN group_gta_locale ON group_gta.id = group_gta_locale.group_gta_id AND group_gta_locale.locale_id = :localeId
        ";

        $parameters = [];

        if ($values === []) {
            $conditions = [];

            if (!empty($filter['groupGtaId'])) {
                $conditions[]             = "user.group_gta_id = :groupGtaId";
                $parameters['groupGtaId'] = (int)$filter['groupGtaId'];
            }

            if (isset($filter['active'])) {
                $conditions[]         = "user.active = :active";
                $parameters['active'] = (int)$filter['active'];
            }

            if (!empty($filter['role'])) {
                $conditions[]       = "JSON_CONTAINS(user.roles, JSON_QUOTE(:role))";
                $parameters['role'] = (string)$filter['role'];
            }

            $query .= $conditions === [] ? "" : " WHERE " . implode(' AND ', $conditions);
        }

        foreach ($values as $key => $value) {
            if ($key) {
                $query .= "
                        AND (
                            user.lastname LIKE :search_" . $key . "
                            OR user.firstname LIKE :search_" . $key . "
                            OR user.mail LIKE :search_" . $key . "
                            OR user.username LIKE :search_" . $key . "
                            OR group_gta_locale.name LIKE :search_" . $key . "
                            OR user.roles LIKE :search_" . $key . "
                        )
                    ";
            } else {
                $query .= "
                        WHERE (
                            user.lastname LIKE :search_" . $key . "
                            OR user.firstname LIKE :search_" . $key . "
                            OR user.mail LIKE :search_" . $key . "
                            OR user.username LIKE :search_" . $key . "
                            OR group_gta_locale.name LIKE :search_" . $key . "
                            OR user.roles LIKE :search_" . $key . "
                        )
                    ";
            }
        }

        $query .= $count ? "" : " GROUP BY user.id";

        if (!$count && !empty($filter['order'])) {
            $query .= $this->orderByBuilder->build($query, $filter['order']);
        }

        $query .= $count ? "" : " LIMIT " . $perPage . " OFFSET " . ($perPage * ($filter['page'] - 1));

        $statement = $this->getConnection()->prepare($query);
        $statement->bindValue('localeId', $localeId);

        foreach ($values as $key => $value) {
            $statement->bindValue('search_' . $key, '%' . $value . '%');
        }

        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value);
        }

        if ($count) {
            return (int)($statement->executeQuery()->fetchAssociative()['count'] ?? 0);
        }

        return $statement->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param array<int|string, mixed> $parameters
     * @return list<User>
     * @throws DoctrineDBALException
     */
    private function findForPurge(string $condition, array $parameters, string $anonymizedDomain): array
    {
        $ids = $this->getConnection()->fetchFirstColumn(
            'SELECT id FROM user WHERE ' . $condition . " AND mail NOT LIKE :anonymized AND roles NOT LIKE '%ROLE_ADMIN%'",
            [...$parameters, 'anonymized' => '%@' . $anonymizedDomain]
        );

        return $this->findBy(['id' => $ids]);
    }
}
