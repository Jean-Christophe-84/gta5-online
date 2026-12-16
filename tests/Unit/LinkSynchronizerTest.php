<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Vehicle;
use App\Entity\VehicleClass;
use App\Entity\VehicleVehicleClass;
use App\Service\LinkSynchronizer;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

class LinkSynchronizerTest extends TestCase
{
    /** @var list<object> */
    private array $persisted = [];

    /** @var list<object> */
    private array $removed = [];

    private Vehicle $vehicle;

    /** @var VehicleClass[] */
    private array $vehicleClasses = [];

    public function testLinksFollowTheTargetsOrder(): void
    {
        $kept    = $this->createLink(2);
        $dropped = $this->createLink(1);

        $this->createSynchronizer()->sync(
            [$dropped, $kept], 'VehicleClass', [$this->vehicleClasses[3], $this->vehicleClasses[2]], $this->create(...)
        );

        $this->assertCount(2, $this->persisted);
        $this->assertSame($this->vehicleClasses[3], $this->persisted[0]->getVehicleClass(), 'Un élément lié absent crée un lien');
        $this->assertSame(1, $this->persisted[0]->getPosition());
        $this->assertSame($kept, $this->persisted[1], 'Un lien existant est gardé');
        $this->assertSame(2, $this->persisted[1]->getPosition(), 'Les positions suivent l\'ordre reçu');
        $this->assertSame([$dropped], $this->removed, 'Un lien absent des éléments reçus est retiré');
    }

    public function testNoTargetRemovesEveryLink(): void
    {
        $links = [$this->createLink(1), $this->createLink(2)];

        $this->createSynchronizer()->sync($links, 'VehicleClass', [], $this->create(...));

        $this->assertSame([], $this->persisted);
        $this->assertSame($links, $this->removed);
    }

    public function testUnknownIdsAreIgnored(): void
    {
        $this->createSynchronizer()->syncIds([], 'VehicleClass', VehicleClass::class, ['2', '99', '1'], $this->create(...));

        $this->assertSame(
            [$this->vehicleClasses[2], $this->vehicleClasses[1]], array_map(fn(VehicleVehicleClass $link) => $link->getVehicleClass(), $this->persisted)
        );
        $this->assertSame([1, 2], array_map(fn(VehicleVehicleClass $link) => $link->getPosition(), $this->persisted), 'Un identifiant inconnu ne prend pas de position');
    }

    protected function setUp(): void
    {
        $this->vehicle = new Vehicle();

        foreach ([1, 2, 3] as $id) {
            $this->vehicleClasses[$id]     = new VehicleClass();
            $this->vehicleClasses[$id]->id = $id;
        }
    }

    private function create(VehicleClass $vehicleClass): VehicleVehicleClass
    {
        return new VehicleVehicleClass()->setVehicle($this->vehicle)->setVehicleClass($vehicleClass);
    }

    private function createLink(int $id): VehicleVehicleClass
    {
        return $this->create($this->vehicleClasses[$id])->setPosition(9);
    }

    private function createSynchronizer(): LinkSynchronizer
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('find')->willReturnCallback(fn($id) => $this->vehicleClasses[(int)$id] ?? null);

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $entityManager->method('persist')->willReturnCallback(function (object $link) {
            $this->persisted[] = $link;
        });
        $entityManager->method('remove')->willReturnCallback(function (object $link) {
            $this->removed[] = $link;
        });

        return new LinkSynchronizer($entityManager);
    }
}
