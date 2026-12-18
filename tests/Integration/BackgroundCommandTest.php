<?php

namespace App\Tests\Integration;

use App\Service\BackgroundCommand;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;

class BackgroundCommandTest extends KernelTestCase
{
    private const string NAME = 'background_command_test';

    private BackgroundCommand $backgroundCommand;

    protected function setUp(): void
    {
        $this->backgroundCommand = static::getContainer()->get(BackgroundCommand::class);

        new Filesystem()->remove([static::getContainer()->getParameter('command_run_directory'), ...$this->backgroundCommand->getLogFiles(self::NAME)]);
        new Filesystem()->mkdir(static::getContainer()->getParameter('command_run_directory'));
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove([static::getContainer()->getParameter('command_run_directory'), ...$this->backgroundCommand->getLogFiles(self::NAME)]);

        parent::tearDown();
    }

    public function testIsRunningFollowsTheProcessIdAndTheExitFile(): void
    {
        $this->assertFalse($this->backgroundCommand->isRunning(self::NAME), 'Sans fichier PID');

        file_put_contents($this->backgroundCommand->getProcessIdFile(self::NAME), '2147483647');
        $this->assertFalse($this->backgroundCommand->isRunning(self::NAME), 'Processus inexistant');

        file_put_contents($this->backgroundCommand->getProcessIdFile(self::NAME), (string) getmypid());
        $this->assertTrue($this->backgroundCommand->isRunning(self::NAME));

        file_put_contents($this->backgroundCommand->getExitFile(self::NAME), '0');
        $this->assertFalse($this->backgroundCommand->isRunning(self::NAME), 'Code de sortie écrit : la commande est finie');
    }

    public function testLaunchIsRefusedWhileTheCommandRuns(): void
    {
        file_put_contents($this->backgroundCommand->getProcessIdFile(self::NAME), (string) getmypid());

        $this->assertFalse($this->backgroundCommand->launch('about', self::NAME));
        $this->assertFileDoesNotExist($this->backgroundCommand->getLogFile(self::NAME));
        $this->assertSame(getmypid(), $this->backgroundCommand->getProcessId(self::NAME));
    }

    public function testLaunchIsRefusedWhileAnotherLaunchHoldsTheLock(): void
    {
        $lock = fopen(static::getContainer()->getParameter('command_run_directory').'/'.self::NAME.'.lock', 'c');
        flock($lock, LOCK_EX);

        try {
            $this->assertFalse($this->backgroundCommand->launch('about', self::NAME));
            $this->assertFileDoesNotExist($this->backgroundCommand->getProcessIdFile(self::NAME));
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function testLaunchRunsTheCommandAndWritesItsExitCode(): void
    {
        $this->assertTrue($this->backgroundCommand->launch('about', self::NAME));
        $this->assertGreaterThan(0, $this->backgroundCommand->getProcessId(self::NAME));

        for ($wait = 0; $wait < 100 && !file_exists($this->backgroundCommand->getExitFile(self::NAME)); ++$wait) {
            usleep(100_000);
        }

        $this->assertSame('0', trim((string) file_get_contents($this->backgroundCommand->getExitFile(self::NAME))));
        $this->assertFalse($this->backgroundCommand->isRunning(self::NAME));
        $this->assertStringContainsString('Symfony', (string) file_get_contents($this->backgroundCommand->getLogFile(self::NAME)));
    }

    public function testLaunchKeepsTheLastThirtyLogFiles(): void
    {
        $logDirectory = static::getContainer()->getParameter('kernel.project_dir').'/var/log/';

        for ($day = 1; $day <= 31; ++$day) {
            new Filesystem()->dumpFile($logDirectory.self::NAME.sprintf('-2026-01-%02d_00-00-00.log', $day), '');
        }

        $this->assertTrue($this->backgroundCommand->launch('about', self::NAME));

        for ($wait = 0; $wait < 100 && !file_exists($this->backgroundCommand->getExitFile(self::NAME)); ++$wait) {
            usleep(100_000);
        }

        $logFiles = $this->backgroundCommand->getLogFiles(self::NAME);

        $this->assertCount(30, $logFiles);
        $this->assertSame($logDirectory.self::NAME.'-2026-01-03_00-00-00.log', $logFiles[0]);
        $this->assertSame($this->backgroundCommand->getLogFile(self::NAME), $logFiles[29]);
        $this->assertStringContainsString('Symfony', (string) file_get_contents($logFiles[29]));
    }
}
