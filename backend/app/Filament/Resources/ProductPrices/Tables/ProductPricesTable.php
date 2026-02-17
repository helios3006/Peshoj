<?php

namespace App\Filament\Resources\ProductPrices\Tables;

use App\Enums\ProductCondition;
use App\Enums\StockStatus;
use App\Filament\Resources\ProductVariants\Schemas\ProductVariantForm;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductVariant;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class ProductPricesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('store.name')
                    ->label('Store')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('productVariant.product.name')
                    ->label('Product')
                    ->searchable()
                    ->sortable()
                    ->description(fn (ProductPrice $record): string => $record->productVariant->name),
                TextColumn::make('price')
                    ->money(fn (ProductPrice $record): string => $record->currency->code)
                    ->sortable(),
                TextColumn::make('original_price')
                    ->money(fn (ProductPrice $record): string => $record->currency->code)
                    ->placeholder('N/A')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('stock_status')
                    ->badge()
                    ->color(fn (StockStatus $state): string => $state->color())
                    ->formatStateUsing(fn (StockStatus $state): string => $state->label())
                    ->toggleable(),
                IconColumn::make('is_available')
                    ->boolean()
                    ->toggleable(),
                TextColumn::make('last_checked_at')
                    ->label('Last Checked')
                    ->dateTime()
                    ->sortable()
                    ->since()
                    ->toggleable(),
                TextColumn::make('product_url')
                    ->label('URL')
                    ->limit(50)
                    ->url(fn (ProductPrice $record): string => $record->product_url)
                    ->openUrlInNewTab()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('condition')
                    ->badge()
                    ->color(fn (ProductCondition $state): string => $state->color())
                    ->formatStateUsing(fn (ProductCondition $state): string => $state->label())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('store')
                    ->relationship('store', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('stock_status')
                    ->options([
                        'in_stock' => 'In Stock',
                        'out_of_stock' => 'Out of Stock',
                        'limited_stock' => 'Limited Stock',
                        'unknown' => 'Unknown',
                    ]),
                TernaryFilter::make('is_available')
                    ->label('Availability')
                    ->placeholder('All prices')
                    ->trueLabel('Available only')
                    ->falseLabel('Unavailable only'),
            ])
            ->recordActions([
                Action::make('match')
                    ->label('Re-match')
                    ->icon(Heroicon::Link)
                    ->color('primary')
                    ->schema([
                        Select::make('product_variant_id')
                            ->label('Product Variant')
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search): array {
                                return ProductVariant::with('product')
                                    ->whereHas('product', function ($query) use ($search) {
                                        $query->where('name', 'like', "%{$search}%");
                                    })
                                    ->orWhere('name', 'like', "%{$search}%")
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(function (ProductVariant $variant) {
                                        return [
                                            $variant->id => "{$variant->product->name} - {$variant->name}",
                                        ];
                                    })
                                    ->all();
                            })
                            ->getOptionLabelUsing(function ($value): ?string {
                                $variant = ProductVariant::with('product')->find($value);

                                return $variant ? "{$variant->product->name} - {$variant->name}" : null;
                            })
                            ->createOptionForm([
                                Select::make('product_id')
                                    ->label('Product')
                                    ->options(Product::pluck('name', 'id'))
                                    ->searchable()
                                    ->required()
                                    ->createOptionForm([
                                        TextInput::make('name')
                                            ->required()
                                            ->maxLength(255),
                                        Select::make('category_id')
                                            ->label('Category')
                                            ->options(Category::pluck('name', 'id'))
                                            ->searchable()
                                            ->preload()
                                            ->required(),
                                        TextInput::make('brand')
                                            ->maxLength(255),
                                        TextInput::make('model')
                                            ->maxLength(255),
                                    ])
                                    ->createOptionUsing(function (array $data): int {
                                        return Product::create([
                                            'name' => $data['name'],
                                            'slug' => \Illuminate\Support\Str::slug($data['name']),
                                            'category_id' => $data['category_id'],
                                            'brand' => $data['brand'] ?? null,
                                            'model' => $data['model'] ?? null,
                                        ])->getKey();
                                    }),
                                ...ProductVariantForm::configure(new Schema(), showProductSelect: false, isCreation: true)->getComponents(),
                            ])
                            ->createOptionUsing(function (array $data): int {
                                return ProductVariant::create([
                                    'product_id' => $data['product_id'],
                                    'name' => $data['name'],
                                    'sku' => $data['sku'],
                                    'is_active' => $data['is_active'] ?? true,
                                    'attributes' => $data['attributes'] ?? null,
                                ])->getKey();
                            })
                            ->required()
                            ->searchPrompt('Search by product or variant name...')
                            ->helperText('Select the correct product variant to match this scraped product to, or create a new one.'),
                    ])
                    ->fillForm(fn (ProductPrice $record): array => [
                        'product_variant_id' => $record->product_variant_id,
                    ])
                    ->action(function (ProductPrice $record, array $data): void {
                        // Check if there's already a price from this store for the target variant
                        $existingPrice = ProductPrice::where('product_variant_id', $data['product_variant_id'])
                            ->where('store_id', $record->store_id)
                            ->where('id', '!=', $record->id)
                            ->first();

                        if ($existingPrice) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot match product')
                                ->body('This variant already has a price from the same store. Each store can only have one price per variant.')
                                ->send();

                            return;
                        }

                        $record->update([
                            'product_variant_id' => $data['product_variant_id'],
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Product matched successfully')
                            ->body('The scraped product has been matched to the selected variant.')
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkMatch')
                        ->label('Match Selected')
                        ->icon(Heroicon::Link)
                        ->color('primary')
                        ->schema([
                            Select::make('product_variant_id')
                                ->label('Product Variant')
                                ->searchable()
                                ->getSearchResultsUsing(function (string $search): array {
                                    return ProductVariant::with('product')
                                        ->whereHas('product', function ($query) use ($search) {
                                            $query->where('name', 'like', "%{$search}%");
                                        })
                                        ->orWhere('name', 'like', "%{$search}%")
                                        ->limit(50)
                                        ->get()
                                        ->mapWithKeys(function (ProductVariant $variant) {
                                            return [
                                                $variant->id => "{$variant->product->name} - {$variant->name}",
                                            ];
                                        })
                                        ->all();
                                })
                                ->getOptionLabelUsing(function ($value): ?string {
                                    $variant = ProductVariant::with('product')->find($value);

                                    return $variant ? "{$variant->product->name} - {$variant->name}" : null;
                                })
                                ->createOptionForm([
                                    Select::make('product_id')
                                        ->label('Product')
                                        ->options(Product::pluck('name', 'id'))
                                        ->searchable()
                                        ->required()
                                        ->createOptionForm([
                                            TextInput::make('name')
                                                ->required()
                                                ->maxLength(255),
                                            Select::make('category_id')
                                                ->label('Category')
                                                ->options(Category::pluck('name', 'id'))
                                                ->searchable()
                                                ->preload()
                                                ->required(),
                                            TextInput::make('brand')
                                                ->maxLength(255),
                                            TextInput::make('model')
                                                ->maxLength(255),
                                        ])
                                        ->createOptionUsing(function (array $data): int {
                                            return Product::create([
                                                'name' => $data['name'],
                                                'slug' => \Illuminate\Support\Str::slug($data['name']),
                                                'category_id' => $data['category_id'],
                                                'brand' => $data['brand'] ?? null,
                                                'model' => $data['model'] ?? null,
                                            ])->getKey();
                                        }),
                                    ...ProductVariantForm::configure(new Schema(), showProductSelect: false, isCreation: true)->getComponents(),
                                ])
                                ->createOptionUsing(function (array $data): int {
                                    return ProductVariant::create([
                                        'product_id' => $data['product_id'],
                                        'name' => $data['name'],
                                        'sku' => $data['sku'],
                                        'is_active' => $data['is_active'] ?? true,
                                        'attributes' => $data['attributes'] ?? null,
                                    ])->getKey();
                                })
                                ->required()
                                ->searchPrompt('Search by product or variant name...')
                                ->helperText('All selected scraped products will be matched to this variant.'),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $successCount = 0;
                            $skippedCount = 0;
                            $skippedStores = [];

                            $records->each(function (ProductPrice|Model $record) use ($data, &$successCount, &$skippedCount, &$skippedStores) {
                                if (! $record instanceof ProductPrice) {
                                    return;
                                }

                                // Check if there's already a price from this store for the target variant
                                $existingPrice = ProductPrice::where('product_variant_id', $data['product_variant_id'])
                                    ->where('store_id', $record->store_id)
                                    ->where('id', '!=', $record->id)
                                    ->first();

                                if ($existingPrice) {
                                    $skippedCount++;
                                    $skippedStores[] = $record->store->name ?? 'Unknown Store';

                                    return;
                                }

                                $record->update([
                                    'product_variant_id' => $data['product_variant_id'],
                                ]);
                                $successCount++;
                            });

                            if ($successCount > 0) {
                                Notification::make()
                                    ->success()
                                    ->title('Products matched successfully')
                                    ->body($successCount.' scraped product(s) have been matched to the selected variant.'.($skippedCount > 0 ? ' '.$skippedCount.' skipped due to duplicate store.' : ''))
                                    ->send();
                            }

                            if ($skippedCount > 0 && $successCount === 0) {
                                Notification::make()
                                    ->warning()
                                    ->title('No products matched')
                                    ->body('All selected products were skipped because this variant already has prices from these stores: '.implode(', ', array_unique($skippedStores)))
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('last_checked_at', 'desc');
    }
}
