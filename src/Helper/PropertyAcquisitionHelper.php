<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\PropertyAcquisitionRepository;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class PropertyAcquisitionHelper extends AbstractReferenceHelper
{
    public function __construct(ConfigurationHelper $configurationHelper, RequestStack $requestStack, private PropertyAcquisitionRepository $propertyAcquisitionRepository)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    protected function getReferenceRepository(): PropertyAcquisitionRepository
    {
        return $this->propertyAcquisitionRepository;
    }
}
