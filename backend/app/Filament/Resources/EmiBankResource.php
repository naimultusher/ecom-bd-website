<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EmiBankResource\Pages;
use App\Models\EmiBank;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class EmiBankResource extends Resource
{
    protected static ?string $model = EmiBank::class;
    protected static ?string $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationGroup = 'Payments & Settings';
    protected static ?string $navigationLabel = 'EMI Banks & Plans';
    protected static ?string $modelLabel = 'EMI Bank';
    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_payments') || $u->can('manage_integrations'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Bank Details')->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Bank Name')
                    ->required()
                    ->placeholder('e.g., City Bank'),
                Forms\Components\TextInput::make('min_amount')
                    ->label('Minimum Eligible Amount (৳)')
                    ->numeric()
                    ->prefix('৳')
                    ->default(5000)
                    ->required(),
                Forms\Components\FileUpload::make('logo')
                    ->label('Bank Logo (Optional)')
                    ->image()
                    ->disk('public')
                    ->directory('emi-banks')
                    ->helperText('PNG/SVG/WebP logo displayed in the storefront EMI modal.'),
                Forms\Components\Grid::make(2)->schema([
                    Forms\Components\TextInput::make('sort_order')
                        ->numeric()
                        ->default(0),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                ]),
            ])->columns(2),

            Forms\Components\Section::make('EMI Tenures & Interest Rates')->schema([
                Forms\Components\Repeater::make('plans')
                    ->relationship()
                    ->schema([
                        Forms\Components\TextInput::make('months')
                            ->label('Months (Tenure)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(60)
                            ->required()
                            ->placeholder('3, 6, 9, 12, 18, 24, 36'),
                        Forms\Components\TextInput::make('interest_rate')
                            ->label('Interest / Charge (%)')
                            ->numeric()
                            ->step('0.01')
                            ->suffix('%')
                            ->default(0.00)
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ])
                    ->columns(3)
                    ->addActionLabel('Add EMI Tenure Plan')
                    ->itemLabel(fn (array $state): ?string => isset($state['months']) ? "{$state['months']} Months — " . ($state['interest_rate'] ?? 0) . '%' : 'New Plan')
                    ->collapsible()
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('logo')->disk('public')->square()->defaultImageUrl(null),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('min_amount')->label('Min Amount')->formatStateUsing(fn ($state) => '৳' . number_format((float) $state)),
                Tables\Columns\TextColumn::make('plans_count')->counts('plans')->label('Plans')->badge()->color('primary'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
                Tables\Columns\TextColumn::make('sort_order')->sortable(),
            ])
            ->filters([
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
            'index' => Pages\ListEmiBanks::route('/'),
            'create' => Pages\CreateEmiBank::route('/create'),
            'edit' => Pages\EditEmiBank::route('/{record}/edit'),
        ];
    }
}
