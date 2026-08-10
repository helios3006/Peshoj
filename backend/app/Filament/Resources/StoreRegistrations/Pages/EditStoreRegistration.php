<?php

namespace App\Filament\Resources\StoreRegistrations\Pages;

use App\Filament\Resources\StoreRegistrations\StoreRegistrationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStoreRegistration extends EditRecord
{
    protected static string $resource = StoreRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
