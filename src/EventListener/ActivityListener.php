<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\AfterResponse;
use DateTime;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::CONTROLLER)]
readonly class ActivityListener
{
    const int REFRESH_DELAY = 60;

    public function __construct(
        private AfterResponse $afterResponse, private BackupListener $backupListener, private Security $security, private UserRepository $userRepository
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        $user = $this->security->getUser();

        if (!$event->isMainRequest() || !$user instanceof User
            || ($user->getLastActivity() instanceof DateTime && $user->getLastActivity() > new DateTime('- ' . self::REFRESH_DELAY . ' seconds'))
        ) {
            return;
        }

        $userId = $user->id;

        $this->afterResponse->add(fn() => $this->backupListener->ignore(fn() => $this->userRepository->updateLastActivity($userId)));
    }
}
