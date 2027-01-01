<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttributeResource\Pages;
use App\Models\Attribute;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class AttributeResource extends Resource
{
    protected static ?string $model = Attribute::class;
    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static ?string $navigationGroup = 'Catalog & Inventory';
    protected static ?string $navigationLabel = 'Attributes (Color/Size/RAM)';
    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_products'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required()->live(onBlur: true)
                ->afterStateUpdated(fn ($state, Forms\Set $set, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
            Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
            Forms\Components\Select::make('display_type')
                ->options(['pill' => 'Text Pill (Size/Storage/RAM)', 'color' => 'Color Swatch', 'select' => 'Dropdown'])
                ->default('pill')
                ->required(),
            Forms\Components\Toggle::make('is_filterable')->label('Show in Shop Filters')->default(true),
            Forms\Components\Repeater::make('values')
                ->relationship()
                ->schema([
                    Forms\Components\TextInput::make('value')->required()->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('slug', Str::slug((string) $state))),
                    Forms\Components\TextInput::make('slug')->required(),
                    Forms\Components\ColorPicker::make('color_hex')->label('Color (optional)'),
                    Forms\Components\TextInput::make('sort_order')->numeric()->default(0),
                ])
                ->columns(4)
                ->columnSpanFull()
                ->addActionLabel('Add Attribute Value'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            Tables\Columns\TextColumn::make('name')->searchable()->weight('bold'),
            Tables\Columns\TextColumn::make('display_type')->badge(),
            Tables\Columns\TextColumn::make('values_count')->counts('values')->label('Values'),
            Tables\Columns\ToggleColumn::make('is_filterable'),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAttributes::route('/'),
            'create' => Pages\CreateAttribute::route('/create'),
            'edit' => Pages\EditAttribute::route('/{record}/edit'),
        ];
    }
}
