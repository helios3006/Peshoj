<?php

namespace App\Filament\Resources\ProductPrices\Tables;

use App\Enums\ProductCondition;
use App\Enums\StockStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPrice;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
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
                TextColumn::make('product.name')
                    ->label('Product')
                    ->searchable()
                    ->sortable()
                    ->description(fn (ProductPrice $record): string => $record->product->name),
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
                        Select::make('product_id')
                            ->label('Product')
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search): array {
                                return Product::where('name', 'like', "%{$search}%")
                                    ->orWhere('brand', 'like', "%{$search}%")
                                    ->orWhere('model', 'like', "%{$search}%")
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(function (Product $product) {
                                        return [$product->id => $product->name];
                                    })
                                    ->all();
                            })
                            ->getOptionLabelUsing(function ($value): ?string {
                                $product = Product::find($value);

                                return $product?->name;
                            })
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
                                TextInput::make('sku')
                                    ->label('SKU')
                                    ->maxLength(255),
                            ])
                            ->createOptionUsing(function (array $data): int {
                                return Product::create([
                                    'name' => $data['name'],
                                    'slug' => \Illuminate\Support\Str::slug($data['name']),
                                    'category_id' => $data['category_id'],
                                    'brand' => $data['brand'] ?? null,
                                    'model' => $data['model'] ?? null,
                                    'sku' => $data['sku'] ?? null,
                                ])->getKey();
                            })
                            ->required()
                            ->searchPrompt('Search by product name, brand, or model...')
                            ->helperText('Select the correct product to match this scraped price to, or create a new one.'),
                    ])
                    ->fillForm(fn (ProductPrice $record): array => [
                        'product_id' => $record->product_id,
                    ])
                    ->action(function (ProductPrice $record, array $data): void {
                        // Check if there's already a price from this store for the target product
                        $existingPrice = ProductPrice::where('product_id', $data['product_id'])
                            ->where('store_id', $record->store_id)
                            ->where('id', '!=', $record->id)
                            ->first();

                        if ($existingPrice) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot match product')
                                ->body('This product already has a price from the same store. Each store can only have one price per product.')
                                ->send();

                            return;
                        }

                        $record->update([
                            'product_id' => $data['product_id'],
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Product matched successfully')
                            ->body('The scraped product has been matched to the selected product.')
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
                            Select::make('product_id')
                                ->label('Product')
                                ->searchable()
                                ->getSearchResultsUsing(function (string $search): array {
                                    return Product::where('name', 'like', "%{$search}%")
                                        ->orWhere('brand', 'like', "%{$search}%")
                                        ->orWhere('model', 'like', "%{$search}%")
                                        ->limit(50)
                                        ->get()
                                        ->mapWithKeys(function (Product $product) {
                                            return [$product->id => $product->name];
                                        })
                                        ->all();
                                })
                                ->getOptionLabelUsing(function ($value): ?string {
                                    $product = Product::find($value);

                                    return $product?->name;
                                })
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
                                    TextInput::make('sku')
                                        ->label('SKU')
                                        ->maxLength(255),
                                ])
                                ->createOptionUsing(function (array $data): int {
                                    return Product::create([
                                        'name' => $data['name'],
                                        'slug' => \Illuminate\Support\Str::slug($data['name']),
                                        'category_id' => $data['category_id'],
                                        'brand' => $data['brand'] ?? null,
                                        'model' => $data['model'] ?? null,
                                        'sku' => $data['sku'] ?? null,
                                    ])->getKey();
                                })
                                ->required()
                                ->searchPrompt('Search by product name, brand, or model...')
                                ->helperText('All selected scraped prices will be matched to this product.'),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $successCount = 0;
                            $skippedCount = 0;
                            $skippedStores = [];

                            $records->each(function (ProductPrice|Model $record) use ($data, &$successCount, &$skippedCount, &$skippedStores) {
                                if (! $record instanceof ProductPrice) {
                                    return;
                                }

                                // Check if there's already a price from this store for the target product
                                $existingPrice = ProductPrice::where('product_id', $data['product_id'])
                                    ->where('store_id', $record->store_id)
                                    ->where('id', '!=', $record->id)
                                    ->first();

                                if ($existingPrice) {
                                    $skippedCount++;
                                    $skippedStores[] = $record->store->name ?? 'Unknown Store';

                                    return;
                                }

                                $record->update([
                                    'product_id' => $data['product_id'],
                                ]);
                                $successCount++;
                            });

                            if ($successCount > 0) {
                                Notification::make()
                                    ->success()
                                    ->title('Products matched successfully')
                                    ->body($successCount.' scraped price(s) have been matched to the selected product.'.($skippedCount > 0 ? ' '.$skippedCount.' skipped due to duplicate store.' : ''))
                                    ->send();
                            }

                            if ($skippedCount > 0 && $successCount === 0) {
                                Notification::make()
                                    ->warning()
                                    ->title('No products matched')
                                    ->body('All selected prices were skipped because this product already has prices from these stores: '.implode(', ', array_unique($skippedStores)))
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
