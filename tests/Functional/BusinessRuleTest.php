<?php

namespace App\Tests\Functional;

use Doctrine\DBAL\Exception as DoctrineDBALException;
use PHPUnit\Framework\Attributes\DataProvider;

class BusinessRuleTest extends AppWebTestCase
{
    public static function promotionProvider(): iterable
    {
        yield 'property' => ['property', 'properties', ['price' => 150000], 'SELECT discounted_percentage FROM property WHERE name = ?'];
        yield 'vehicle' => ['vehicle', 'vehicles', ['price' => 500000], 'SELECT discounted_percentage FROM vehicle WHERE name = ?'];
        yield 'weapon' => [
            'weapon', 'weapons', ['price' => 25000],
            'SELECT weapon.discounted_percentage FROM weapon INNER JOIN weapon_locale ON weapon_locale.weapon_id = weapon.id WHERE weapon_locale.name = ?'
        ];
    }

    /**
     * Un véhicule d'une classe cochée « vélo » occupe une place de vélo de la propriété, sinon une place de véhicule
     *
     * @throws DoctrineDBALException
     */
    public function testBicycleClassUsesTheBicycleCapacity(): void
    {
        $this->loginAs(1, 'ROLE_ADMIN');

        $response = $this->post('/vehicle-class/form', ['bicycle' => 1, 'name' => 'Classe vélo de test', 'vehicleClassId' => ''], '/vehicle-classes');

        $this->assertTrue($response['success'], $response['message'] ?? '');

        $vehicleClassId = (int)$this->fetchOne('SELECT vehicle_class_id FROM vehicle_class_locale WHERE name = ?', ['Classe vélo de test']);

        $this->assertSame(1, (int)$this->fetchOne('SELECT bicycle FROM vehicle_class WHERE id = ?', [$vehicleClassId]));

        $this->client->request('GET', '/vehicle-class/filter', ['search' => 'Classe vélo de test']);

        $this->assertStringContainsString(
            '<td data-sort-value="1" class="bicycle">', json_decode($this->client->getResponse()->getContent(), true)['template'], 'La liste affiche la case « vélo »'
        );

        $this->connection->insert('property', ['capacity_bicycles' => 3, 'capacity_vehicles' => 5, 'name' => 'Garage à vélos de test', 'price' => 100]);
        $propertyId = (int)$this->connection->lastInsertId();
        $this->connection->insert('property_user', ['owned' => 1, 'property_id' => $propertyId, 'user_id' => self::USER_ID]);
        $this->connection->insert('vehicle', ['name' => 'Vélo de test']);
        $vehicleId = (int)$this->connection->lastInsertId();
        $this->connection->insert('vehicle_vehicle_class', ['position' => 1, 'vehicle_class_id' => $vehicleClassId, 'vehicle_id' => $vehicleId]);
        $this->connection->insert('vehicle_user', ['owned' => 1, 'property_id' => $propertyId, 'user_id' => self::USER_ID, 'vehicle_id' => $vehicleId]);

        $this->client->request('GET', '/vehicle/get', ['vehicleId' => $vehicleId]);

        $this->assertStringContainsString('Garage à vélos de test (1/3)', json_decode($this->client->getResponse()->getContent(), true)['template']);

        $this->connection->update('vehicle_class', ['bicycle' => 0], ['id' => $vehicleClassId]);
        $this->client->request('GET', '/vehicle/get', ['vehicleId' => $vehicleId]);

        $this->assertStringContainsString('Garage à vélos de test (1/5)', json_decode($this->client->getResponse()->getContent(), true)['template']);
    }

    public function testPropertyCannotExceedBusinessMaximum(): void
    {
        $this->loginAs(1, 'ROLE_ADMIN');

        $businessId = $this->createBusiness(1);
        $ownedId    = $this->createProperty('Propriété d\'entreprise obtenue', $businessId, true);
        $otherId    = $this->createProperty('Propriété d\'entreprise de trop', $businessId);

        $response = $this->post('/property/update', ['propertyId' => $otherId, 'owned' => 1, 'wanted' => 0], '/properties');

        $this->assertFalse($response['success']);
        $this->assertSame(0, (int)$this->fetchOne('SELECT owned FROM property_user WHERE user_id = 1 AND property_id = ?', [$otherId]));

        $response = $this->post('/property/update', ['propertyId' => $ownedId, 'owned' => 1, 'wanted' => 1], '/properties');

        $this->assertTrue($response['success']);
    }

    public function testPropertyTwoIgnoresBusinessMaximum(): void
    {
        $this->loginAs(1, 'ROLE_ADMIN');

        $businessId    = $this->createBusiness(1);
        $parentId      = $this->createProperty('Propriété parente d\'entreprise', $businessId, true);
        $propertyTwoId = $this->createProperty('Sous-propriété d\'entreprise', $businessId);
        $this->connection->insert('property_property', ['position' => 1, 'property_one_id' => $parentId, 'property_two_id' => $propertyTwoId]);

        $response = $this->post('/property/update', ['propertyId' => $propertyTwoId, 'owned' => 1, 'wanted' => 1], '/properties');

        $this->assertTrue($response['success']);
        $this->assertSame(1, (int)$this->fetchOne('SELECT owned FROM property_user WHERE user_id = 1 AND property_id = ?', [$propertyTwoId]));
    }

    public function testPropertyTwoRequiresAnOwnedParentProperty(): void
    {
        $this->loginAs(1, 'ROLE_ADMIN');

        $parentId      = $this->createProperty('Première propriété parente');
        $otherParentId = $this->createProperty('Seconde propriété parente');
        $propertyTwoId = $this->createProperty('Sous-propriété partagée');

        foreach ([$parentId, $otherParentId] as $position => $propertyOneId) {
            $this->connection->insert('property_property', ['position' => $position + 1, 'property_one_id' => $propertyOneId, 'property_two_id' => $propertyTwoId]);
        }

        $response = $this->post('/property/update', ['propertyId' => $propertyTwoId, 'owned' => 1, 'wanted' => 0], '/properties');

        $this->assertFalse($response['success']);
        $this->assertSame(0, (int)$this->fetchOne('SELECT owned FROM property_user WHERE user_id = 1 AND property_id = ?', [$propertyTwoId]));

        $this->setOwned('property_user', 'property_id', [$otherParentId => true, $parentId => true]);

        $response = $this->post('/property/update', ['propertyId' => $propertyTwoId, 'owned' => 1, 'wanted' => 0], '/properties');

        $this->assertTrue($response['success']);

        $this->post('/property/update', ['propertyId' => $parentId, 'owned' => 0, 'wanted' => 0], '/properties');

        $this->assertSame(1, (int)$this->fetchOne('SELECT owned FROM property_user WHERE user_id = 1 AND property_id = ?', [$propertyTwoId]));

        $this->post('/property/update', ['propertyId' => $otherParentId, 'owned' => 0, 'wanted' => 0], '/properties');

        $this->assertSame(0, (int)$this->fetchOne('SELECT owned FROM property_user WHERE user_id = 1 AND property_id = ?', [$propertyTwoId]));
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testPropertyTypeKeepsItsStorageLocations(): void
    {
        [$keptId, $removedId, $addedId] = array_map(intval(...), $this->connection->fetchFirstColumn('SELECT id FROM storage_location ORDER BY id LIMIT 3'));

        $this->loginAs(1, 'ROLE_ADMIN');

        $parameters = ['name' => 'Type de stockage de test', 'propertyTypeId' => ''];
        $response   = $this->post('/property-type/form', $parameters + ['storageLocationIds' => [$keptId, $removedId]], '/property-types');

        $this->assertTrue($response['success'], $response['message'] ?? '');

        $propertyTypeId = (int)$this->fetchOne('SELECT property_type_id FROM property_type_locale WHERE name = ?', ['Type de stockage de test']);
        $response       = $this->post(
            '/property-type/form', ['propertyTypeId' => $propertyTypeId, 'storageLocationIds' => [$keptId, $addedId]] + $parameters, '/property-types'
        );

        $this->assertTrue($response['success'], $response['message'] ?? '');
        $this->assertSame(
            [$keptId, $addedId],
            array_map(
                intval(...),
                $this->connection->fetchFirstColumn(
                    'SELECT storage_location_id FROM property_type_storage_location WHERE property_type_id = ? ORDER BY storage_location_id', [$propertyTypeId]
                )
            ),
            'Un lieu de stockage resté coché est gardé, un lieu décoché est retiré'
        );
    }

    /**
     * @throws DoctrineDBALException
     */
    #[DataProvider('promotionProvider')]
    public function testPromotionRequiresTheDiscountedPercentageAndConversely(string $entity, string $page, array $parameters, string $query): void
    {
        $promotionId   = (int)$this->fetchOne('SELECT MIN(id) FROM ' . $entity . '_acquisition WHERE promotion = 1');
        $acquisitionId = (int)$this->fetchOne('SELECT MIN(id) FROM ' . $entity . '_acquisition WHERE promotion = 0');
        $name          = 'Promo de test ' . $entity;

        $this->loginAs(1, 'ROLE_ADMIN');

        $fields = ['name' => $name, $entity . 'Id' => '', 'titleUpdateId' => $this->fetchOne('SELECT MIN(id) FROM title_update')] + $parameters
            + $this->getModalFields('/' . $entity . '/get');

        $response = $this->post(
            '/' . $entity . '/form', [$entity . 'AcquisitionIds' => [$acquisitionId], 'discountedPercentage' => 30] + $fields, '/' . $page
        );

        $this->assertFalse($response['success'], 'Un pourcentage réduit exige le mode d\'obtention en promo');

        $response = $this->post(
            '/' . $entity . '/form', [$entity . 'AcquisitionIds' => [$acquisitionId, $promotionId], 'discountedPercentage' => ''] + $fields, '/' . $page
        );

        $this->assertFalse($response['success'], 'Le mode d\'obtention en promo exige un pourcentage réduit');
        $this->assertFalse($this->fetchOne($query, [$name]));

        $response = $this->post(
            '/' . $entity . '/form', [$entity . 'AcquisitionIds' => [$acquisitionId, $promotionId], 'discountedPercentage' => 30] + $fields, '/' . $page
        );

        $this->assertTrue($response['success'], $response['message'] ?? '');
        $this->assertSame(30, (int)$this->fetchOne($query, [$name]));
    }

    public function testWeaponEvolutionReleasesItsBase(): void
    {
        [$baseId, $evolutionId] = $this->createEvolutionPair('weapon');

        $this->loginAs(1, 'ROLE_ADMIN');
        $this->setOwned('weapon_user', 'weapon_id', [$baseId => true, $evolutionId => false]);

        $this->post('/weapon/update', ['weaponId' => $evolutionId, 'owned' => 1], '/weapons');

        $this->assertSame(0, (int)$this->fetchOne('SELECT owned FROM weapon_user WHERE user_id = 1 AND weapon_id = ?', [$baseId]));
        $this->assertSame(1, (int)$this->fetchOne('SELECT owned FROM weapon_user WHERE user_id = 1 AND weapon_id = ?', [$evolutionId]));

        $this->post('/weapon/update', ['weaponId' => $baseId, 'owned' => 1], '/weapons');

        $this->assertSame(1, (int)$this->fetchOne('SELECT owned FROM weapon_user WHERE user_id = 1 AND weapon_id = ?', [$baseId]));
        $this->assertSame(0, (int)$this->fetchOne('SELECT owned FROM weapon_user WHERE user_id = 1 AND weapon_id = ?', [$evolutionId]));
    }

    public function testVehicleEvolutionReleasesItsBase(): void
    {
        [$baseId, $evolutionId] = $this->createEvolutionPair('vehicle');

        $this->loginAs(1, 'ROLE_ADMIN');
        $this->setOwned('vehicle_user', 'vehicle_id', [$baseId => true, $evolutionId => false]);

        $this->post('/vehicle/update', ['vehicleId' => $evolutionId, 'owned' => 1, 'propertyId' => '', 'wantedPropertyId' => ''], '/vehicles');

        $this->assertSame(0, (int)$this->fetchOne('SELECT owned FROM vehicle_user WHERE user_id = 1 AND vehicle_id = ?', [$baseId]));
        $this->assertNull($this->fetchOne('SELECT property_id FROM vehicle_user WHERE user_id = 1 AND vehicle_id = ?', [$baseId]));
        $this->assertSame(1, (int)$this->fetchOne('SELECT owned FROM vehicle_user WHERE user_id = 1 AND vehicle_id = ?', [$evolutionId]));
    }

    public function testSummaryTotalsCountEvolutionsAndBusinessesOnce(): void
    {
        $this->loginAs(1, 'ROLE_ADMIN');

        $weapons = (int)$this->fetchOne('SELECT COUNT(*) FROM weapon')
                   - (int)$this->fetchOne(
                       'SELECT COUNT(*) FROM weapon_weapon INNER JOIN weapon ON weapon.id = weapon_weapon.weapon_two_id AND weapon.evolution = 1'
                   );
        $properties = (int)$this->fetchOne(
            'SELECT SUM(slots) FROM (
                SELECT LEAST(COALESCE(MAX(business.maximum_number), 1), COUNT(*)) AS slots
                FROM property
                LEFT JOIN business ON business.id = property.business_id
                WHERE property.id NOT IN (SELECT property_two_id FROM property_property)
                GROUP BY COALESCE(CONCAT("business_", property.business_id), CONCAT("property_", property.id))
            ) slots'
        );

        $this->assertSame($weapons, $this->getSummaryTotal('/weapons'));
        $this->assertSame($properties, $this->getSummaryTotal('/properties'));
    }

    private function createBusiness(int $maximumNumber): int
    {
        $this->connection->insert('property_type', []);

        $this->connection->insert('business', [
            'maximum_number'   => $maximumNumber,
            'property_type_id' => (int)$this->connection->lastInsertId(),
            'title_update_id'  => $this->fetchOne('SELECT MIN(id) FROM title_update')
        ]);

        return (int)$this->connection->lastInsertId();
    }

    /**
     * Crée un élément de base et son évolution liés, chacun avec sa ligne pour l'utilisateur 1
     */
    private function createEvolutionPair(string $entity): array
    {
        $ids = [];

        foreach (['Base de test', 'Évolution de test'] as $evolution => $name) {
            if ($entity === 'vehicle') {
                $this->connection->insert('vehicle', ['evolution' => $evolution, 'name' => $name . ' ' . uniqid()]);
                $ids[] = (int)$this->connection->lastInsertId();
            } else {
                $this->connection->insert('weapon', ['evolution' => $evolution]);
                $ids[] = (int)$this->connection->lastInsertId();

                foreach ([1, 2] as $localeId) {
                    $this->connection->insert('weapon_locale', ['locale_id' => $localeId, 'name' => $name, 'weapon_id' => end($ids)]);
                }
            }

            $this->connection->insert($entity . '_user', ['owned' => 0, 'user_id' => self::USER_ID, $entity . '_id' => end($ids)]);
        }

        $this->connection->insert($entity . '_' . $entity, ['position' => 1, $entity . '_one_id' => $ids[0], $entity . '_two_id' => $ids[1]]);

        return $ids;
    }

    /**
     * Propriété de test avec sa ligne pour l'utilisateur 1 (créée d'habitude à l'ouverture de la liste)
     */
    private function createProperty(string $name, ?int $businessId = null, bool $owned = false): int
    {
        $this->connection->insert('property', ['business_id' => $businessId, 'name' => $name, 'price' => 1000]);
        $propertyId = (int)$this->connection->lastInsertId();

        $this->connection->insert('property_user', ['owned' => (int)$owned, 'property_id' => $propertyId, 'user_id' => self::USER_ID, 'wanted' => 0]);

        return $propertyId;
    }

    private function getSummaryTotal(string $page): int
    {
        $value = $this->client->request('GET', $page)->filter('.summary-card--owned .summary-card__value')->text();

        return (int)preg_replace('/\D/', '', explode('/', $value)[1]);
    }
}
