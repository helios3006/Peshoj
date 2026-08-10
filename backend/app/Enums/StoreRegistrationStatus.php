<?php

namespace App\Enums;

enum StoreRegistrationStatus: string
{
    case PENDING = 'pending';
    case CONTACTED = 'contacted';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::CONTACTED => 'Contacted',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING => 'warning',
            self::CONTACTED => 'info',
            self::APPROVED => 'success',
            self::REJECTED => 'danger',
        };
    }
}
