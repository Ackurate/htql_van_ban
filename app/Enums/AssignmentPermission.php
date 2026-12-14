<?php

namespace App\Enums;

enum AssignmentPermission: string
{
    case View = 'view';
    case Process = 'process';
    case Approve = 'approve';

    public function label(): string
    {
        return match ($this) {
            self::View => 'Xem',
            self::Process => 'Xử lý',
            self::Approve => 'Phê duyệt',
        };
    }
}
