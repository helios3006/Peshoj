<?php

namespace App\Filament\Resources\StoreRegistrations\Schemas;

use App\Enums\StoreRegistrationStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StoreRegistrationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Application')
                    ->schema([
                        TextInput::make('store_name')
                            ->label('Store name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('website_url')
                            ->label('Website')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('contact_name')
                            ->label('Contact name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('contact_email')
                            ->label('Contact email')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        TextInput::make('contact_phone')
                            ->label('Contact phone')
                            ->maxLength(50),
                        TextInput::make('category')
                            ->maxLength(255),
                        Textarea::make('message')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Review')
                    ->schema([
                        Select::make('status')
                            ->options(collect(StoreRegistrationStatus::cases())
                                ->mapWithKeys(fn (StoreRegistrationStatus $status) => [$status->value => $status->label()]))
                            ->default(StoreRegistrationStatus::PENDING->value)
                            ->required(),
                        Textarea::make('admin_notes')
                            ->label('Internal notes')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
