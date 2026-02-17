<?php

namespace App\Filament\Resources\ProductVariants\Schemas;

use App\Models\ProductVariant;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductVariantForm
{
    public static function configure(Schema $schema, bool $showProductSelect = true, bool $isCreation = false): Schema
    {
        return $schema
            ->components([
                Section::make('Variant Information')
                    ->schema([
                        Select::make('product_id')
                            ->label('Product')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull()
                            ->visible($showProductSelect),
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Variant Name')
                                    ->required()
                                    ->maxLength(255)
                                    ->helperText('e.g., 128GB Black, Size M, etc.'),
                                TextInput::make('sku')
                                    ->label('SKU')
                                    ->required()
                                    ->unique(table: ProductVariant::class, ignoreRecord: ! $isCreation)
                                    ->maxLength(255)
                                    ->helperText('Unique identifier for this variant'),
                            ]),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive variants won\'t show up in the storefront'),
                    ]),
                Section::make('Variant Attributes')
                    ->schema([
                        KeyValue::make('attributes')
                            ->label('Attributes')
                            ->keyLabel('Property')
                            ->valueLabel('Value')
                            ->helperText('Add custom attributes like color, size, storage, etc.')
                            ->reorderable(),
                    ])
                    ->collapsible(),
            ]);
    }

    /**
     * @return array<\Filament\Schemas\Components\Component>
     */
    public static function schema(bool $isCreation = false): array
    {
        return [
            Section::make('Variant Information')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('name')
                                ->label('Variant Name')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('sku')
                                ->label('SKU')
                                ->required()
                                ->unique(
                                    table: ProductVariant::class,
                                    ignoreRecord: ! $isCreation
                                )
                                ->maxLength(255),
                        ]),
                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                ]),
            Section::make('Variant Attributes')
                ->schema([
                    KeyValue::make('attributes')
                        ->reorderable(),
                ])
                ->collapsible(),
        ];
    }
}
