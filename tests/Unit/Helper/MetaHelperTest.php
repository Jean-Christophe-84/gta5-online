<?php

declare(strict_types=1);

namespace App\Tests\Unit\Helper;

use App\Helper\MetaHelper;
use PHPUnit\Framework\TestCase;

class MetaHelperTest extends TestCase
{
    public function testGetMetaTitle(): void
    {
        $metaHelper = new MetaHelper();

        self::assertSame('Accueil | Mon site', $metaHelper->getMetaTitle('<b>Accueil</b>', 'Mon site'));
        self::assertSame('Un titre assez long pour ne plus laisser de place au suffixe', $metaHelper->getMetaTitle('Un titre assez long pour ne plus laisser de place au suffixe', 'Mon site'));
        self::assertSame('Retour en images…', $metaHelper->getMetaTitle('Retour en images – sur la balade', 'Suffixe', 20));
    }

    public function testGetMetaDescription(): void
    {
        $metaHelper = new MetaHelper();

        self::assertSame("L'été à roller", $metaHelper->getMetaDescription("<p>L&#039;&eacute;t&eacute;\n  à <b>roller</b></p>"));
        self::assertSame('', $metaHelper->getMetaDescription(null));
        self::assertSame('Une balade de…', $metaHelper->getMetaDescription('Une balade de Noël à roller', 16));
        self::assertLessThanOrEqual(MetaHelper::META_DESCRIPTION_LENGTH, mb_strlen($metaHelper->getMetaDescription(str_repeat('mot ', 100))));
    }

    public function testGetOgTitle(): void
    {
        $metaHelper = new MetaHelper();

        self::assertSame("L'accueil | Mon site", $metaHelper->getOgTitle('L&#039;accueil | Mon site'));
        self::assertSame(
            'Retour en images sur la grande balade de Noël entre amis',
            $metaHelper->getOgTitle('Retour en images sur la grande balade de Noël entre amis | Mon site')
        );
        self::assertSame(
            'Un titre vraiment beaucoup trop long pour tenir dans un…',
            $metaHelper->getOgTitle('Un titre vraiment beaucoup trop long pour tenir dans un aperçu de partage')
        );
    }
}
