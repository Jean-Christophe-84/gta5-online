<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\GroupGtaRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class GroupGtaHelper extends AbstractReferenceHelper
{
    public const array ACTIONS = ['VIEW', 'ADD', 'EDIT', 'DELETE'];

    public function __construct(ConfigurationHelper $configurationHelper, private GroupGtaRepository $groupGtaRepository, RequestStack $requestStack)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    /**
     * @param array<string, mixed>|false|null $row
     *
     * @return array<string, mixed>
     *
     * @throws DoctrineDBALException
     */
    public function getBodyParameters(array|false|null $row): array
    {
        return ['permissions' => $this->getPermissions($row ? (int) $row['id'] : null)];
    }

    public function getPermission(): ?string
    {
        return null;
    }

    /**
     * @return array{actions: string[], bundles: array<string, array<string, array{id: int, active: bool}>>}
     *
     * @throws DoctrineDBALException
     */
    public function getPermissions(?int $groupGtaId): array
    {
        $rows = $this->groupGtaRepository->findPermissions($groupGtaId);

        $actions = [];
        $bundles = [];

        foreach ($rows as $row) {
            $action = substr($row['attribute'], strlen($row['bundle']) + 1);
            $actions[$action] = true;
            $bundles[$row['bundle']][$action] = ['id' => (int) $row['id'], 'active' => (bool) $row['active']];
        }

        $actions = array_keys($actions);
        usort($actions, static function (string $a, string $b): int {
            $rankA = array_search($a, self::ACTIONS, true);
            $rankB = array_search($b, self::ACTIONS, true);

            return [false === $rankA, $rankA, $a] <=> [false === $rankB, $rankB, $b];
        });

        return ['actions' => $actions, 'bundles' => $bundles];
    }

    /**
     * @param list<int> $permissionIds
     *
     * @throws DoctrineDBALException
     */
    public function savePermissions(int $groupGtaId, array $permissionIds): void
    {
        $this->groupGtaRepository->savePermissions($groupGtaId, $permissionIds);
    }

    protected function getReferenceRepository(): GroupGtaRepository
    {
        return $this->groupGtaRepository;
    }
}
