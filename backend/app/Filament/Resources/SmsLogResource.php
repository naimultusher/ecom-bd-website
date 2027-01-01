<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SmsLogResource\Pages;
use App\Models\SmsLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SmsLogResource extends Resource
{
    protected static ?string $model = SmsLog::class;
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-ellipsis';
    protected static ?string $navigationGroup = 'Marketing & Comms';
    protected static ?string $navigationLabel = 'SMS Delivery Logs';
    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_marketing_sms'));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('phone')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('provider')->badge(),
                Tables\Columns\TextColumn::make('message')->limit(50)->tooltip(fn ($record) => $record->message),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'sent' => 'success',
                    'failed' => 'danger',
                    default => 'warning',
                }),
                Tables\Columns\TextColumn::make('provider_response')->limit(40)->label('Response'),
                Tables\Columns\TextColumn::make('created_at')->since(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'sent' => 'Sent',
                    'failed' => 'Failed',
                    'pending' => 'Pending',
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSmsLogs::route('/')];
    }
}
