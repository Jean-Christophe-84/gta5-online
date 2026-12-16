<?php

namespace App\Tests\Integration;

use App\Enum\BackgroundJob;
use App\Repository\ConfigurationRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ConfigurationRepositoryTest extends KernelTestCase
{
    /**
     * @throws DoctrineDBALException
     */
    public function testGetReturnsTheSingleConfigurationAndSaveWritesIt(): void
    {
        $repository = static::getContainer()->get(ConfigurationRepository::class);
        $connection = static::getContainer()->get(Connection::class);

        $configuration = $repository->get();
        $this->assertSame(1, $configuration->id);
        $this->assertSame($configuration, $repository->get());

        $previous = $configuration->getPercentageVehicles();

        try {
            $configuration->setPercentage(BackgroundJob::VEHICLES, 42);
            $repository->save($configuration);

            $this->assertSame(42, (int) $connection->fetchOne('SELECT percentage_vehicles FROM configuration WHERE id = 1'));
            $this->assertSame(42, $configuration->getPercentage(BackgroundJob::VEHICLES));
            $this->assertSame(42, $configuration->getPercentageVehicles());
            $this->assertSame(0, $configuration->getPercentage(BackgroundJob::WEAPONS));
        } finally {
            $configuration->setPercentage(BackgroundJob::VEHICLES, $previous);
            $repository->save($configuration);
        }
    }
}
