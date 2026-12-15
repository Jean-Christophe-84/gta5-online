<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::RESPONSE)]
readonly class ContentSecurityPolicyListener
{
    const array DIRECTIVES = [
        'base-uri'        => "'self'",
        'connect-src'     => "'self'",
        'default-src'     => "'self'",
        'font-src'        => "'self'",
        'form-action'     => "'self'",
        'frame-ancestors' => "'none'",
        'frame-src'       => self::TURNSTILE,
        'img-src'         => "'self' data:",
        'object-src'      => "'none'",
        'script-src'      => "'self' " . self::TURNSTILE,
        'style-src'       => "'self' 'unsafe-inline'",
        'style-src-attr'  => "'unsafe-inline'"
    ];
    const string TURNSTILE = 'https://challenges.cloudflare.com';

    public function __construct(#[Autowire(param: 'kernel.environment')] private string $environment)
    {
    }

    public function __invoke(ResponseEvent $event): void
    {
        $response = $event->getResponse();

        if (!$event->isMainRequest() || $response->headers->has('Content-Security-Policy')
            || ($this->environment === 'dev' && $response->getStatusCode() >= 400)
        ) {
            return;
        }

        $response->headers->set(
            'Content-Security-Policy',
            implode('; ', array_map(fn(string $directive, string $sources): string => $directive . ' ' . $sources, array_keys(self::DIRECTIVES), self::DIRECTIVES))
        );
    }
}
