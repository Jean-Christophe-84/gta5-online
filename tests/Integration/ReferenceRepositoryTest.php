<?php

namespace App\Tests\Integration;

use App\Repository\AbstractReferenceRepository;
use App\Repository\CustomizationRepository;
use App\Repository\GroupGtaRepository;
use App\Repository\PropertyTypeRepository;
use App\Repository\TitleUpdateRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ReferenceRepositoryTest extends KernelTestCase
{
    private const int ENGLISH = 2;

    private const int FRENCH = 1;

    private const string NAME = 'Référence sans traduction française';

    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = static::getContainer()->get(Connection::class);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testRequiredTranslationHidesTheRowInOtherLocales(): void
    {
        $repository = static::getContainer()->get(CustomizationRepository::class);
        $id         = $this->insertWithEnglishNameOnly('customization');

        try {
            $this->assertNotContains($id, array_column($this->findAll($repository, self::FRENCH), 'id'));
            $this->assertFalse($repository->findOne($id, self::FRENCH));
            $this->assertSame(self::NAME, $repository->findOne($id, self::ENGLISH)['name']);
        } finally {
            $repository->delete($id);
        }

        $this->assertFalse($this->connection->fetchOne('SELECT 1 FROM customization_locale WHERE customization_id = ?', [$id]));
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testOptionalTranslationKeepsTheRowWithoutName(): void
    {
        $repository = static::getContainer()->get(GroupGtaRepository::class);
        $id         = $this->insertWithEnglishNameOnly('group_gta', ['description' => '']);

        try {
            $this->assertContains($id, array_column($this->findAll($repository, self::FRENCH), 'id'));
            $this->assertNull($repository->findOne($id, self::FRENCH)['name']);
            $this->assertSame(
                $repository->countList(['search' => '', 'page' => 1], self::FRENCH),
                (int)$this->connection->fetchOne('SELECT COUNT(*) FROM group_gta')
            );
        } finally {
            $repository->delete($id);
        }
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testGroupIsFoundByItsDescription(): void
    {
        $repository  = static::getContainer()->get(GroupGtaRepository::class);
        $description = (string)$this->connection->fetchOne('SELECT description FROM group_gta_locale WHERE group_gta_id = 1 AND locale_id = ?', [self::FRENCH]);
        $filter      = ['search' => $description, 'page' => 1, 'order' => []];

        $this->assertContains(1, array_map(intval(...), array_column($repository->findList($filter, self::FRENCH, 100), 'id')));
        $this->assertGreaterThanOrEqual(1, $repository->countList($filter, self::FRENCH));
        $this->assertArrayHasKey('default', $repository->findOne(1, self::FRENCH));
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testPropertyTypeIsFilteredByStorageLocationAndDeletedWithItsLinks(): void
    {
        $repository = static::getContainer()->get(PropertyTypeRepository::class);

        $this->connection->insert('storage_location', ['property_required' => 0]);
        $storageLocationId = (int)$this->connection->lastInsertId();
        $propertyTypeId    = $this->insertWithEnglishNameOnly('property_type');

        $this->connection->insert('property_type_storage_location', ['property_type_id' => $propertyTypeId, 'storage_location_id' => $storageLocationId]);

        try {
            $filter = ['search' => '', 'page' => 1, 'order' => [], 'storageLocationIds' => [$storageLocationId]];

            $this->assertSame([$propertyTypeId], array_map(intval(...), array_column($repository->findList($filter, self::ENGLISH, 100), 'id')));
            $this->assertSame(1, $repository->countList($filter, self::ENGLISH));
            $this->assertSame((string)$storageLocationId, $repository->findOne($propertyTypeId, self::ENGLISH)['storageLocationIds']);
            $this->assertSame([], $repository->findDeletionBlockers($propertyTypeId, self::ENGLISH));

            $repository->delete($propertyTypeId);

            $this->assertFalse($this->connection->fetchOne('SELECT 1 FROM property_type_storage_location WHERE property_type_id = ?', [$propertyTypeId]));
            $this->assertFalse($this->connection->fetchOne('SELECT 1 FROM property_type WHERE id = ?', [$propertyTypeId]));
        } finally {
            $this->connection->delete('property_type_storage_location', ['property_type_id' => $propertyTypeId]);
            $this->connection->delete('property_type_locale', ['property_type_id' => $propertyTypeId]);
            $this->connection->delete('property_type', ['id' => $propertyTypeId]);
            $this->connection->delete('storage_location', ['id' => $storageLocationId]);
        }
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testUntranslatedListSearchesAndSortsOnItsOwnName(): void
    {
        $repository = static::getContainer()->get(TitleUpdateRepository::class);

        $this->assertSame(['title_update-name' => 'ASC'], $repository->getDefaultOrder());

        $rows = $repository->findList(['search' => '', 'page' => 1, 'order' => ['title_update-name' => 'DESC']], self::FRENCH, 100);
        $names = array_column($rows, 'name');
        $sorted = $names;
        rsort($sorted);

        $this->assertSame($sorted, $names);
        $this->assertArrayHasKey('releaseDate', $rows[0]);
        $this->assertSame(1, $repository->countList(['search' => $names[0], 'page' => 1], self::FRENCH));
    }

    /**
     * @param AbstractReferenceRepository<covariant object> $repository
     * @return list<array<string, mixed>>
     * @throws DoctrineDBALException
     */
    private function findAll(AbstractReferenceRepository $repository, int $localeId): array
    {
        return array_map(
            fn(array $row): array => [...$row, 'id' => (int)$row['id']],
            $repository->findList(['search' => '', 'page' => 1, 'order' => []], $localeId, 1000)
        );
    }

    /**
     * @param array<string, string> $localeColumns
     * @throws DoctrineDBALException
     */
    private function insertWithEnglishNameOnly(string $table, array $localeColumns = []): int
    {
        $this->connection->insert($table, []);
        $id = (int)$this->connection->lastInsertId();
        $this->connection->insert($table . '_locale', [$table . '_id' => $id, 'locale_id' => self::ENGLISH, 'name' => self::NAME, ...$localeColumns]);

        return $id;
    }
}
