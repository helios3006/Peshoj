<?php

namespace App\Filament\Resources\StoreRegistrations;

use App\Filament\Resources\StoreRegistrations\Pages\CreateStoreRegistration;
use App\Filament\Resources\StoreRegistrations\Pages\EditStoreRegistration;
use App\Filament\Resources\StoreRegistrations\Pages\ListStoreRegistrations;
use App\Filament\Resources\StoreRegistrations\Schemas\StoreRegistrationForm;
use App\Filament\Resources\StoreRegistrations\Tables\StoreRegistrationsTable;
use App\Models\StoreRegistration;
use App\Policies\StoreRegistrationPolicy;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class StoreRegistrationResource extends Resource
{
    protected static ?string $model = StoreRegistration::class;

    protected static ?string $policy = StoreRegistrationPolicy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return StoreRegistrationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StoreRegistrationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStoreRegistrations::route('/'),
            'create' => CreateStoreRegistration::route('/create'),
            'edit' => EditStoreRegistration::route('/{record}/edit'),
        ];
    }
}
