<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\TitleUpdateRepository;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class TitleUpdateHelper extends AbstractReferenceHelper
{
    public function __construct(ConfigurationHelper $configurationHelper, RequestStack $requestStack, private TitleUpdateRepository $titleUpdateRepository)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    protected function getReferenceRepository(): TitleUpdateRepository
    {
        return $this->titleUpdateRepository;
    }
}
