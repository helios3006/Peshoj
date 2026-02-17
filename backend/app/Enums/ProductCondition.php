<?php

namespace App\Enums;

enum ProductCondition: string
{
    case NEW = 'new';
    case USED = 'used';
    case REFURBISHED = 'refurbished';

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'New',
            self::USED => 'Used',
            self::REFURBISHED => 'Refurbished',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NEW => 'success',
            self::USED => 'warning',
            self::REFURBISHED => 'info',
        };
    }
}
