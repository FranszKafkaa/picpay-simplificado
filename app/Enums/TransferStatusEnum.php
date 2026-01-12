<?php

namespace App\Enums;

enum TransferStatusEnum: int implements LabelEnums
{
    case COMPLETED = 1;
    case DENIED = 2;

    public function label(): string
    {
        return match ($this) {
            self::DENIED => 'Negado',
            self::COMPLETED => 'Completa'
        };
    }
}
