<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use App\Support\IconLibrary;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;
    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';
    protected static ?string $navigationGroup = 'Catalog & Inventory';
    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_products'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Category')->tabs([
                Forms\Components\Tabs\Tab::make('General')->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Forms\Set $set, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                    Forms\Components\TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true),
                    Forms\Components\Select::make('parent_id')
                        ->label('Parent Category')
                        ->relationship('parent', 'name')
                        ->searchable()
                        ->preload()
                        ->placeholder('None (Top-level Category)'),
                    Forms\Components\Select::make('icon')
                        ->label('Font Icon (Search 1,500+ Free Lucide Icons)')
                        ->searchable()
                        ->allowHtml()
                        ->options(fn () => IconLibrary::popularOptions())
                        ->getSearchResultsUsing(fn (string $search) => IconLibrary::search($search, 40))
                        ->getOptionLabelUsing(fn ($value) => $value ? IconLibrary::renderOptionHtml((string) $value) : null)
                        ->placeholder('Search e.g. laptop, shirt, phone, watch, camera...')
                        ->helperText('Free MIT Lucide icon set — search by keyword to preview & pick. Used on storefront when no custom thumbnail is uploaded.'),
                    Forms\Components\FileUpload::make('image')
                        ->label('Category Thumbnail Image (Optional)')
                        ->image()
                        ->directory('categories')
                        ->disk('public')
                        ->imageEditor()
                        ->helperText('Recommended: 400×400px square image. Overrides the font icon on homepage tiles when uploaded.'),
                    Forms\Components\FileUpload::make('banner_image')
                        ->label('Category Archive Banner')
                        ->image()
                        ->directory('categories/banners')
                        ->disk('public')
                        ->helperText('Recommended: 1400×360px wide banner'),
                    Forms\Components\Textarea::make('description')
                        ->label('Short Intro (2 lines under H1)')
                        ->rows(2)
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('sort_order')
                        ->numeric()
                        ->default(0),
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\Toggle::make('is_active')->label('Active')->default(true),
                        Forms\Components\Toggle::make('is_featured')->label('Featured on Homepage')->default(false),
                        Forms\Components\Toggle::make('show_in_nav')->label('Show in Header Menu')->default(false),
                    ]),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('SEO Content & FAQs')->schema([
                    Forms\Components\RichEditor::make('seo_content')
                        ->label('Bottom Archive SEO Buying Guide')
                        ->columnSpanFull(),
                    Forms\Components\Repeater::make('faq_items')
                        ->label('Category FAQs (Auto FAQPage JSON-LD Schema)')
                        ->schema([
                            Forms\Components\TextInput::make('question')->required(),
                            Forms\Components\Textarea::make('answer')->rows(2)->required(),
                        ])
                        ->collapsible()
                        ->columnSpanFull(),
                ]),

                Forms\Components\Tabs\Tab::make('SEO Meta')->schema([
                    Forms\Components\Group::make()->relationship('seoMeta')->schema([
                        Forms\Components\TextInput::make('meta_title')->maxLength(65),
                        Forms\Components\Textarea::make('meta_description')->maxLength(165),
                        Forms\Components\TextInput::make('focus_keywords'),
                        Forms\Components\TextInput::make('canonical_url'),
                        Forms\Components\Toggle::make('is_indexable')->default(true),
                    ])->columns(2),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Thumbnail')
                    ->square()
                    ->disk('public'),
                Tables\Columns\TextColumn::make('icon')
                    ->label('Icon')
                    ->html()
                    ->formatStateUsing(fn ($state) => $state ? IconLibrary::renderOptionHtml((string) $state) : '—'),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('parent.name')->label('Parent')->placeholder('—'),
                Tables\Columns\TextColumn::make('products_count')->counts('products')->label('Products')->badge(),
                Tables\Columns\ToggleColumn::make('is_featured')->label('Featured'),
                Tables\Columns\ToggleColumn::make('show_in_nav')->label('Header Bar'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
                Tables\Columns\TextColumn::make('sort_order')->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_featured'),
                Tables\Filters\TernaryFilter::make('show_in_nav'),
                Tables\Filters\TernaryFilter::make('is_active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
