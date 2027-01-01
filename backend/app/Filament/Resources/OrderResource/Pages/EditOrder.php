<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('print_invoice')
                ->label('Print Invoice')
                ->icon('heroicon-o-printer')
                ->color('primary')
                ->url(fn () => route('admin.invoices.print', $this->record))
                ->openUrlInNewTab(),
            Actions\Action::make('download_a4_pdf')
                ->label('A4 PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->url(fn () => route('admin.invoices.a4', $this->record))
                ->openUrlInNewTab(),
            Actions\Action::make('print_thermal')
                ->label('80mm POS')
                ->icon('heroicon-o-receipt-percent')
                ->color('gray')
                ->url(fn () => route('admin.invoices.thermal', $this->record))
                ->openUrlInNewTab(),
            Actions\Action::make('shipping_label')
                ->label('Shipping Label')
                ->icon('heroicon-o-tag')
                ->color('gray')
                ->url(fn () => route('admin.invoices.bulk-labels', ['ids' => $this->record->id]))
                ->openUrlInNewTab(),
            Actions\DeleteAction::make(),
        ];
    }
}
