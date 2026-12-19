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
            self::Admin => 'Quản trị hệ thống',
            self::Clerk => 'Văn thư Trường',
            self::Leader => 'Lãnh đạo đơn vị',
            self::Staff => 'Cán bộ / Giảng viên',
        };
    }
}
