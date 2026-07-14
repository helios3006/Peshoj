<?php

namespace App\Filament\Resources\Currencies\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CurrencyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        TextInput::make('code')
                            ->required()
                            ->maxLength(3)
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            ->placeholder('USD')
                            ->unique(ignoreRecord: true),
                        TextInput::make('name')
                            ->required()
                            ->placeholder('US Dollar'),
                        TextInput::make('symbol')
                            ->required()
                            ->placeholder('$'),
                        TextInput::make('exchange_rate_to_usd')
                            ->numeric()
                            ->default(1.0)
                            ->minValue(0)
                            ->step(0.000001)
                            ->helperText('1 USD = X of this currency'),
                        Toggle::make('is_active')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }
}
