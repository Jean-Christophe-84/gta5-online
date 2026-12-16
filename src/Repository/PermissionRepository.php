<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Permission;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends AbstractRepository<Permission>
 */
class PermissionRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, Permission::class, $orderByBuilder);
    }

    /**
     * @return array<string, bool>
     *
     * @throws DoctrineDBALException
     */
    public function findGrantedByAttribute(int $groupGtaId): array
    {
        return array_map(
            boolval(...),
            $this->getConnection()->fetchAllKeyValue(
                'SELECT permission.attribute, MAX(COALESCE(permission_group_gta.active, 0))
                 FROM permission
                 LEFT JOIN permission_group_gta ON permission_group_gta.permission_id = permission.id AND permission_group_gta.group_gta_id = :groupGtaId
                 GROUP BY permission.attribute',
                ['groupGtaId' => $groupGtaId]
            )
        );
    }
}
