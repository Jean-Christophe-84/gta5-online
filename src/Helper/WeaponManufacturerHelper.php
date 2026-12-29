<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\WeaponManufacturerRepository;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class WeaponManufacturerHelper extends AbstractReferenceHelper
{
    public function __construct(ConfigurationHelper $configurationHelper, RequestStack $requestStack, private WeaponManufacturerRepository $weaponManufacturerRepository)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    protected function getReferenceRepository(): WeaponManufacturerRepository
    {
        return $this->weaponManufacturerRepository;
    }
}
