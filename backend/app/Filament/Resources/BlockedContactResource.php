<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BlockedContactResource\Pages;
use App\Models\BlockedContact;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BlockedContactResource extends Resource
{
    protected static ?string $model = BlockedContact::class;
    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';
    protected static ?string $navigationGroup = 'Customers & Fraud';
    protected static ?string $navigationLabel = 'Phone & IP Blocklist';

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_blocked_contacts'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('type')->options(['phone' => 'Phone Number', 'ip' => 'IP Address'])->required()->default('phone'),
            Forms\Components\TextInput::make('value')->required()->placeholder('01XXXXXXXXX or IP'),
            Forms\Components\TextInput::make('reason')->columnSpanFull(),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('type')->badge(),
            Tables\Columns\TextColumn::make('value')->searchable()->weight('bold'),
            Tables\Columns\TextColumn::make('reason'),
            Tables\Columns\ToggleColumn::make('is_active'),
            Tables\Columns\TextColumn::make('created_at')->since(),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageBlockedContacts::route('/')];
    }
}
