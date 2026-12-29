<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\StorageLocationRepository;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class StorageLocationHelper extends AbstractReferenceHelper
{
    public function __construct(ConfigurationHelper $configurationHelper, RequestStack $requestStack, private StorageLocationRepository $storageLocationRepository)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    protected function getReferenceRepository(): StorageLocationRepository
    {
        return $this->storageLocationRepository;
    }
}
