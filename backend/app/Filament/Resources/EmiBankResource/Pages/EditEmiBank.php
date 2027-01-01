<?php

namespace App\Filament\Resources\EmiBankResource\Pages;

use App\Filament\Resources\EmiBankResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEmiBank extends EditRecord
{
    protected static string $resource = EmiBankResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
