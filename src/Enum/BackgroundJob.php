<?php

declare(strict_types=1);

namespace App\Enum;

enum BackgroundJob: string
{
    case PROPERTIES = 'properties';
    case PROMOTIONS = 'promotions';
    case VEHICLES   = 'vehicles';
    case WEAPONS    = 'weapons';

    public function getCommand(): string
    {
        return $this->value . ':' . $this->getAction();
    }

    public function getName(): string
    {
        return $this->value . '_' . $this->getAction();
    }

    private function getAction(): string
    {
        return $this === self::PROMOTIONS ? 'remove' : 'get';
    }
}
