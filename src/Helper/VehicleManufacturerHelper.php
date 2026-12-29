<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\VehicleManufacturerRepository;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class VehicleManufacturerHelper extends AbstractReferenceHelper
{
    public function __construct(ConfigurationHelper $configurationHelper, RequestStack $requestStack, private VehicleManufacturerRepository $vehicleManufacturerRepository)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    protected function getReferenceRepository(): VehicleManufacturerRepository
    {
        return $this->vehicleManufacturerRepository;
    }
}
