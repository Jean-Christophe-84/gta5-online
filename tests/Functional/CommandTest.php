<?php

namespace App\Tests\Functional;

use App\Service\BackgroundCommand;
use DateTime;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

class CommandTest extends AppWebTestCase
{
    /**
     * @throws DoctrineDBALException
     */
    public function testCheckCommandReportsAFailedRunWithTheEndOfTheLog(): void
    {
        $this->loginAs(1, 'ROLE_ADMIN');

        $backgroundCommand = static::getContainer()->get(BackgroundCommand::class);
        $filesystem        = new Filesystem();
        $logFile           = $backgroundCommand->getLogFile('vehicles_get');
        $previousLog       = $filesystem->exists($logFile) ? file_get_contents($logFile) : null;

        $filesystem->dumpFile($backgroundCommand->getExitFile('vehicles_get'), '1');
        $filesystem->dumpFile($logFile, implode("\n", array_map(fn(int $line): string => 'ligne ' . $line, range(1, 40))));
        $this->connection->update('configuration', ['percentage_vehicles' => 50], ['id' => 1]);

        try {
            $this->client->request('GET', '/vehicle/check-command');
            $response = json_decode($this->client->getResponse()->getContent(), true);

            $this->assertFalse($response['success']);
            $this->assertSame(1, $response['exitCode']);
            $this->assertSame(0, $response['percentage']);
            $this->assertStringStartsWith('ligne 11', $response['error']);
            $this->assertStringEndsWith('ligne 40', $response['error']);
            $this->assertFileDoesNotExist($backgroundCommand->getExitFile('vehicles_get'));
            $this->assertSame(0, (int)$this->fetchOne('SELECT percentage_vehicles FROM configuration WHERE id = 1'));
        } finally {
            $previousLog === null ? $filesystem->remove($logFile) : $filesystem->dumpFile($logFile, $previousLog);
            $filesystem->remove($backgroundCommand->getExitFile('vehicles_get'));
            $this->connection->update('configuration', ['percentage_vehicles' => 0], ['id' => 1]);
        }
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testCheckCommandReturnsTheProgressAsAnInteger(): void
    {
        $this->loginAs(1, 'ROLE_ADMIN');

        $this->client->request('GET', '/vehicle/check-command');
        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertSame(0, $response['percentage']);
        $this->assertFalse($response['running']);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testCommandActionsNeedTheConfigurationPermission(): void
    {
        $this->loginAs(4, 'ROLE_ADMIN');

        $this->client->request('GET', '/property/check-command');

        $this->assertFalse(json_decode($this->client->getResponse()->getContent(), true)['success']);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testLaunchCommandIsRefusedWhileTheCommandRuns(): void
    {
        $this->loginAs(1, 'ROLE_ADMIN');

        $backgroundCommand = static::getContainer()->get(BackgroundCommand::class);
        $filesystem        = new Filesystem();
        $filesystem->dumpFile($backgroundCommand->getProcessIdFile('vehicles_get'), (string)getmypid());

        try {
            $response = $this->post('/vehicle/launch-command', [], '/vehicles');

            $this->assertFalse($response['success']);
            $this->assertStringContainsString('est en cours', $response['message']);
            $this->assertSame(getmypid(), $backgroundCommand->getProcessId('vehicles_get'));
        } finally {
            $filesystem->remove($backgroundCommand->getProcessIdFile('vehicles_get'));
        }
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testPromotionsAreRemovedAndPositionsRenumbered(): void
    {
        $vehicleId     = (int)$this->fetchOne('SELECT MIN(id) FROM vehicle');
        $promotionId   = (int)$this->fetchOne('SELECT MIN(id) FROM vehicle_acquisition WHERE promotion = 1');
        $acquisitionId = (int)$this->fetchOne('SELECT MIN(id) FROM vehicle_acquisition WHERE promotion = 0');

        $this->connection->executeStatement('DELETE FROM vehicle_vehicle_acquisition WHERE vehicle_id = ?', [$vehicleId]);
        $this->connection->insert('vehicle_vehicle_acquisition', ['position' => 1, 'vehicle_acquisition_id' => $promotionId, 'vehicle_id' => $vehicleId]);
        $this->connection->insert('vehicle_vehicle_acquisition', ['position' => 2, 'vehicle_acquisition_id' => $acquisitionId, 'vehicle_id' => $vehicleId]);
        $this->connection->executeStatement('UPDATE vehicle SET discounted_percentage = 30 WHERE id = ?', [$vehicleId]);
        $propertyId = (int)$this->fetchOne('SELECT MIN(id) FROM property');
        $this->connection->executeStatement('DELETE FROM property_property_acquisition WHERE property_id = ?', [$propertyId]);
        $this->connection->executeStatement('UPDATE property SET discounted_percentage = 40 WHERE id = ?', [$propertyId]);

        $this->assertSame(Command::SUCCESS, $this->runCommand('promotions:remove'));

        $this->assertSame(
            [['position' => 1, 'vehicle_acquisition_id' => $acquisitionId]],
            array_map(
                fn(array $row) => array_map(intval(...), $row),
                $this->connection->fetchAllAssociative('SELECT position, vehicle_acquisition_id FROM vehicle_vehicle_acquisition WHERE vehicle_id = ?', [$vehicleId])
            )
        );
        $this->assertNull($this->fetchOne('SELECT discounted_percentage FROM vehicle WHERE id = ?', [$vehicleId]));
        $this->assertNull($this->fetchOne('SELECT discounted_percentage FROM property WHERE id = ?', [$propertyId]), 'Pourcentage retiré même sans le mode en promo');
        $this->assertSame(0, (int)$this->fetchOne('SELECT COUNT(*) FROM property WHERE discounted_percentage IS NOT NULL'));
        $this->assertSame(0, (int)$this->fetchOne('SELECT COUNT(*) FROM vehicle WHERE discounted_percentage IS NOT NULL'));
        $this->assertSame(0, (int)$this->fetchOne('SELECT COUNT(*) FROM weapon WHERE discounted_percentage IS NOT NULL'));
        $this->assertSame(0, (int)$this->fetchOne('SELECT COUNT(*) FROM vehicle_vehicle_acquisition WHERE vehicle_acquisition_id = ?', [$promotionId]));
        $this->assertSame(0, (int)$this->fetchOne('SELECT COUNT(*) FROM weapon_weapon_acquisition INNER JOIN weapon_acquisition ON weapon_acquisition.id = weapon_weapon_acquisition.weapon_acquisition_id WHERE weapon_acquisition.promotion = 1'));
        $this->assertSame(0, (int)$this->fetchOne('SELECT COUNT(*) FROM property_property_acquisition INNER JOIN property_acquisition ON property_acquisition.id = property_property_acquisition.property_acquisition_id WHERE property_acquisition.promotion = 1'));
        $this->assertSame(0, (int)$this->fetchOne('SELECT percentage_promotions FROM configuration WHERE id = 1'));
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testStopCommandWithoutProcessResetsTheProgress(): void
    {
        $this->loginAs(1, 'ROLE_ADMIN');
        $this->connection->update('configuration', ['percentage_weapons' => 30], ['id' => 1]);

        $response = $this->post('/weapon/stop-command', [], '/weapons');

        $this->assertFalse($response['success']);
        $this->assertStringContainsString('armes', $response['message']);
        $this->assertSame(0, (int)$this->fetchOne('SELECT percentage_weapons FROM configuration WHERE id = 1'));
    }

    /**
     * @throws DoctrineDBALException
     */
    public function testUserStatisticSavesThePreviousHourOnce(): void
    {
        $period = new DateTime('- 1 hour');

        $this->connection->executeStatement('DELETE FROM user_statistic WHERE year = ? AND month = ? AND day = ? AND hour = ?', [
            $period->format('Y'), $period->format('m'), $period->format('d'), $period->format('H')
        ]);

        $this->assertSame(Command::SUCCESS, $this->runCommand('statistic:user'));
        $this->assertSame(Command::SUCCESS, $this->runCommand('statistic:user'));

        $this->assertSame(1, (int)$this->fetchOne('SELECT COUNT(*) FROM user_statistic WHERE year = ? AND month = ? AND day = ? AND hour = ?', [
            $period->format('Y'), $period->format('m'), $period->format('d'), $period->format('H')
        ]), 'Relancer la commande met à jour la même heure sans la dupliquer');
    }

    private function runCommand(string $name): int
    {
        $commandTester = new CommandTester(new Application(static::$kernel)->find($name));

        return $commandTester->execute([]);
    }
}
