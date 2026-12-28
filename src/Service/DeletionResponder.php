<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\JsonResponse;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Markup;

readonly class DeletionResponder
{
    public function __construct(private Environment $twig)
    {
    }

    /**
     * @param array{blockers: list<array{count: int, names: list<mixed>, type: string}>, warnings?: list<string>} $deletion
     *
     * @throws LoaderError|RuntimeError|SyntaxError
     */
    public function json(string $body, array $deletion): JsonResponse
    {
        return new JsonResponse(
            [
                'deletable' => empty($deletion['blockers']),
                'success' => true,
                'template' => $this->twig->render(
                    '_partial/deletion.html.twig',
                    ['blockers' => $deletion['blockers'], 'body' => new Markup($body, 'UTF-8'), 'warnings' => $deletion['warnings'] ?? []]
                ),
            ]
        );
    }
}
