<?php

namespace App\EventListener;

use App\Helper\BackupHelper;
use Closure;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Throwable;

class BackupListener
{
    public const array SKIPPED_COMMANDS = ['RemoveOldLoginsCommand', 'UserStatisticCommand'];

    private bool $isPending = false;

    /**
     * @param Closure(): BackupHelper $backupHelper
     */
    public function __construct(
        #[AutowireServiceClosure(BackupHelper::class)] private readonly Closure $backupHelper, private readonly LoggerInterface $logger
    ) {
    }

    #[AsEventListener(event: KernelEvents::TERMINATE, priority: -2048)]
    #[AsEventListener(event: ConsoleEvents::TERMINATE, priority: -2048)]
    public function onTerminate(TerminateEvent|ConsoleTerminateEvent $event): void
    {
        if (!$this->isPending) {
            return;
        }
        $this->isPending = false;

        if ($event instanceof ConsoleTerminateEvent && in_array($event->getCommand()?->getName(), self::SKIPPED_COMMANDS, true)) {
            return;
        }

        try {
            ($this->backupHelper)()->backup();
        } catch (Throwable $throwable) {
            $this->logger->critical('La sauvegarde de la base a échoué : ' . $throwable->getMessage(), ['exception' => $throwable]);
        }
    }

    public function ignore(callable $write): mixed
    {
        $isPending = $this->isPending;

        try {
            return $write();
        } finally {
            $this->isPending = $isPending;
        }
    }

    public function schedule(): void
    {
        $this->isPending = true;
    }
}
