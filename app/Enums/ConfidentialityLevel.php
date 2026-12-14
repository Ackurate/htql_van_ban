<?php

namespace App\Enums;

enum ConfidentialityLevel: string
{
    case Normal = 'normal';
    case Confidential = 'confidential';
    case Secret = 'secret';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Thường',
            self::Confidential => 'Mật',
            self::Secret => 'Tối mật',
        };
    }
}
