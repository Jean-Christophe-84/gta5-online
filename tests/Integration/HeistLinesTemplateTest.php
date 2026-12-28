<?php

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

class HeistLinesTemplateTest extends KernelTestCase
{
    public function testLinesAreEscapedAndSeparatedByABreak(): void
    {
        $html = static::getContainer()->get(Environment::class)->render(
            'Heist/_partial/lines.html.twig',
            ['lines' => ['<b>Cocaïne</b> : 2', ['label' => '<i>Tableau</i>', 'type' => 'artwork" onclick="x']]]
        );

        $this->assertSame(
            '&lt;b&gt;Cocaïne&lt;/b&gt; : 2<br/><span class="artwork&quot; onclick=&quot;x">&lt;i&gt;Tableau&lt;/i&gt;</span>',
            trim($html)
        );
    }

    public function testNoLineGivesAnEmptyCell(): void
    {
        $this->assertSame('', trim(static::getContainer()->get(Environment::class)->render('Heist/_partial/lines.html.twig', ['lines' => []])));
    }
}
