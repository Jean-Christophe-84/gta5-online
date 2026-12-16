<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GroupGta;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractReferenceRepository<GroupGta>
 */
class GroupGtaRepository extends AbstractReferenceRepository
{
    protected const array COLUMNS = ['group_gta_locale.description', 'group_gta.default'];

    protected const array SEARCH_COLUMNS = ['group_gta_locale.description'];

    protected const string TABLE = 'group_gta';

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, GroupGta::class, $orderByBuilder);
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function findPermissions(?int $groupGtaId): array
    {
        return $this->getConnection()->fetchAllAssociative(
            'SELECT permission.id, permission.bundle, permission.attribute, COALESCE(permission_group_gta.active, 0) AS active
             FROM permission
             LEFT JOIN permission_group_gta ON permission_group_gta.permission_id = permission.id AND permission_group_gta.group_gta_id = :groupGtaId
             ORDER BY permission.bundle ASC, permission.id ASC',
            ['groupGtaId' => (int) $groupGtaId]
        );
    }

    /**
     * @param list<int> $permissionIds
     *
     * @throws DoctrineDBALException
     */
    public function savePermissions(int $groupGtaId, array $permissionIds): void
    {
        $this->getConnection()->executeStatement(
            'INSERT INTO permission_group_gta (group_gta_id, permission_id, active)
             SELECT :groupGtaId, permission.id, permission.id IN (:permissionIds) FROM permission
             ON DUPLICATE KEY UPDATE active = VALUES(active)',
            ['groupGtaId' => $groupGtaId, 'permissionIds' => $permissionIds ?: [0]],
            ['permissionIds' => ArrayParameterType::INTEGER]
        );
    }

    protected function getDeletionBlockerQueries(): array
    {
        return ['users' => 'SELECT user.username FROM user WHERE user.group_gta_id = :id ORDER BY user.username'];
    }
}
