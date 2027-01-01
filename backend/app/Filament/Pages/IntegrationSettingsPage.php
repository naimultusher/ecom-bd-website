<?php

namespace App\Filament\Pages;

use App\Models\IntegrationSetting;
use App\Services\IntegrationConfigService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class IntegrationSettingsPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms, InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Payments & Settings';
    protected static ?string $navigationLabel = 'Integration Hub';
    protected static ?string $title = 'Integrations Hub (AI, Payments, Couriers, SMS, WhatsApp)';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.integration-settings-page';

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_integrations'));
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(IntegrationSetting::query()->orderBy('sort_order'))
            ->columns([
                Tables\Columns\TextColumn::make('label')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('group')->badge()->formatStateUsing(fn (string $state) => strtoupper($state)),
                Tables\Columns\ToggleColumn::make('is_enabled')
                    ->label('Enabled')
                    ->afterStateUpdated(fn () => app(IntegrationConfigService::class)->forgetCache()),
                Tables\Columns\BadgeColumn::make('mode')
                    ->colors(['warning' => 'sandbox', 'success' => 'live']),
                Tables\Columns\IconColumn::make('is_default')->boolean()->label('Default'),
                Tables\Columns\TextColumn::make('updated_at')->since()->label('Updated'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('group')
                    ->options([
                        'store' => 'Store',
                        'payment' => 'Payments',
                        'courier' => 'Couriers',
                        'ai' => 'AI Chatbot',
                        'voice' => 'AI Voice Call',
                        'whatsapp' => 'WhatsApp Alert',
                        'sms' => 'BD SMS Gateways',
                        'marketing' => 'Marketing / Pixel',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('configure')
                    ->label('Configure')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('primary')
                    ->fillForm(fn (IntegrationSetting $record) => [
                        'is_enabled' => $record->is_enabled,
                        'is_default' => $record->is_default,
                        'mode' => $record->mode,
                        'credentials' => $record->credentials ?? [],
                        'public_config' => $record->public_config ?? [],
                        'settings' => $record->settings ?? [],
                    ])
                    ->form([
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\Toggle::make('is_enabled')->label('Enable Integration'),
                            Forms\Components\Toggle::make('is_default')->label('Set as Default'),
                            Forms\Components\Select::make('mode')->options(['sandbox' => 'Sandbox', 'live' => 'Live']),
                        ]),
                        Forms\Components\KeyValue::make('credentials')
                            ->label('Encrypted Credentials (API Keys / Passwords / Secrets)')
                            ->helperText('Stored encrypted using Laravel encrypted:array cast. Never exposed to frontend.'),
                        Forms\Components\KeyValue::make('public_config')
                            ->label('Public Frontend Config (Safe non-secret fields)'),
                        Forms\Components\KeyValue::make('settings')
                            ->label('Internal Settings (URLs, prompts, templates, rules)'),
                    ])
                    ->action(function (IntegrationSetting $record, array $data) {
                        $record->update($data);
                        app(IntegrationConfigService::class)->forgetCache();
                        Notification::make()->title("{$record->label} saved & cache cleared!")->success()->send();
                    }),
            ]);
    }
}
