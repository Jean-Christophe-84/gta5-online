<?php

declare(strict_types=1);

namespace App\Helper;

use App\Repository\DeliveryMethodRepository;
use Symfony\Component\HttpFoundation\RequestStack;

readonly class DeliveryMethodHelper extends AbstractReferenceHelper
{
    public function __construct(ConfigurationHelper $configurationHelper, RequestStack $requestStack, private DeliveryMethodRepository $deliveryMethodRepository)
    {
        parent::__construct($configurationHelper, $requestStack);
    }

    protected function getReferenceRepository(): DeliveryMethodRepository
    {
        return $this->deliveryMethodRepository;
    }
}
