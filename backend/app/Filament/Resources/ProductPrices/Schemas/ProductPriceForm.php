<?php

namespace App\Filament\Resources\ProductPrices\Schemas;

use App\Enums\ProductCondition;
use App\Enums\StockStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductPriceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_variant_id')
                    ->relationship('productVariant', 'name')
                    ->required(),
                Select::make('store_id')
                    ->relationship('store', 'name')
                    ->required(),
                Select::make('currency_id')
                    ->relationship('currency', 'name')
                    ->required(),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
                TextInput::make('original_price')
                    ->numeric()
                    ->prefix('$'),
                TextInput::make('product_url')
                    ->url()
                    ->required(),
                Select::make('stock_status')
                    ->enum(StockStatus::class)
                    ->default(StockStatus::UNKNOWN)
                    ->required(),
                Select::make('condition')
                    ->enum(ProductCondition::class)
                    ->default(ProductCondition::NEW)
                    ->required(),
                Toggle::make('is_available')
                    ->required(),
                DateTimePicker::make('last_checked_at'),
            ]);
    }
}
