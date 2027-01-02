<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Category;
use App\Models\Product;
use App\Services\SeoSitemapService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationGroup = 'Catalog & Inventory';
    protected static ?int $navigationSort = 1;

    public static function storefrontUrl(Product $record): string
    {
        $siteUrl = rtrim((string) (app(SeoSitemapService::class)->getConfig()['site_url'] ?? env('FRONTEND_URL', 'http://localhost:3000')), '/');

        return "{$siteUrl}/product/{$record->slug}";
    }

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_products') || $u->can('manage_inventory'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Product Details')->tabs([
                Forms\Components\Tabs\Tab::make('General')->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Forms\Set $set, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                    Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('sku')->required()->unique(ignoreRecord: true),
                    Forms\Components\Select::make('category_id')
                        ->label('Primary Category / Sub-Category')
                        ->options(function () {
                            $cats = Category::with('parent')->orderBy('sort_order')->get();
                            $out = [];
                            foreach ($cats as $c) {
                                $out[$c->id] = $c->parent ? "{$c->parent->name} › {$c->name}" : $c->name;
                            }
                            asort($out);

                            return $out;
                        })
                        ->searchable()
                        ->preload()
                        ->required()
                        ->createOptionForm([
                            Forms\Components\TextInput::make('name')
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('slug', Str::slug((string) $state))),
                            Forms\Components\TextInput::make('slug')->required()->unique('categories', 'slug'),
                            Forms\Components\Select::make('parent_id')
                                ->label('Parent Category (leave empty for top-level)')
                                ->options(fn () => Category::whereNull('parent_id')->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->placeholder('None — Create as Parent Category'),
                            Forms\Components\Toggle::make('is_active')->default(true),
                            Forms\Components\Toggle::make('is_featured')->default(false),
                            Forms\Components\Toggle::make('show_in_nav')->default(false),
                        ])
                        ->createOptionUsing(fn (array $data) => Category::create($data)->id),
                    Forms\Components\Select::make('brand_id')
                        ->label('Brand')
                        ->relationship('brand', 'name')
                        ->searchable()
                        ->preload()
                        ->createOptionForm([
                            Forms\Components\TextInput::make('name')
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('slug', Str::slug((string) $state))),
                            Forms\Components\TextInput::make('slug')->required()->unique('brands', 'slug'),
                            Forms\Components\Toggle::make('is_active')->default(true),
                        ]),
                    Forms\Components\Select::make('categories')
                        ->label('Sub-Categories & Additional Categories')
                        ->relationship('categories', 'name')
                        ->getOptionLabelFromRecordUsing(fn (Category $record) => $record->parent ? "{$record->parent->name} › {$record->name}" : $record->name)
                        ->multiple()
                        ->preload()
                        ->searchable()
                        ->helperText('Assign this product to sub-categories (e.g., Smartphones › iPhone) or multiple categories.'),
                    Forms\Components\Textarea::make('short_description')->rows(2)->columnSpanFull(),
                    Forms\Components\RichEditor::make('description')->columnSpanFull(),
                    Forms\Components\Textarea::make('search_keywords')
                        ->label('Bangla / Banglish Search Keywords')
                        ->helperText('e.g., iphone 16 mobile আইফোন মোবাইল ফোন')
                        ->rows(2)
                        ->columnSpanFull(),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('Images & Gallery')->schema([
                    Forms\Components\FileUpload::make('thumbnail')
                        ->label('Main Thumbnail Image')
                        ->image()
                        ->disk('public')
                        ->directory('products')
                        ->imageEditor()
                        ->helperText('Main image shown on cards and listings (recommended: 800×800px square).')
                        ->columnSpanFull(),
                    Forms\Components\Repeater::make('images')
                        ->label('Product Gallery Images')
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->reorderable()
                        ->schema([
                            Forms\Components\FileUpload::make('path')
                                ->label('Image')
                                ->image()
                                ->disk('public')
                                ->directory('products/gallery')
                                ->required()
                                ->columnSpan(2),
                            Forms\Components\TextInput::make('alt_text')
                                ->label('SEO Alt Text')
                                ->placeholder('Product front view'),
                            Forms\Components\Toggle::make('is_primary')
                                ->label('Primary'),
                        ])
                        ->columns(4)
                        ->addActionLabel('Add Gallery Image')
                        ->collapsible()
                        ->columnSpanFull(),
                ]),

                Forms\Components\Tabs\Tab::make('Pricing & Stock')->schema([
                    Forms\Components\TextInput::make('regular_price')->numeric()->prefix('৳')->required(),
                    Forms\Components\TextInput::make('sale_price')->numeric()->prefix('৳')->helperText('Leave empty if no discount'),
                    Forms\Components\TextInput::make('cost_price')->numeric()->prefix('৳'),
                    Forms\Components\TextInput::make('stock_quantity')->numeric()->default(0)->required(),
                    Forms\Components\TextInput::make('low_stock_threshold')->numeric()->default(5),
                    Forms\Components\TextInput::make('weight_kg')->numeric()->default(0.5),
                    Forms\Components\Toggle::make('is_active')->default(true),
                    Forms\Components\Toggle::make('is_featured'),
                    Forms\Components\Toggle::make('is_exclusive'),
                    Forms\Components\Toggle::make('is_trending'),
                    Forms\Components\Toggle::make('is_pre_order'),
                    Forms\Components\Toggle::make('is_emi_available')
                        ->label('EMI Available')
                        ->helperText('Shows the "Buy on EMI" button & Bank EMI calculator modal on this product page.'),
                    Forms\Components\Toggle::make('has_variants')
                        ->label('Has Variations')
                        ->helperText('Automatically turned ON when you add variations in the next tab.'),
                    Forms\Components\Select::make('attributeValues')
                        ->label('Filter Attributes (Color / Storage / RAM)')
                        ->relationship('attributeValues', 'value')
                        ->multiple()
                        ->preload()
                        ->searchable()
                        ->columnSpanFull(),
                ])->columns(3),

                Forms\Components\Tabs\Tab::make('Variations & Pricing')
                    ->badge(fn (?Product $record) => $record ? (string) $record->variants()->count() : null)
                    ->schema([
                        Forms\Components\Placeholder::make('variant_hint')
                            ->hiddenLabel()
                            ->content('Add size, color, storage, or model variations with their own SKU, regular/sale price, stock, and variation-specific image. Selecting a variation on the storefront automatically swaps the price and product image.'),
                        Forms\Components\Repeater::make('variants')
                            ->label('Product Variations')
                            ->relationship()
                            ->schema([
                                Forms\Components\FileUpload::make('image')
                                    ->label('Variation Image')
                                    ->image()
                                    ->disk('public')
                                    ->directory('products/variants')
                                    ->imageEditor()
                                    ->columnSpan(2),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('title')
                                        ->label('Variation Label')
                                        ->placeholder('e.g., 256GB / Desert Orange')
                                        ->required(),
                                    Forms\Components\TextInput::make('sku')
                                        ->label('Variation SKU')
                                        ->placeholder('e.g., TH-IP16-256-ORG')
                                        ->required()
                                        ->unique('product_variants', 'sku', ignoreRecord: true),
                                    Forms\Components\TextInput::make('regular_price')
                                        ->label('Regular Price')
                                        ->numeric()
                                        ->prefix('৳')
                                        ->required(),
                                    Forms\Components\TextInput::make('sale_price')
                                        ->label('Sale Price')
                                        ->numeric()
                                        ->prefix('৳'),
                                    Forms\Components\TextInput::make('stock_quantity')
                                        ->label('Stock Qty')
                                        ->numeric()
                                        ->default(0)
                                        ->required(),
                                    Forms\Components\TextInput::make('weight_kg')
                                        ->label('Weight (kg)')
                                        ->numeric()
                                        ->placeholder('Optional'),
                                ])->columnSpan(4),
                                Forms\Components\KeyValue::make('attributes')
                                    ->label('Variation Attributes (optional)')
                                    ->keyLabel('Attribute (e.g. color, storage)')
                                    ->valueLabel('Value (e.g. Black, 256GB)')
                                    ->columnSpan(5),
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Active')
                                    ->default(true)
                                    ->columnSpan(1),
                            ])
                            ->columns(6)
                            ->itemLabel(fn (array $state): ?string => ($state['title'] ?? 'New Variation') . (isset($state['regular_price']) ? " — ৳{$state['regular_price']}" : ''))
                            ->addActionLabel('Add Variation')
                            ->collapsible()
                            ->cloneable()
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Tabs\Tab::make('Specs & Warranty')->schema([
                    Forms\Components\KeyValue::make('specifications')->columnSpanFull(),
                    Forms\Components\Textarea::make('warranty_info')->columnSpanFull(),
                    Forms\Components\TextInput::make('delivery_note')->columnSpanFull(),
                ]),

                Forms\Components\Tabs\Tab::make('SEO Meta')->schema([
                    Forms\Components\Group::make()->relationship('seoMeta')->schema([
                        Forms\Components\TextInput::make('meta_title')->maxLength(65)->helperText('Target ≤ 60 chars'),
                        Forms\Components\Textarea::make('meta_description')->maxLength(165)->helperText('Target ≤ 160 chars'),
                        Forms\Components\TextInput::make('focus_keywords'),
                        Forms\Components\TextInput::make('canonical_url'),
                        Forms\Components\TextInput::make('image_alt'),
                        Forms\Components\Toggle::make('is_indexable')->default(true)->label('Indexable (index/noindex)'),
                    ])->columns(2),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('thumbnail')->disk('public')->square(),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('bold')->limit(38),
                Tables\Columns\TextColumn::make('sku')->searchable(),
                Tables\Columns\TextColumn::make('category.name')->badge(),
                Tables\Columns\TextColumn::make('variants_count')->counts('variants')->label('Variants')->badge()->color('info'),
                Tables\Columns\TextColumn::make('regular_price')->formatStateUsing(fn ($state) => '৳' . number_format((float) $state)),
                Tables\Columns\TextColumn::make('sale_price')->formatStateUsing(fn ($state) => $state ? '৳' . number_format((float) $state) : '—'),
                Tables\Columns\TextColumn::make('stock_quantity')->badge()->color(fn (int $state) => $state <= 5 ? 'danger' : 'success')->sortable(),
                Tables\Columns\ToggleColumn::make('is_emi_available')->label('EMI'),
                Tables\Columns\ToggleColumn::make('is_active'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')->relationship('category', 'name'),
                Tables\Filters\TernaryFilter::make('is_emi_available')->label('EMI Available'),
                Tables\Filters\TernaryFilter::make('has_variants'),
                Tables\Filters\TernaryFilter::make('is_featured'),
            ])
            ->actions([
                Tables\Actions\Action::make('view_product')
                    ->label('View Product')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('info')
                    ->url(fn (Product $record): string => static::storefrontUrl($record))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('export_selected_csv')
                        ->label('Export Selected CSV')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('info')
                        ->action(fn ($records) => app(\App\Services\ProductCsvService::class)->streamExport(
                            'selected',
                            $records->pluck('id')->all()
                        )),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
