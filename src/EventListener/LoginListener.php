<?php

namespace App\EventListener;

use App\Entity\LoginError;
use App\Entity\LoginSuccess;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

#[AsEventListener(event: LoginFailureEvent::class, method: 'onLoginFailure')]
#[AsEventListener(event: LoginSuccessEvent::class, method: 'onLoginSuccess')]
readonly class LoginListener
{
    public const int MAX_MAIL_LENGTH = 256;

    public function __construct(private BackupListener $backupListener, private EntityManagerInterface $entityManager)
    {
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $request = $event->getRequest();

        if ('login' !== $request->attributes->get('_route')) {
            return;
        }

        $loginError = new LoginError()
            ->setEmail(mb_substr(trim((string) $request->request->get('_username')), 0, self::MAX_MAIL_LENGTH))
            ->setDate()
            ->setIp((string) $request->getClientIp());

        $this->entityManager->persist($loginError);
        $this->backupListener->ignore(fn () => $this->entityManager->flush());
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();

        if ('login' !== $event->getRequest()->attributes->get('_route') || !$user instanceof User) {
            return;
        }

        $loginSuccess = new LoginSuccess()->setUser($user)->setDate()->setIp((string) $event->getRequest()->getClientIp());

        $this->entityManager->persist($loginSuccess);
        $this->backupListener->ignore(fn () => $this->entityManager->flush());
    }
}
