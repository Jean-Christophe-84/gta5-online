<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

readonly class BackgroundCommand
{
    private const int MAX_LOG_FILES = 30;

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')] private string $projectDirectory,
        #[Autowire(param: 'command_run_directory')] private string $runDirectory,
    ) {
    }

    public function getExitFile(string $name): string
    {
        return $this->runDirectory.'/'.$name.'.exit';
    }

    public function getLogFile(string $name): string
    {
        $logFiles = $this->getLogFiles($name);

        return [] === $logFiles ? $this->getNewLogFile($name) : $logFiles[array_key_last($logFiles)];
    }

    /**
     * @return list<string>
     */
    public function getLogFiles(string $name): array
    {
        $logFiles = glob($this->projectDirectory.'/var/log/'.$name.'-[0-9]*.log') ?: [];
        sort($logFiles);

        return $logFiles;
    }

    public function getProcessId(string $name): int
    {
        if (!file_exists($this->getProcessIdFile($name))) {
            return 0;
        }

        return (int) trim((string) file_get_contents($this->getProcessIdFile($name)));
    }

    public function getProcessIdFile(string $name): string
    {
        return $this->runDirectory.'/'.$name.'.pid';
    }

    public function isRunning(string $name): bool
    {
        $processId = $this->getProcessId($name);

        if ($processId <= 0 || file_exists($this->getExitFile($name))) {
            return false;
        }

        $process = new Process(['kill', '-0', (string) $processId]);
        $process->run();

        return $process->isSuccessful();
    }

    public function launch(string $command, string $name): bool
    {
        new Filesystem()->mkdir($this->runDirectory);

        $lock = fopen($this->runDirectory.'/'.$name.'.lock', 'c');

        if (false === $lock) {
            return false;
        }

        try {
            if (!flock($lock, LOCK_EX | LOCK_NB) || $this->isRunning($name)) {
                return false;
            }

            new Filesystem()->remove($this->getExitFile($name));
            $logFile = $this->getNewLogFile($name);
            file_put_contents($logFile, '');
            $this->keepLastLogFiles($this->getLogFiles($name));

            $process = Process::fromShellCommandline(
                sprintf(
                    'setsid sh -c %s > /dev/null 2>&1 & echo $! > %s',
                    escapeshellarg(
                        sprintf(
                            'cd %s || exit 1; %s bin/console %s >> %s 2>&1; echo $? > %s',
                            escapeshellarg($this->projectDirectory),
                            escapeshellarg(new PhpExecutableFinder()->find() ?: 'php'),
                            escapeshellarg($command),
                            escapeshellarg($logFile),
                            escapeshellarg($this->getExitFile($name))
                        )
                    ),
                    escapeshellarg($this->getProcessIdFile($name))
                )
            );
            $process->setTimeout(null);
            $process->run();

            file_put_contents(
                $this->projectDirectory.'/var/log/commands_history-'.date('Y-m-d').'.log',
                sprintf("[%s] %s launched\n", date('Y-m-d H:i:s'), $command),
                FILE_APPEND
            );
            $this->keepLastLogFiles(glob($this->projectDirectory.'/var/log/commands_history-[0-9]*.log') ?: []);

            return true;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function stop(string $name): bool
    {
        $process = new Process(['kill', '-TERM', '--', '-'.$this->getProcessId($name)]);
        $process->run();

        return $process->isSuccessful();
    }

    private function getNewLogFile(string $name): string
    {
        return $this->projectDirectory.'/var/log/'.$name.'-'.date('Y-m-d_H-i-s').'.log';
    }

    /**
     * @param list<string> $logFiles
     */
    private function keepLastLogFiles(array $logFiles): void
    {
        sort($logFiles);
        new Filesystem()->remove(array_slice($logFiles, 0, -self::MAX_LOG_FILES));
    }
}
