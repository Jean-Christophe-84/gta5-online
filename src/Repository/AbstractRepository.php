<?php

namespace App\Repository;

use App\Service\OrderByBuilder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @template T of object
 *
 * @extends ServiceEntityRepository<T>
 */
abstract class AbstractRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $managerRegistry, string $entityClass, protected readonly OrderByBuilder $orderByBuilder)
    {
        parent::__construct($managerRegistry, $entityClass);
    }

    /**
     * @return T|null
     */
    public function findOneByLocaleName(string $name): ?object
    {
        return $this->createQueryBuilder('entity')
            ->innerJoin('entity.'.lcfirst(new \ReflectionClass($this->getClassName())->getShortName()).'Locales', 'entityLocale')
            ->andWhere('entityLocale.name = :name')
            ->setParameter('name', $name)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @param list<string> $queries
     *
     * @throws DoctrineDBALException
     */
    protected function deleteRows(array $queries, int $id): void
    {
        $this->getConnection()->transactional(function (Connection $connection) use ($queries, $id) {
            foreach ($queries as $query) {
                $connection->executeStatement($query, ['id' => $id]);
            }
        });
    }

    /**
     * @param array<string, string> $queries
     *
     * @return list<array{count: int, names: list<mixed>, type: string}>
     *
     * @throws DoctrineDBALException
     */
    protected function fetchDeletionBlockers(array $queries, int $id, int $localeId): array
    {
        $blockers = [];

        foreach ($queries as $type => $query) {
            $parameters = ['id' => $id];

            if (str_contains($query, ':localeId')) {
                $parameters['localeId'] = $localeId;
            }

            if ($names = $this->getConnection()->fetchFirstColumn($query, $parameters)) {
                $blockers[] = ['count' => count($names), 'names' => array_slice($names, 0, 10), 'type' => $type];
            }
        }

        return $blockers;
    }

    protected function getConnection(): Connection
    {
        return $this->getEntityManager()->getConnection();
    }
}
