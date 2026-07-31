<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Services\ProductCopywriterService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Throwable;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateAiDescription')
                ->label('Gjenero përshkrim me AI')
                ->icon(Heroicon::Sparkles)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Ky veprim thërret Claude API dhe rishkruan përshkrimin AI të produktit.')
                ->action(function (ProductCopywriterService $copywriter) {
                    /** @var Product $record */
                    $record = $this->record;

                    try {
                        $aiDescription = $copywriter->generate($record);
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Gjenerimi dështoi')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();

                        return;
                    }

                    $record->update([
                        'ai_description' => $aiDescription,
                        'ai_description_generated_at' => now(),
                    ]);

                    Notification::make()
                        ->title('Përshkrimi AI u gjenerua me sukses')
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
        ];
    }
}
