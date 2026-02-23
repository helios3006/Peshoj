<?php

namespace App\Filament\Resources\ProductVariants\RelationManagers;

use App\Filament\Resources\ProductPrices\Schemas\ProductPriceForm;
use App\Filament\Resources\ProductPrices\Tables\ProductPricesTable;
use Filament\Actions\AssociateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductPricesRelationManager extends RelationManager
{
    protected static string $relationship = 'prices';

    protected static ?string $title = 'Scraped Prices';

    public function form(Schema $schema): Schema
    {
        return ProductPriceForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return ProductPricesTable::configure($table)->toolbarActions([])
            ->recordActions([EditAction::make(),])
            ->filters([
                SelectFilter::make('store')
                    ->relationship('store', 'name')
                    ->searchable()
                    ->preload(),
            ]);
    }
}
