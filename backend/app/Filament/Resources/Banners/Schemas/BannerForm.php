<?php

namespace App\Filament\Resources\Banners\Schemas;

use App\Enums\BannerPage;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Select::make('page')
                            ->options(collect(BannerPage::cases())
                                ->mapWithKeys(fn (BannerPage $page) => [$page->value => $page->label()]))
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->helperText('Setting a banner active deactivates any other banner for the same page.')
                            ->default(true),
                        FileUpload::make('image_path')
                            ->label('Image')
                            ->disk('public')
                            ->directory('banners')
                            ->image()
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('title')
                            ->maxLength(255),
                        TextInput::make('subtitle')
                            ->maxLength(255),
                        TextInput::make('cta_label')
                            ->label('Button label')
                            ->maxLength(255),
                        TextInput::make('cta_link')
                            ->label('Button link')
                            ->placeholder('/deals or https://example.com'),
                    ])
                    ->columns(2),
            ]);
    }
}
