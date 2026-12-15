<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Configuration;
use App\Service\OrderByBuilder;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;

/**
 * @extends AbstractRepository<Configuration>
 */
class ConfigurationRepository extends AbstractRepository
{
    private const int ID = 1;

    public function __construct(ManagerRegistry $managerRegistry, OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, Configuration::class, $orderByBuilder);
    }

    public function get(): Configuration
    {
        return $this->find(self::ID) ?? throw new LogicException('La ligne de configuration ' . self::ID . ' est absente de la base.');
    }

    public function save(Configuration $configuration): void
    {
        $this->getEntityManager()->persist($configuration);
        $this->getEntityManager()->flush();
    }
}
