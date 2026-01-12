<?php

namespace App\Enums;

enum UserTypeEnum: int
{
    case COMMON = 0;
    case MERCHANT = 1;

    public function label(): string
    {
        return match ($this) {
            self::COMMON => 'Usuario',
            self::MERCHANT => 'Logista'
        };
    }
}
