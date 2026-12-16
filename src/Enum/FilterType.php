<?php

declare(strict_types=1);

namespace App\Enum;

enum FilterType
{
    case Choice;
    case Exclude;
    case Flag;
    case Id;
    case Ids;
    case Number;

    public function getDefault(): mixed
    {
        return match ($this) {
            self::Choice, self::Id      => 0,
            self::Exclude, self::Ids    => [],
            self::Flag, self::Number    => null
        };
    }
}
