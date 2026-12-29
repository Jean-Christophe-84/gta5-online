<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\VehicleAcquisitionRepository;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class VehicleAcquisitionHelper extends AbstractReferenceHelper
{
    public function __construct(ConfigurationHelper $configurationHelper, RequestStack $requestStack, private VehicleAcquisitionRepository $vehicleAcquisitionRepository)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    protected function getReferenceRepository(): VehicleAcquisitionRepository
    {
        return $this->vehicleAcquisitionRepository;
    }
}
