<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\ModificationLocationRepository;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class ModificationLocationHelper extends AbstractReferenceHelper
{
    public function __construct(ConfigurationHelper $configurationHelper, RequestStack $requestStack, private ModificationLocationRepository $modificationLocationRepository)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    protected function getReferenceRepository(): ModificationLocationRepository
    {
        return $this->modificationLocationRepository;
    }
}
