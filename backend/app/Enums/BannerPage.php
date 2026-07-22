<?php

namespace App\Enums;

enum BannerPage: string
{
    case DEALS = 'deals';
    case TRENDING = 'trending';

    public function label(): string
    {
        return match ($this) {
            self::DEALS => 'Deals',
            self::TRENDING => 'Trending',
        };
    }
}
