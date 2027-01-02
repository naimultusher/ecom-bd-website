<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Services\ProductCsvService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export_csv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->url(fn (): string => route('admin.products.csv.export', ['scope' => 'all']))
                ->openUrlInNewTab(false),

            Actions\Action::make('import_csv')
                ->label('Import CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->modalHeading('Import Products from CSV')
                ->modalDescription(new HtmlString(
                    'Upload a UTF-8 CSV containing all product fields, dynamic <code>attr:*</code> attributes, variations (JSON), specs, and SEO meta. ' .
                    '<a href="' . e(route('admin.products.csv.template')) . '" class="font-bold text-orange-600 underline">Download Sample CSV Template</a>'
                ))
                ->form([
                    Forms\Components\FileUpload::make('csv_file')
                        ->label('CSV File (.csv)')
                        ->disk('local')
                        ->directory('imports/products')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                        ->maxSize(20480)
                        ->required(),
                    Forms\Components\Radio::make('mode')
                        ->label('Import Mode')
                        ->options([
                            'upsert' => 'Create new & update existing products (by SKU/slug/ID)',
                            'create_only' => 'Create new products only (skip existing)',
                        ])
                        ->default('upsert')
                        ->required(),
                    Forms\Components\Toggle::make('auto_create_relations')
                        ->label('Auto-create missing categories, brands & attributes')
                        ->default(true),
                    Forms\Components\Toggle::make('update_seo_and_images')
                        ->label('Overwrite images & SEO meta on existing products')
                        ->default(true),
                ])
                ->action(function (array $data): void {
                    $service = app(ProductCsvService::class);
                    $absPath = $service->resolveUploadedPath($data['csv_file']);

                    $summary = $service->importFromFile(
                        $absPath,
                        (string) ($data['mode'] ?? 'upsert'),
                        (bool) ($data['auto_create_relations'] ?? true),
                        (bool) ($data['update_seo_and_images'] ?? true),
                    );

                    try {
                        Storage::disk('local')->delete($data['csv_file']);
                    } catch (\Throwable) {
                    }

                    if (empty($summary['errors'])) {
                        Notification::make()
                            ->title('CSV Import Completed!')
                            ->body("Created: {$summary['created']}, Updated: {$summary['updated']}, Skipped: {$summary['skipped']}.")
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('CSV Import Completed with Errors')
                            ->body("Created: {$summary['created']}, Updated: {$summary['updated']}, Skipped: {$summary['skipped']}. First error: {$summary['errors'][0]}")
                            ->warning()
                            ->persistent()
                            ->send();
                    }
                }),

            Actions\CreateAction::make(),
        ];
    }
}
