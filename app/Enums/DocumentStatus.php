<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Bản nháp',
            self::PendingApproval => 'Chờ duyệt',
            self::Approved => 'Đang xử lý',
            self::Rejected => 'Từ chối',
            self::Archived => 'Hoàn thành',
        };
    }
}
