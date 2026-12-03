<?php

namespace App\Tests\Integration;

use App\Service\OrderByBuilder;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class OrderByBuilderTest extends KernelTestCase
{
    public function testOrderByOnlyKeepsSafeColumnsAndDirections(): void
    {
        $orderByBuilder = static::getContainer()->get(OrderByBuilder::class);
        $query          = 'SELECT vehicle.id, vehicle_alias.label FROM vehicle LEFT JOIN vehicle vehicle_alias ON vehicle_alias.id = vehicle.id';

        $this->assertSame(
            ' ORDER BY vehicle.name ASC, COALESCE(vehicle.price, 0) DESC, vehicle_alias.label ASC',
            $orderByBuilder->build(
                $query,
                [
                    'vehicle-name'                  => 'ASC',
                    'vehicle-price'                 => 'DESC',
                    'vehicle_alias-label'           => 'ASC',
                    'vehicle-name; DROP TABLE user' => 'ASC',
                    'vehicle-speed'                 => 'ASC; DROP TABLE user',
                    'vehicle.speed'                 => 'ASC',
                    'vehicle-unknown_column'        => 'ASC',
                    'user-id'                       => 'ASC',
                    'unknown_table-name'            => 'ASC',
                    0                               => 'ASC'
                ],
                ['vehicle-price' => 'COALESCE(vehicle.price, 0)']
            )
        );
        $this->assertSame('', $orderByBuilder->build($query, ['Vehicle-Name' => 'ASC']));
        $this->assertSame('', $orderByBuilder->build($query, []));
    }
}
