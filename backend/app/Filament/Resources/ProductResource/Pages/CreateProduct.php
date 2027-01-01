<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterCreate(): void
    {
        if ($this->record->variants()->exists()) {
            $this->record->update(['has_variants' => true]);
        }
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Product created')
            ->body('Your product is now saved. Click below to view it live on the storefront.')
            ->actions([
                NotificationAction::make('view_product')
                    ->label('View Product')
                    ->url(ProductResource::storefrontUrl($this->record), shouldOpenInNewTab: true)
                    ->button(),
            ]);
    }
}
