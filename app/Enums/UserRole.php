<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Clerk = 'clerk';
    case Leader = 'leader';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Quản trị viên',
            self::Clerk => 'Văn thư',
            self::Leader => 'Lãnh đạo',
            self::Staff => 'Chuyên viên',
        };
    }
}
