<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\WeaponAcquisitionRepository;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class WeaponAcquisitionHelper extends AbstractReferenceHelper
{
    public function __construct(ConfigurationHelper $configurationHelper, RequestStack $requestStack, private WeaponAcquisitionRepository $weaponAcquisitionRepository)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    protected function getReferenceRepository(): WeaponAcquisitionRepository
    {
        return $this->weaponAcquisitionRepository;
    }
}
