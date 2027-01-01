<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;
    protected static ?string $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationGroup = 'Content & CMS';
    protected static ?string $navigationLabel = 'Homepage & Site Banners';
    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_banners_sales'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Banner Details')->schema([
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(160),
                Forms\Components\Select::make('placement')
                    ->label('Banner Position')
                    ->options([
                        'hero_slider' => 'Homepage Hero Slider (Left 70%)',
                        'hero_side_top' => 'Homepage Side Banner — Top Right',
                        'hero_side_bottom' => 'Homepage Side Banner — Bottom Right',
                        'mid_page' => 'Homepage Mid-Page Full-Width Banner',
                        'shop_top' => 'Shop Archive Top Banner',
                        'product_promo' => 'Single Product Promo Banner',
                        'product_bottom' => 'Single Product Bottom Banner',
                        'blog_sidebar' => 'Blog Sidebar Banner',
                    ])
                    ->required()
                    ->searchable(),
                Forms\Components\TextInput::make('subtitle')
                    ->maxLength(255)
                    ->columnSpanFull(),
                Forms\Components\FileUpload::make('image')
                    ->label('Desktop Banner Image')
                    ->image()
                    ->disk('public')
                    ->directory('banners')
                    ->imageEditor()
                    ->required()
                    ->helperText('Recommended: Hero 1080×500px, Side 480×240px, Mid-page 1400×260px'),
                Forms\Components\FileUpload::make('mobile_image')
                    ->label('Mobile Banner Image (Optional)')
                    ->image()
                    ->disk('public')
                    ->directory('banners/mobile'),
                Forms\Components\TextInput::make('link_url')
                    ->label('Click Link URL')
                    ->placeholder('/shop or /product/iphone-16-pro-max-official'),
                Forms\Components\TextInput::make('cta_text')
                    ->label('Button Text (CTA)')
                    ->placeholder('Shop Now'),
                Forms\Components\TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active (Show on Website)')
                    ->default(true),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('image')->disk('public')->width(100)->height(48),
                Tables\Columns\TextColumn::make('title')->searchable()->weight('bold')->limit(35),
                Tables\Columns\TextColumn::make('placement')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'hero_slider' => 'Hero Slider',
                        'hero_side_top' => 'Side Top',
                        'hero_side_bottom' => 'Side Bottom',
                        'mid_page' => 'Mid-Page',
                        'blog_sidebar' => 'Blog Sidebar',
                        default => ucwords(str_replace('_', ' ', $state)),
                    }),
                Tables\Columns\TextColumn::make('cta_text')->label('CTA')->placeholder('—'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
                Tables\Columns\TextColumn::make('sort_order')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('placement')->options([
                    'hero_slider' => 'Hero Slider',
                    'hero_side_top' => 'Side Top',
                    'hero_side_bottom' => 'Side Bottom',
                    'mid_page' => 'Mid-Page',
                    'shop_top' => 'Shop Top',
                    'product_promo' => 'Product Promo',
                    'product_bottom' => 'Product Bottom',
                    'blog_sidebar' => 'Blog Sidebar',
                ]),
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
            'index' => Pages\ListBanners::route('/'),
            'create' => Pages\CreateBanner::route('/create'),
            'edit' => Pages\EditBanner::route('/{record}/edit'),
        ];
    }
}
