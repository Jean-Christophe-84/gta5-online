<?php

namespace App\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Dotenv\Dotenv;

class ProductionDomainTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function hostProvider(): iterable
    {
        yield 'domaine' => ['los-santos.games', true];
        yield 'domaine étranger' => ['evil.example', false];
        yield 'domaine imité' => ['los-santos.games.evil.example', false];
        yield 'point échappé' => ['los-santosxgames', false];
        yield 'www' => ['www.los-santos.games', true];
    }

    public function testMailDomainIsTheSiteDomain(): void
    {
        $this->assertSame('https://www.'.$this->readEnv('.env')['MAILER_DOMAIN'], $this->readEnv('.env.prod')['URL_SITE']);
    }

    #[DataProvider('hostProvider')]
    public function testOnlyTheSiteDomainIsTrusted(string $host, bool $trusted): void
    {
        $pattern = '{'.$this->readEnv('.env.prod')['SYMFONY_TRUSTED_HOSTS'].'}i';

        $this->assertSame($trusted, 1 === preg_match($pattern, $host));
    }

    /**
     * @return array<string, string>
     */
    private function readEnv(string $file): array
    {
        $path = \dirname(__DIR__, 2).'/'.$file;

        return new Dotenv()->parse((string) file_get_contents($path), $path);
    }
}
