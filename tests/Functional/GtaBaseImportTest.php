<?php

namespace App\Tests\Functional;

use App\Helper\ConfigurationHelper;
use App\Service\OrderByBuilder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Imports gtabase.com lancés sur des fiches locales (tests/Fixtures/gtabase), DeepL remplacé par un préfixe "[fr] "
 */
class GtaBaseImportTest extends AppWebTestCase
{
    private const string FIXTURES = __DIR__ . '/../Fixtures/gtabase/';

    /**
     * @throws DoctrineDBALException
     */
    public function testPropertiesAreImported(): void
    {
        $propertyTypeId = (int)$this->fetchOne('SELECT MIN(id) FROM property_type');

        $this->setFixtureUrl('property', 'Fixture Residence (Mansion)', 'property.html', ['price' => 0]);
        $this->setFixtureUrl('property', 'Fixture Guide Penthouse', 'property_guide.html', ['price' => 5]);
        $this->connection->update('property', ['property_type_id' => $propertyTypeId], ['name' => 'Fixture Guide Penthouse']);

        $this->runImport('properties:get');

        $property = $this->connection->fetchAssociative(
            'SELECT property.id, property.price, property_area.name AS area, property_location.name AS location, property_type_locale.name AS type,
                    property_locale.comment, title_update.name AS titleUpdate
             FROM property
             INNER JOIN property_area ON property_area.id = property.property_area_id
             INNER JOIN property_location ON property_location.id = property.property_location_id
             INNER JOIN property_type_locale ON property_type_locale.property_type_id = property.property_type_id AND property_type_locale.locale_id = 1
             INNER JOIN property_locale ON property_locale.property_id = property.id AND property_locale.locale_id = 1
             INNER JOIN title_update ON title_update.id = property.title_update_id
             WHERE property.name = ?',
            ['Fixture Residence (Mansion)']
        );

        $this->assertSame(
            [
                'price' => 12200000, 'area' => 'Fixture Area', 'location' => 'Fixture Drive, Vinewood Hills', 'type' => '[fr] Fixture Type',
                'comment' => '[fr] Comes with a garage for 20 vehicles.', 'titleUpdate' => '1.01 Game Launch'
            ],
            ['price' => (int)$property['price']] + array_diff_key($property, ['id' => 0])
        );
        $this->assertSame(
            'Prix Luxury Real Estate',
            $this->fetchOne(
                'SELECT property_acquisition_locale.name FROM property_property_acquisition INNER JOIN property_acquisition_locale
                     ON property_acquisition_locale.property_acquisition_id = property_property_acquisition.property_acquisition_id
                     AND property_acquisition_locale.locale_id = 2
                 WHERE property_property_acquisition.property_id = ?',
                [$property['id']]
            )
        );

        $guide = $this->connection->fetchAssociative('SELECT price, property_type_id FROM property WHERE name = ?', ['Fixture Guide Penthouse']);

        $this->assertSame(5, (int)$guide['price'], 'Un prix « Free » ne remplace pas le prix saisi');
        $this->assertSame($propertyTypeId, (int)$guide['property_type_id'], 'Une fiche sans type garde le type saisi');
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testVehiclesAreImportedOnceAndStoryModeIsSkipped(): void
    {
        $this->setFixtureUrl('vehicle', 'Fixture Base Coupe', null, []);
        $this->setFixtureUrl('vehicle', 'Test Coupe', 'vehicle.html', []);
        $this->setFixtureUrl('vehicle', 'Fixture Story Link', 'vehicle_story.html', []);

        $vehicleId   = (int)$this->fetchOne('SELECT id FROM vehicle WHERE name = ?', ['Test Coupe']);
        $promotionId = (int)$this->fetchOne('SELECT MIN(id) FROM vehicle_acquisition WHERE promotion = 1');

        $this->connection->executeStatement('DELETE FROM vehicle_vehicle_acquisition WHERE vehicle_id = ?', [$vehicleId]);
        $this->connection->insert('vehicle_vehicle_acquisition', ['position' => 1, 'vehicle_acquisition_id' => $promotionId, 'vehicle_id' => $vehicleId]);

        $this->runImport('vehicles:get');

        $vehicle = $this->connection->fetchAssociative(
            'SELECT vehicle.*, vehicle_manufacturer.name AS manufacturer, vehicle_drivetrain.short_name AS drivetrain, title_update.name AS titleUpdate
             FROM vehicle
             INNER JOIN vehicle_manufacturer ON vehicle_manufacturer.id = vehicle.vehicle_manufacturer_id
             INNER JOIN vehicle_drivetrain ON vehicle_drivetrain.id = vehicle.vehicle_drivetrain_id
             INNER JOIN title_update ON title_update.id = vehicle.title_update_id
             WHERE vehicle.id = ?',
            [$vehicleId]
        );

        $this->assertSame(['Fixture Motors', 'AWD', '1.01 Game Launch'], [$vehicle['manufacturer'], $vehicle['drivetrain'], $vehicle['titleUpdate']]);
        $this->assertSame([904000, 550000, 2, 1450, 5, 1], array_map(intval(...), [
            $vehicle['price'], $vehicle['discounted_price'], $vehicle['seats'], $vehicle['weight'], $vehicle['gears'], $vehicle['evolution']
        ]));
        $this->assertSame([91.96, 148.0, 115.5, 185.88, 79.41, 82.5, 33.33, 81.82], array_map(floatval(...), [
            $vehicle['top_speed_miles'], $vehicle['top_speed_kilometers'], $vehicle['top_speed_miles_maximum'], $vehicle['top_speed_kilometers_maximum'],
            $vehicle['speed'], $vehicle['acceleration'], $vehicle['braking'], $vehicle['handling']
        ]));
        $this->assertSame(
            '[fr] The discounted price becomes available after a heist.',
            $this->fetchOne('SELECT comment FROM vehicle_locale WHERE locale_id = 1 AND vehicle_id = ?', [$vehicleId]),
            'L\'astérisque des notes est retiré'
        );
        $this->assertSame(
            ['Sports', 'Fixture Class'],
            $this->connection->fetchFirstColumn(
                'SELECT vehicle_class_locale.name FROM vehicle_vehicle_class INNER JOIN vehicle_class_locale
                     ON vehicle_class_locale.vehicle_class_id = vehicle_vehicle_class.vehicle_class_id AND vehicle_class_locale.locale_id = 2
                 WHERE vehicle_vehicle_class.vehicle_id = ? ORDER BY vehicle_vehicle_class.position',
                [$vehicleId]
            ),
            'Classe existante reprise, nouvelle classe créée, dans l\'ordre de la fiche'
        );
        $this->assertSame(
            '[fr] Fixture Class',
            $this->fetchOne(
                'SELECT fr.name FROM vehicle_class_locale fr INNER JOIN vehicle_class_locale en ON en.vehicle_class_id = fr.vehicle_class_id AND en.locale_id = 2
                 WHERE fr.locale_id = 1 AND en.name = ?',
                ['Fixture Class']
            )
        );

        foreach (['vehicle_delivery_method', 'vehicle_modification_location', 'vehicle_storage_location'] as $table) {
            $this->assertSame(1, (int)$this->fetchOne('SELECT COUNT(*) FROM ' . $table . ' WHERE vehicle_id = ?', [$vehicleId]), $table);
        }

        $this->assertSame(2, (int)$this->fetchOne('SELECT COUNT(*) FROM vehicle_vehicle_acquisition WHERE vehicle_id = ?', [$vehicleId]), 'Promotion gardée');
        $this->assertSame(
            'Fixture Base Coupe',
            $this->fetchOne(
                'SELECT vehicle_one.name FROM vehicle_vehicle INNER JOIN vehicle vehicle_one ON vehicle_one.id = vehicle_vehicle.vehicle_one_id
                 WHERE vehicle_vehicle.vehicle_two_id = ?',
                [$vehicleId]
            )
        );
        $this->assertFalse($this->fetchOne('SELECT id FROM vehicle WHERE name = ?', ['Story Coupe']), 'Véhicule du mode histoire ignoré');

        $counts = fn() => $this->connection->fetchNumeric(
            'SELECT (SELECT COUNT(*) FROM vehicle_manufacturer), (SELECT COUNT(*) FROM vehicle_class), (SELECT COUNT(*) FROM vehicle_locale),
                    (SELECT COUNT(*) FROM vehicle_vehicle), (SELECT COUNT(*) FROM vehicle_vehicle_class), (SELECT COUNT(*) FROM vehicle_vehicle_acquisition)'
        );
        $before = $counts();

        $this->runImport('vehicles:get');

        $this->assertSame($before, $counts(), 'Un second import ne duplique rien');
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testWeaponsAreImported(): void
    {
        foreach (['Test Rifle' => self::FIXTURES . 'weapon.html', 'Test Rifle Mk II' => null] as $name => $url) {
            $this->connection->insert('weapon', ['url' => $url]);
            $weaponId = (int)$this->connection->lastInsertId();

            foreach ([1, 2] as $localeId) {
                $this->connection->insert('weapon_locale', ['locale_id' => $localeId, 'name' => $name, 'weapon_id' => $weaponId]);
            }
        }

        $this->runImport('weapons:get');

        $weapon = $this->connection->fetchAssociative(
            'SELECT weapon.*, weapon_manufacturer.name AS manufacturer FROM weapon
             INNER JOIN weapon_manufacturer ON weapon_manufacturer.id = weapon.weapon_manufacturer_id WHERE weapon.url = ?',
            [self::FIXTURES . 'weapon.html']
        );

        $this->assertSame('Fixture Arms', $weapon['manufacturer']);
        $this->assertSame([14250, 70], [(int)$weapon['price'], (int)$weapon['unlock_rank']]);
        $this->assertSame(
            [34.0, 60.0, 55.0, 45.0, 40.0],
            array_map(floatval(...), [$weapon['damage'], $weapon['fire_rate'], $weapon['accuracy'], $weapon['range_weapon'], $weapon['clip_size']])
        );

        foreach (['weapon_weapon_class' => 1, 'weapon_weapon_acquisition' => 2, 'weapon_customization' => 1] as $table => $count) {
            $this->assertSame($count, (int)$this->fetchOne('SELECT COUNT(*) FROM ' . $table . ' WHERE weapon_id = ?', [$weapon['id']]), $table);
        }

        $this->assertSame(
            '[fr] Fixture Shop',
            $this->fetchOne(
                'SELECT fr.name FROM weapon_acquisition_locale fr INNER JOIN weapon_acquisition_locale en
                     ON en.weapon_acquisition_id = fr.weapon_acquisition_id AND en.locale_id = 2
                 WHERE fr.locale_id = 1 AND en.name = ?',
                ['Fixture Shop']
            ),
            'Le nom français passe par DeepL'
        );
        $this->assertSame(1, (int)$this->fetchOne('SELECT COUNT(*) FROM weapon_weapon WHERE weapon_one_id = ?', [$weapon['id']]), 'Variante liée');
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Seules les fiches locales doivent être lues : jamais gtabase.com depuis les tests
        foreach (['property', 'vehicle', 'weapon'] as $table) {
            $this->connection->executeStatement('UPDATE ' . $table . ' SET url = NULL');
        }

        $container = static::getContainer();

        $container->set(ConfigurationHelper::class, new readonly class(
            $container->get(EntityManagerInterface::class), $container->get(OrderByBuilder::class), $container->get(ParameterBagInterface::class),
            $container->get(RequestStack::class), $container->get(Security::class), $container->get(TranslatorInterface::class)
        ) extends ConfigurationHelper {
            public function translate($text, $source = null, $target = 'en'): string
            {
                return '[' . $target . '] ' . $text;
            }
        });
    }

    private function runImport(string $name): void
    {
        $commandTester = new CommandTester(new Application(static::$kernel)->find($name));

        $this->assertSame(Command::SUCCESS, $commandTester->execute([]));
    }

    /**
     * Pointe la ligne existante (ou créée) vers une fiche locale
     *
     * @throws DoctrineDBALException
     */
    private function setFixtureUrl(string $table, string $name, ?string $file, array $defaults): void
    {
        $url = $file !== null ? self::FIXTURES . $file : null;

        if ($this->fetchOne('SELECT COUNT(*) FROM ' . $table . ' WHERE name = ?', [$name])) {
            $this->connection->update($table, ['url' => $url], ['name' => $name]);
        } else {
            $this->connection->insert($table, ['name' => $name, 'url' => $url] + $defaults);
        }
    }
}
