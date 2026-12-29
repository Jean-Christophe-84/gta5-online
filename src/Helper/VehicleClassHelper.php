<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\VehicleClassRepository;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class VehicleClassHelper extends AbstractReferenceHelper
{
    public function __construct(ConfigurationHelper $configurationHelper, RequestStack $requestStack, private VehicleClassRepository $vehicleClassRepository)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    protected function getReferenceRepository(): VehicleClassRepository
    {
        return $this->vehicleClassRepository;
    }
}
