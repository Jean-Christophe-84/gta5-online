<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\CustomizationRepository;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class CustomizationHelper extends AbstractReferenceHelper
{
    public function __construct(ConfigurationHelper $configurationHelper, RequestStack $requestStack, private CustomizationRepository $customizationRepository)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    protected function getReferenceRepository(): CustomizationRepository
    {
        return $this->customizationRepository;
    }
}
