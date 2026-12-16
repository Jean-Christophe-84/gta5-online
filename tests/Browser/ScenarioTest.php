<?php

namespace App\Tests\Browser;

use Doctrine\DBAL\Exception as DoctrineDBALException;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Panther\Client;

#[Group('js')]
class ScenarioTest extends BrowserTestCase
{
    /**
     * @return iterable<string, list<mixed>>
     */
    public static function viewportProvider(): iterable
    {
        foreach (array_keys(self::VIEWPORTS) as $viewport) {
            yield $viewport => [$viewport];
        }
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testGroupPermissionsCanAllBeUncheckedByTheModal(): void
    {
        $connection = $this->getConnection();
        $before     = $connection->fetchAllKeyValue('SELECT permission_id, active FROM permission_group_gta WHERE group_gta_id = 4');

        try {
            $client = $this->getBrowserClient(true, 'desktop');

            $this->visit($client, '/group-gtas');
            $client->executeScript("document.getElementById('formGroupGta_4').click();");
            $this->waitForAjax($client, 'modale du groupe');
            $client->executeScript("document.querySelectorAll('#groupGtaModal input[type=\"checkbox\"][name=\"permissionIds[]\"]:checked').forEach(input => input.click());");
            $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#groupGtaModal [data-reference-submit]'))->click();
            $this->waitForAjax($client, 'enregistrement du groupe');

            $this->assertNoJavascriptError($client, 'permissions du groupe');
            $this->assertSame(0, (int)$connection->fetchOne('SELECT COUNT(*) FROM permission_group_gta WHERE group_gta_id = 4 AND active = 1'));
        } finally {
            foreach ($before as $permissionId => $active) {
                $connection->update('permission_group_gta', ['active' => $active], ['group_gta_id' => 4, 'permission_id' => $permissionId]);
            }
        }
    }

    /**
     * @throws DoctrineDBALException
     */
    #[DataProvider('viewportProvider')]
    public function testHeistCayoPericoAndKortzCenterChoicesAreSaved(string $viewport): void
    {
        $this->getConnection()->executeStatement('UPDATE heist_cayo_perico SET difficulty = NULL, gold_main_west = 0 WHERE user_id = ?', [self::USER_ID]);
        $this->getConnection()->executeStatement('UPDATE heist_kortz_center SET material = NULL WHERE user_id = ?', [self::USER_ID]);

        $client = $this->getBrowserClient(true, $viewport);

        $this->visit($client, '/heist/cayo-perico');
        $this->chooseInTomSelect($client, 'difficulty', 'hard');
        $this->waitForAjax($client, 'difficulté de Cayo Perico');
        $this->typeAndLeave($client, '#gold_main_west', '2');
        $this->waitForAjax($client, 'or de Cayo Perico');

        $this->assertNoJavascriptError($client, 'braquage de Cayo Perico');
        $this->assertSame(
            ['difficulty' => 'hard', 'gold_main_west' => 2],
            $this->getConnection()->fetchAssociative('SELECT difficulty, gold_main_west FROM heist_cayo_perico WHERE user_id = ?', [self::USER_ID])
            |> (fn(array $row) => ['difficulty' => $row['difficulty'], 'gold_main_west' => (int)$row['gold_main_west']])
        );

        $this->visit($client, '/heist/kortz-center');
        $this->chooseInTomSelect($client, 'material', 'safety-suit');
        $this->waitForAjax($client, 'matériel du Kortz Center');

        $secondaryLootId = (int)$client->executeScript(
            "return document.querySelector('.form_secondary_loot_kortz_center_heist[data-type=\"price\"]').getAttribute('data-id');"
        );

        $this->typeAndLeave($client, '.form_secondary_loot_kortz_center_heist[data-type="price"][data-id="' . $secondaryLootId . '"]', '73500');
        $this->waitForAjax($client, 'prix d\'un butin secondaire');

        $this->assertNoJavascriptError($client, 'braquage du Kortz Center');
        $this->assertSame('safety-suit', $this->getConnection()->fetchOne('SELECT material FROM heist_kortz_center WHERE user_id = ?', [self::USER_ID]));
        $this->assertSame(73500, (int)$this->getConnection()->fetchOne(
            'SELECT heist_kortz_center_heist_kortz_center_secondary_loot.price
            FROM heist_kortz_center_heist_kortz_center_secondary_loot
            INNER JOIN heist_kortz_center_secondary_loot_name
                ON heist_kortz_center_secondary_loot_name.id = heist_kortz_center_heist_kortz_center_secondary_loot.heist_kortz_center_secondary_loot_name_id
            WHERE heist_kortz_center_heist_kortz_center_secondary_loot.user_id = ? AND heist_kortz_center_secondary_loot_name.heist_kortz_center_secondary_loot_id = ?',
            [self::USER_ID, $secondaryLootId]
        ));
    }

    /**
     * @throws DoctrineDBALException
     */
    #[DataProvider('viewportProvider')]
    public function testHeistChoiceIsSavedWithTomSelect(string $viewport): void
    {
        $this->getConnection()->executeStatement('UPDATE heist_casino SET difficulty = NULL WHERE user_id = ?', [self::USER_ID]);

        $client = $this->getBrowserClient(true, $viewport);

        $this->visit($client, '/heist/casino');
        $this->chooseInTomSelect($client, 'difficulty', 'hard');
        $this->waitForAjax($client, 'difficulté du Casino');

        $this->assertNoJavascriptError($client, 'braquage du Casino');
        $this->assertSame('hard', $this->getConnection()->fetchOne('SELECT difficulty FROM heist_casino WHERE user_id = ?', [self::USER_ID]));
    }

    /**
     * @throws DoctrineDBALException
     */
    #[DataProvider('viewportProvider')]
    public function testOwnershipIsSavedByTheCheckbox(string $viewport): void
    {
        $weaponId = (int)$this->getConnection()->fetchOne(
            'SELECT MIN(id) FROM weapon WHERE evolution = 0 AND id NOT IN (SELECT weapon_two_id FROM weapon_weapon) AND id NOT IN (SELECT weapon_one_id FROM weapon_weapon)'
        );

        $this->getConnection()->executeStatement('UPDATE weapon_user SET owned = 0 WHERE user_id = ? AND weapon_id = ?', [self::USER_ID, $weaponId]);

        $name   = $this->getConnection()->fetchOne('SELECT name FROM weapon_locale WHERE weapon_id = ? AND locale_id = 1', [$weaponId]);
        $client = $this->getBrowserClient(true, $viewport);

        $this->visit($client, '/weapon/filter?owned=null&page=1&search=' . rawurlencode($name));
        $this->visit($client, '/weapons');
        $client->executeScript("document.getElementById('weaponOwned_$weaponId').scrollIntoView({block: 'center'});");
        $client->getWebDriver()->findElement(WebDriverBy::id('weaponOwned_' . $weaponId))->click();
        $this->waitForAjax($client, 'case possédée');

        $this->assertNoJavascriptError($client, 'case possédée');
        $this->assertSame(1, (int)$this->getConnection()->fetchOne(
            'SELECT owned FROM weapon_user WHERE user_id = ? AND weapon_id = ?', [self::USER_ID, $weaponId]
        ));
        $this->assertTrue((bool)$client->executeScript("return document.getElementById('weaponOwned_$weaponId').checked;"));
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testPropertyTypeStorageLocationIsSavedAndFiltered(): void
    {
        $connection = $this->getConnection();
        $name       = 'Type Panther';

        $connection->insert('storage_location', ['property_required' => 0]);
        $storageLocationId = (int)$connection->lastInsertId();

        foreach ([1, 2] as $localeId) {
            $connection->insert('storage_location_locale', ['locale_id' => $localeId, 'name' => 'Garage Panther', 'storage_location_id' => $storageLocationId]);
        }

        try {
            $client = $this->getBrowserClient(true, 'desktop');

            $this->visit($client, '/property-types');
            $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#addPropertyType button'))->click();
            $this->waitForAjax($client, 'modale d\'ajout');
            $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#propertyTypeModal input[name="name"]'))->sendKeys($name);
            $this->chooseInTomSelect($client, 'storageLocationIds', (string)$storageLocationId);
            $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#propertyTypeModal [data-reference-submit]'))->click();
            $this->waitForAjax($client, 'ajout du type');

            $propertyTypeId = (int)$connection->fetchOne('SELECT property_type_id FROM property_type_locale WHERE name = ?', [$name]);

            $this->assertGreaterThan(0, $propertyTypeId);
            $this->assertSame(
                [$storageLocationId],
                array_map(intval(...), $connection->fetchFirstColumn('SELECT storage_location_id FROM property_type_storage_location WHERE property_type_id = ?', [$propertyTypeId]))
            );

            $this->chooseInTomSelect($client, 'filterStorageLocationIds', (string)$storageLocationId);
            $this->waitForAjax($client, 'filtre par lieu de stockage');

            $this->assertNoJavascriptError($client, 'types de propriétés');
            $this->assertSame(1, (int)$client->executeScript("return document.querySelectorAll('[id^=\"formPropertyType_\"]').length;"));
            $this->assertTrue((bool)$client->executeScript("return document.getElementById('formPropertyType_" . $propertyTypeId . "') !== null;"));
        } finally {
            $connection->executeStatement(
                'DELETE property_type_storage_location FROM property_type_storage_location WHERE storage_location_id = ?', [$storageLocationId]
            );
            $this->deleteReferenceByName('property_type', $name);
            $connection->delete('storage_location_locale', ['storage_location_id' => $storageLocationId]);
            $connection->delete('storage_location', ['id' => $storageLocationId]);
        }
    }

    /**
     * @throws DoctrineDBALException
     */
    #[DataProvider('viewportProvider')]
    public function testReferenceIsAddedByTheModal(string $viewport): void
    {
        $name = 'Personnalisation Panther ' . $viewport;

        $this->getConnection()->executeStatement('DELETE FROM customization_locale WHERE name = ?', [$name]);

        $client = $this->getBrowserClient(true, $viewport);

        $this->visit($client, '/customizations');
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#addCustomization button'))->click();
        $this->waitForAjax($client, 'modale d\'ajout');

        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#customizationModal input[name="name"]'))->sendKeys($name);
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#customizationModal .modal-footer .btn-success'))->click();
        $this->waitForAjax($client, 'enregistrement');

        $this->assertNoJavascriptError($client, 'ajout d\'une personnalisation');
        $this->assertTrue((bool)$client->executeScript("return document.getElementById('alert-success').classList.contains('show');"));
        $this->assertFalse((bool)$client->executeScript("return document.getElementById('customizationModal').classList.contains('is-open');"));
        $this->assertSame(1, (int)$this->getConnection()->fetchOne('SELECT COUNT(*) FROM customization_locale WHERE name = ?', [$name]));
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testReferenceIsAddedEditedAndDeletedWithItsCheckbox(): void
    {
        $name    = 'Classe Panther';
        $renamed = 'Classe Panther modifiée';

        $this->deleteReferenceByName('vehicle_class', $name);
        $this->deleteReferenceByName('vehicle_class', $renamed);

        $client = $this->getBrowserClient(true, 'desktop');

        $this->visit($client, '/vehicle-classes');
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#addVehicleClass button'))->click();
        $this->waitForAjax($client, 'modale d\'ajout');
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#vehicleClassModal input[name="name"]'))->sendKeys($name);
        $client->executeScript("document.querySelector('#vehicleClassModal input[name=\"bicycle\"]').click();");
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#vehicleClassModal [data-reference-submit]'))->click();
        $this->waitForAjax($client, 'ajout');

        $id = (int)$this->getConnection()->fetchOne('SELECT vehicle_class_id FROM vehicle_class_locale WHERE name = ?', [$name]);

        $this->assertGreaterThan(0, $id);
        $this->assertSame(1, (int)$this->getConnection()->fetchOne('SELECT bicycle FROM vehicle_class WHERE id = ?', [$id]));

        $client->executeScript("document.getElementById('formVehicleClass_" . $id . "').click();");
        $this->waitForAjax($client, 'modale d\'édition');
        $this->assertStringContainsString($name, $client->executeScript("return document.getElementById('vehicleClassModalTitle').textContent;"));

        $input = $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#vehicleClassModal input[name="name"]'));
        $input->clear();
        $input->sendKeys($renamed);
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#vehicleClassModal [data-reference-submit]'))->click();
        $this->waitForAjax($client, 'modification');

        $this->assertSame($renamed, $this->getConnection()->fetchOne('SELECT name FROM vehicle_class_locale WHERE vehicle_class_id = ? AND locale_id = 1', [$id]));
        $this->assertSame(1, (int)$this->getConnection()->fetchOne('SELECT bicycle FROM vehicle_class WHERE id = ?', [$id]));

        $client->executeScript("document.getElementById('deleteVehicleClass_" . $id . "').click();");
        $this->waitForAjax($client, 'modale de suppression');
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#vehicleClassModal [data-reference-delete]'))->click();
        $this->waitForAjax($client, 'suppression');

        $this->assertNoJavascriptError($client, 'classe de véhicule');
        $this->assertFalse($this->getConnection()->fetchOne('SELECT 1 FROM vehicle_class WHERE id = ?', [$id]));
        $this->assertFalse((bool)$client->executeScript("return document.getElementById('vehicleClassModal').classList.contains('is-open');"));
    }

    /**
     * @throws DoctrineDBALException
     */
    #[DataProvider('viewportProvider')]
    public function testReferenceWithoutNameShowsTheError(string $viewport): void
    {
        $count  = (int)$this->getConnection()->fetchOne('SELECT COUNT(*) FROM customization');
        $client = $this->getBrowserClient(true, $viewport);

        $this->visit($client, '/customizations');
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#addCustomization button'))->click();
        $this->waitForAjax($client, 'modale d\'ajout');
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#customizationModal .modal-footer .btn-success'))->click();
        $this->waitForAjax($client, 'enregistrement refusé');

        $this->assertTrue((bool)$client->executeScript("return document.querySelector('#customizationModal #error_name').classList.contains('show');"));
        $this->assertTrue((bool)$client->executeScript("return document.getElementById('customizationModal').classList.contains('is-open');"));
        $this->assertSame($count, (int)$this->getConnection()->fetchOne('SELECT COUNT(*) FROM customization'));

        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#customizationModal .modal-footer [data-modal-close]'))->click();
    }

    /**
     * @throws DoctrineDBALException
     */
    private function deleteReferenceByName(string $table, string $name): void
    {
        foreach ($this->getConnection()->fetchFirstColumn('SELECT ' . $table . '_id FROM ' . $table . '_locale WHERE name = ?', [$name]) as $id) {
            $this->getConnection()->delete($table . '_locale', [$table . '_id' => $id]);
            $this->getConnection()->delete($table, ['id' => $id]);
        }
    }

    private function typeAndLeave(Client $client, string $selector, string $value): void
    {
        $client->executeScript("document.querySelector(" . json_encode($selector) . ").scrollIntoView({block: 'center'});");

        $input = $client->getWebDriver()->findElement(WebDriverBy::cssSelector($selector));
        $input->clear();
        $input->sendKeys($value . WebDriverKeys::TAB);
    }

    private function chooseInTomSelect(Client $client, string $selectId, string $value): void
    {
        $client->executeScript("document.getElementById('$selectId').tomselect.wrapper.scrollIntoView({block: 'center'});");
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#' . $selectId . ' + .ts-control .items'))->click();

        $this->assertTrue($this->waitFor($client, "document.querySelector('#$selectId-ts-dropdown [data-value=\"$value\"]')"), $selectId . ' : option ' . $value);

        $client->executeScript(
            "const option = document.querySelector('#$selectId-ts-dropdown [data-value=\"$value\"]');
             const content = option.closest('.ts-dropdown-content');

             content.scrollTop = option.offsetTop - content.offsetTop;"
        );
        usleep(200000);
        $client->getWebDriver()->findElement(WebDriverBy::cssSelector('#' . $selectId . '-ts-dropdown [data-value="' . $value . '"]'))->click();
    }
}
