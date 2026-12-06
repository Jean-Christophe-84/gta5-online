<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\KernelEvents;
use Throwable;

#[AsEventListener(event: KernelEvents::TERMINATE)]
class AfterResponse
{
    /** @var callable[] */
    private array $tasks = [];

    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function add(callable $task): void
    {
        $this->tasks[] = $task;
    }

    public function __invoke(): void
    {
        foreach ($this->tasks as $task) {
            try {
                $task();
            } catch (Throwable $exception) {
                $this->logger->error('A task executed after the response failed', ['exception' => $exception]);
            }
        }

        $this->tasks = [];
    }
}
