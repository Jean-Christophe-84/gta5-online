<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\BackgroundJob;
use App\Helper\ConfigurationHelper;
use App\Repository\ConfigurationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\JsonResponse;

readonly class BackgroundJobResponder
{
    private const int LOG_LINES = 30;

    public function __construct(
        private BackgroundCommand       $backgroundCommand, private ConfigurationHelper $configurationHelper,
        private ConfigurationRepository $configurationRepository, private Security $security
    ) {
    }

    /**
     * @param list<string> $permissions
     */
    public function check(BackgroundJob $backgroundJob, array $permissions): JsonResponse
    {
        if (!$this->isGranted($permissions)) {
            return $this->forbidden();
        }

        $exitFile      = $this->backgroundCommand->getExitFile($backgroundJob->getName());
        $configuration = $this->configurationRepository->get();
        $running       = $this->backgroundCommand->isRunning($backgroundJob->getName());

        if (!$running && file_exists($exitFile)) {
            $exitCode = (int)trim((string)file_get_contents($exitFile));

            new Filesystem()->remove($exitFile);

            $configuration->setPercentage($backgroundJob, 0);

            $this->configurationRepository->save($configuration);

            if ($exitCode !== 0) {
                return $this->getProgress(
                    $backgroundJob,
                    [
                        'error'    => $this->getLastLogLines($this->backgroundCommand->getLogFile($backgroundJob->getName())),
                        'exitCode' => $exitCode,
                        'message'  => $this->translate('command_finished_with_error', $backgroundJob),
                        'running'  => false,
                        'success'  => false
                    ]
                );
            }

            return $this->getProgress(
                $backgroundJob, ['message' => $this->translate('command_finished_with_success', $backgroundJob), 'running' => false, 'success' => true]
            );
        }

        return $this->getProgress(
            $backgroundJob,
            ['message' => $this->translate($running ? 'command_running' : 'command_none_running', $backgroundJob), 'running' => $running, 'success' => true]
        );
    }

    /**
     * @param list<string> $permissions
     */
    public function launch(BackgroundJob $backgroundJob, array $permissions): JsonResponse
    {
        if (!$this->isGranted($permissions)) {
            return $this->forbidden();
        }

        if (!$this->backgroundCommand->launch($backgroundJob->getCommand(), $backgroundJob->getName())) {
            return $this->getMessage('command_running', $backgroundJob, false);
        }

        $this->setPercentage($backgroundJob, 1);

        return $this->getMessage('command_launched', $backgroundJob, true);
    }

    /**
     * @param list<string> $permissions
     */
    public function stop(BackgroundJob $backgroundJob, array $permissions): JsonResponse
    {
        if (!$this->isGranted($permissions)) {
            return $this->forbidden();
        }

        $processIdFile = $this->backgroundCommand->getProcessIdFile($backgroundJob->getName());

        $this->setPercentage($backgroundJob, 0);

        if (!file_exists($processIdFile)) {
            return $this->getMessage('command_none_to_stop', $backgroundJob, false);
        }

        if (!$this->backgroundCommand->isRunning($backgroundJob->getName())) {
            new Filesystem()->remove($processIdFile);

            return $this->getMessage('command_no_longer_running', $backgroundJob, false);
        }

        if ($this->backgroundCommand->stop($backgroundJob->getName())) {
            new Filesystem()->remove($processIdFile);

            return $this->getMessage('command_stopped', $backgroundJob, true);
        }

        return $this->getMessage('command_stop_failed', $backgroundJob, false);
    }

    private function forbidden(): JsonResponse
    {
        return new JsonResponse(
            ['message' => ucfirst($this->configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
        );
    }

    private function getLastLogLines(string $logFile): string
    {
        $content = file_exists($logFile) ? file($logFile, FILE_IGNORE_NEW_LINES) : false;

        return $content === false ? '' : implode("\n", array_slice($content, -self::LOG_LINES));
    }

    private function getMessage(string $message, BackgroundJob $backgroundJob, bool $success): JsonResponse
    {
        return new JsonResponse(['message' => $this->translate($message, $backgroundJob), 'success' => $success]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function getProgress(BackgroundJob $backgroundJob, array $data): JsonResponse
    {
        $percentage = $this->configurationRepository->get()->getPercentage($backgroundJob);

        return new JsonResponse(
            [...$data, 'percentage' => $percentage, 'percentageFormatted' => $this->configurationHelper->formatPercent($percentage, 2, true)]
        );
    }

    /**
     * @param list<string> $permissions
     */
    private function isGranted(array $permissions): bool
    {
        return array_all($permissions, fn(string $permission): bool => $this->security->isGranted($permission));
    }

    private function setPercentage(BackgroundJob $backgroundJob, int $percentage): void
    {
        $configuration = $this->configurationRepository->get();
        $configuration->setPercentage($backgroundJob, $percentage);

        $this->configurationRepository->save($configuration);
    }

    private function translate(string $message, BackgroundJob $backgroundJob): string
    {
        return ucfirst($this->configurationHelper->getTranslateLocale($message, ['command' => $backgroundJob->value]));
    }
}
