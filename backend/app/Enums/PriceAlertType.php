<?php

namespace App\Enums;

enum PriceAlertType: string
{
    case TARGET_PRICE = 'target_price';
    case PRICE_DROP = 'price_drop';
}
