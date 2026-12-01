<?php

namespace App\Tests\Unit;

use App\Service\GtaBaseReader;
use DOMXPath;
use PHPUnit\Framework\TestCase;

class GtaBaseReaderTest extends TestCase
{
    private GtaBaseReader $reader;

    public function testFieldsAreRead(): void
    {
        $xpath = $this->load('vehicle.html');

        $this->assertSame('Test Coupe', $this->reader->getName($xpath), 'Le fabricant est retiré du titre');
        $this->assertSame('Fixture Motors', $this->reader->getFieldValue($xpath, 'manufacturer'));
        $this->assertSame('1.01 Game Launch', $this->reader->getFieldValue($xpath, 'update'));
        $this->assertSame(904000, $this->reader->getFieldInt($xpath, 'price'));
        $this->assertSame(550000, $this->reader->getFieldInt($xpath, 'trade-price'), 'Le suffixe « (Discounted) » est ignoré');
        $this->assertSame(1450, $this->reader->getFieldInt($xpath, 'weight'));
        $this->assertSame(91.96, $this->reader->getFieldFloat($xpath, 'top-speed'), 'Seul le premier nombre (mph) est lu');
        $this->assertSame(79.41, $this->reader->getFieldFloat($xpath, 'speed'));
        $this->assertSame(['Sports', 'Fixture Class'], $this->reader->getFieldLinkTitles($xpath, 'vehicle-class', 'Vehicle Class: '));
        $this->assertSame(['Fixture Base Coupe'], $this->reader->getRelatedNames($xpath, 'converted-from'));
        $this->assertTrue($this->reader->isGtaOnline($xpath));
        $this->assertNull($this->reader->getFieldValue($xpath, 'rank'));
        $this->assertNull($this->reader->getThumbnail($xpath));
    }

    public function testFieldIsItsFirstClassName(): void
    {
        $xpath = $this->load('weapon.html');

        $this->assertSame('Fixture Arms', $this->reader->getFieldValue($xpath, 'manufacturer'), 'Le mode d\'obtention (« purchase manufacturer ») n\'est pas le fabricant');
        $this->assertSame(40.0, $this->reader->getFieldFloat($xpath, 'weapon-capacity'), 'Les munitions max. (« max-ammo weapon-capacity ») ne sont pas le chargeur');
        $this->assertSame(70, $this->reader->getFieldInt($xpath, 'rank'));
        $this->assertSame(14250, $this->reader->getFieldInt($xpath, 'price'), 'Le prix du mode histoire (« price-story ») n\'est pas le prix');
    }

    public function testValuesWithoutLeadingNumberAndStoryModeOnly(): void
    {
        $this->assertNull($this->reader->getFieldInt($this->load('property_guide.html'), 'price'), '« Free » ne donne pas de prix');
        $this->assertFalse($this->reader->isGtaOnline($this->load('vehicle_story.html')));
    }

    protected function setUp(): void
    {
        $this->reader = new GtaBaseReader();
    }

    private function load(string $fixture): DOMXPath
    {
        return $this->reader->load(file_get_contents(__DIR__ . '/../Fixtures/gtabase/' . $fixture));
    }
}
