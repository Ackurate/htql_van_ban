<?php

namespace App\Enums;

enum DocumentType: string
{
    case Incoming = 'incoming';
    case Outgoing = 'outgoing';
    case Internal = 'internal';

    public function label(): string
    {
        return match ($this) {
            self::Incoming => 'Văn bản đến',
            self::Outgoing => 'Văn bản đi',
            self::Internal => 'Văn bản nội bộ',
        };
    }
}
