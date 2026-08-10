<?php

namespace App\Filament\Resources\StoreRegistrations\Pages;

use App\Filament\Resources\StoreRegistrations\StoreRegistrationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStoreRegistrations extends ListRecords
{
    protected static string $resource = StoreRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
