<?php

namespace App\Filament\Pages;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductCsvService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;

class ProductCsvPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-tray';
    protected static ?string $navigationGroup = 'Catalog & Inventory';
    protected static ?string $navigationLabel = 'CSV Import / Export';
    protected static ?string $title = 'Product CSV Import & Export';
    protected static ?int $navigationSort = 2;
    protected static string $view = 'filament.pages.product-csv-page';

    public ?array $data = [
        'csv_file' => null,
        'mode' => 'upsert',
        'auto_create_relations' => true,
        'update_seo_and_images' => true,
    ];

    public ?array $importSummary = null;

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_products') || $u->can('manage_inventory'));
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Upload Product CSV File')
                    ->description('Upload a UTF-8 CSV containing all product fields, dynamic attr:* attributes, categories/sub-categories, variations (JSON), specifications, and SEO meta.')
                    ->schema([
                        Forms\Components\FileUpload::make('csv_file')
                            ->label('CSV File (.csv)')
                            ->disk('local')
                            ->directory('imports/products')
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                            ->maxSize(20480)
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Radio::make('mode')
                            ->label('Import Mode')
                            ->options([
                                'upsert' => 'Create new & update existing products (matched by SKU, slug, or ID)',
                                'create_only' => 'Create new products only (skip existing SKUs)',
                            ])
                            ->default('upsert')
                            ->required(),
                        Forms\Components\Toggle::make('auto_create_relations')
                            ->label('Auto-create missing categories, sub-categories, brands & attributes')
                            ->default(true),
                        Forms\Components\Toggle::make('update_seo_and_images')
                            ->label('Overwrite images & SEO meta on existing products')
                            ->default(true),
                    ]),
            ])
            ->statePath('data');
    }

    public function import(): void
    {
        $state = $this->form->getState();
        $storedPath = $state['csv_file'] ?? null;

        if (! $storedPath) {
            Notification::make()->title('Please upload a CSV file first.')->danger()->send();

            return;
        }

        $service = app(ProductCsvService::class);
        $absPath = $service->resolveUploadedPath($storedPath);

        $summary = $service->importFromFile(
            $absPath,
            (string) ($state['mode'] ?? 'upsert'),
            (bool) ($state['auto_create_relations'] ?? true),
            (bool) ($state['update_seo_and_images'] ?? true),
        );

        // Clean up temporary uploaded file
        try {
            Storage::disk('local')->delete($storedPath);
        } catch (\Throwable) {
        }

        $this->importSummary = $summary;
        $this->form->fill([
            'csv_file' => null,
            'mode' => $state['mode'] ?? 'upsert',
            'auto_create_relations' => $state['auto_create_relations'] ?? true,
            'update_seo_and_images' => $state['update_seo_and_images'] ?? true,
        ]);

        if (empty($summary['errors'])) {
            Notification::make()
                ->title('CSV Import Completed!')
                ->body("Created: {$summary['created']}, Updated: {$summary['updated']}, Skipped: {$summary['skipped']}.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('CSV Import Completed with Some Errors')
                ->body("Created: {$summary['created']}, Updated: {$summary['updated']}, Skipped: {$summary['skipped']} (" . count($summary['errors']) . ' error(s)). See report below.')
                ->warning()
                ->send();
        }
    }

    public function getStats(): array
    {
        return [
            'total_products' => Product::count(),
            'active_products' => Product::where('is_active', true)->count(),
            'with_variants' => Product::where('has_variants', true)->count(),
            'emi_products' => Product::where('is_emi_available', true)->count(),
            'total_attributes' => Attribute::count(),
            'total_categories' => Category::count(),
            'headers' => app(ProductCsvService::class)->getHeaders(),
            'attributes' => Attribute::with('values')->orderBy('sort_order')->get(),
        ];
    }
}
