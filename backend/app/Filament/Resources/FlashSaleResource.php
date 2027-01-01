<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FlashSaleResource\Pages;
use App\Models\FlashSale;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FlashSaleResource extends Resource
{
    protected static ?string $model = FlashSale::class;
    protected static ?string $navigationIcon = 'heroicon-o-bolt';
    protected static ?string $navigationGroup = 'Content & CMS';
    protected static ?string $navigationLabel = 'Happy Hour Flash Deals';
    protected static ?string $modelLabel = 'Flash Sale';
    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_banners_sales'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Timer & Campaign Settings')->schema([
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->default('Happy Hour Flash Deals')
                    ->placeholder('Happy Hour Flash Deals'),
                Forms\Components\TextInput::make('badge_text')
                    ->label('Badge Label')
                    ->default('Happy Hour')
                    ->placeholder('Happy Hour'),
                Forms\Components\Textarea::make('subtitle')
                    ->rows(2)
                    ->placeholder('Limited-time discounts up to 25% OFF — ends tonight!')
                    ->columnSpanFull(),
                Forms\Components\DateTimePicker::make('starts_at')
                    ->label('Start Date & Time')
                    ->required()
                    ->default(now())
                    ->seconds(false),
                Forms\Components\DateTimePicker::make('ends_at')
                    ->label('End Date & Time (Countdown Timer Target)')
                    ->required()
                    ->default(now()->addHours(24))
                    ->after('starts_at')
                    ->seconds(false)
                    ->helperText('The live HRS : MIN : SEC countdown on the homepage counts down to this exact time.'),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active (Show on Homepage)')
                    ->default(true)
                    ->columnSpanFull(),
            ])->columns(2),

            Forms\Components\Section::make('Flash Sale Products & Special Prices')->schema([
                Forms\Components\Repeater::make('items')
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->reorderable()
                    ->schema([
                        Forms\Components\Select::make('product_id')
                            ->label('Product')
                            ->options(fn () => Product::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state && ($p = Product::find($state))) {
                                    $set('flash_price', round($p->effective_price * 0.9, -1));
                                }
                            })
                            ->columnSpan(3),
                        Forms\Components\TextInput::make('flash_price')
                            ->label('Flash Price (৳)')
                            ->numeric()
                            ->prefix('৳')
                            ->required(),
                        Forms\Components\TextInput::make('stock_limit')
                            ->label('Deal Qty Limit')
                            ->numeric()
                            ->placeholder('20'),
                        Forms\Components\TextInput::make('sold_count')
                            ->label('Sold')
                            ->numeric()
                            ->default(0),
                    ])
                    ->columns(6)
                    ->addActionLabel('Add Product to Flash Sale')
                    ->collapsible()
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('badge_text')->badge()->color('primary'),
                Tables\Columns\TextColumn::make('items_count')->counts('items')->label('Products')->badge(),
                Tables\Columns\TextColumn::make('starts_at')->dateTime('d M Y, h:i A')->sortable(),
                Tables\Columns\TextColumn::make('ends_at')
                    ->label('Ends At (Timer)')
                    ->dateTime('d M Y, h:i A')
                    ->sortable()
                    ->description(fn (FlashSale $record) => $record->ends_at->isFuture() ? 'Ends ' . $record->ends_at->diffForHumans() : 'Expired'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
            ])
            ->actions([
                Tables\Actions\Action::make('extend_24h')
                    ->label('+24h Timer')
                    ->icon('heroicon-o-clock')
                    ->color('info')
                    ->action(function (FlashSale $record) {
                        $base = $record->ends_at->isFuture() ? $record->ends_at : now();
                        $record->update([
                            'ends_at' => $base->copy()->addHours(24),
                            'is_active' => true,
                        ]);
                        Notification::make()->title('Countdown extended by 24 hours!')->success()->send();
                    }),
                Tables\Actions\Action::make('end_now')
                    ->label('End Now')
                    ->icon('heroicon-o-stop')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (FlashSale $record) {
                        $record->update(['ends_at' => now(), 'is_active' => false]);
                        Notification::make()->title('Flash sale stopped.')->info()->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFlashSales::route('/'),
            'create' => Pages\CreateFlashSale::route('/create'),
            'edit' => Pages\EditFlashSale::route('/{record}/edit'),
        ];
    }
}
