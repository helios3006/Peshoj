<?php

namespace App\Filament\Resources\Stores\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class StoreForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Store Information')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('website_url')
                            ->url()
                            ->required()
                            ->placeholder('https://example.com'),
                        TextInput::make('logo_url')
                            ->url()
                            ->placeholder('https://example.com/logo.png'),
                        TextInput::make('country')
                            ->required()
                            ->default('US')
                            ->maxLength(2),
                    ])
                    ->columns(2),

                Section::make('Affiliate Settings')
                    ->schema([
                        TextInput::make('affiliate_id'),
                        TextInput::make('commission_rate')
                            ->numeric()
                            ->suffix('%')
                            ->minValue(0)
                            ->maxValue(100),
                    ])
                    ->columns(2)
                    ->collapsible(),

                Section::make('Scraping Configuration')
                    ->schema([
                        Toggle::make('is_active')
                            ->default(true),
                        TextInput::make('scraping_priority')
                            ->numeric()
                            ->default(5)
                            ->minValue(1)
                            ->maxValue(10)
                            ->helperText('1 = highest priority, 10 = lowest'),
                        DateTimePicker::make('last_scraped_at')
                            ->disabled()
                            ->dehydrated(false),
                    ])
                    ->columns(2)
                    ->collapsible(),
            ]);
    }
}
