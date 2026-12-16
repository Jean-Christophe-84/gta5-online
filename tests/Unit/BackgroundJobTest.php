<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Enum\BackgroundJob;
use PHPUnit\Framework\TestCase;

class BackgroundJobTest extends TestCase
{
    public function testCommandAndNameFollowTheConsoleAliases(): void
    {
        $this->assertSame(
            [
                'properties' => ['properties:get', 'properties_get'],
                'promotions' => ['promotions:remove', 'promotions_remove'],
                'vehicles'   => ['vehicles:get', 'vehicles_get'],
                'weapons'    => ['weapons:get', 'weapons_get']
            ],
            array_combine(
                array_map(fn(BackgroundJob $backgroundJob): string => $backgroundJob->value, BackgroundJob::cases()),
                array_map(fn(BackgroundJob $backgroundJob): array => [$backgroundJob->getCommand(), $backgroundJob->getName()], BackgroundJob::cases())
            )
        );
    }
}
