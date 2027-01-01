<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DistrictResource\Pages;
use App\Models\District;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DistrictResource extends Resource
{
    protected static ?string $model = District::class;
    protected static ?string $navigationIcon = 'heroicon-o-map-pin';
    protected static ?string $navigationGroup = 'Payments & Settings';
    protected static ?string $navigationLabel = 'Delivery Zones (64 Districts)';
    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_delivery_zones'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('bn_name'),
            Forms\Components\TextInput::make('division')->required(),
            Forms\Components\Select::make('zone')->options([
                'inside_dhaka' => 'Inside Dhaka',
                'sub_dhaka' => 'Sub-Dhaka',
                'outside_dhaka' => 'Outside Dhaka',
            ])->required(),
            Forms\Components\TextInput::make('delivery_charge')->numeric()->prefix('৳')->required(),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            Tables\Columns\TextColumn::make('name')->searchable()->weight('bold'),
            Tables\Columns\TextColumn::make('bn_name'),
            Tables\Columns\TextColumn::make('division')->badge(),
            Tables\Columns\TextColumn::make('zone')->badge()->color(fn (string $state) => match ($state) {
                'inside_dhaka' => 'success',
                'sub_dhaka' => 'warning',
                default => 'info',
            }),
            Tables\Columns\TextColumn::make('delivery_charge')->formatStateUsing(fn ($state) => '৳' . number_format((float) $state))->sortable(),
            Tables\Columns\TextColumn::make('thanas_count')->counts('thanas')->label('Thanas'),
            Tables\Columns\ToggleColumn::make('is_active'),
        ])->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageDistricts::route('/')];
    }
}
