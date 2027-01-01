<?php

namespace App\Filament\Pages;

use App\Models\IntegrationSetting;
use App\Services\Fraud\FraudCheckerManager;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class FraudShieldSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';
    protected static ?string $navigationGroup = 'Customers & Fraud';
    protected static ?string $navigationLabel = 'Fake Order / Fraud APIs';
    protected static ?string $title = 'Fake Order & Courier Fraud Shield (6 Providers)';
    protected static ?int $navigationSort = 4;
    protected static string $view = 'filament.pages.fraud-shield-settings-page';

    public ?array $data = [];
    public string $testPhone = '';
    public ?array $testResult = null;

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_blocked_contacts') || $u->can('manage_integrations'));
    }

    public function mount(): void
    {
        $row = IntegrationSetting::where('key', 'fraud_shield')->first();
        $creds = $row?->credentials ?? [];
        $settings = $row?->settings ?? [];
        $providers = $settings['providers'] ?? [];

        $fill = [
            'is_enabled' => (bool) ($row?->is_enabled ?? true),
            'default_provider' => $settings['default_provider'] ?? 'bdcourier',
            'fake_threshold_rate' => $settings['fake_threshold_rate'] ?? 50,
            'fake_min_cancels' => $settings['fake_min_cancels'] ?? 3,
        ];

        foreach (FraudCheckerManager::PROVIDERS as $key => $meta) {
            $fill["{$key}_enabled"] = (bool) ($providers[$key]['enabled'] ?? false);
            $fill["{$key}_api_key"] = $creds["{$key}_api_key"] ?? '';
            $fill["{$key}_api_secret"] = $creds["{$key}_api_secret"] ?? '';
            $fill["{$key}_endpoint_url"] = $providers[$key]['endpoint_url'] ?? $meta['default_url'];
        }

        $this->form->fill($fill);
    }

    public function form(Form $form): Form
    {
        $providerSections = [];
        foreach (FraudCheckerManager::PROVIDERS as $key => $meta) {
            $providerSections[] = Forms\Components\Section::make($meta['label'])
                ->schema([
                    Forms\Components\Toggle::make("{$key}_enabled")->label("Enable {$meta['label']}"),
                    Forms\Components\TextInput::make("{$key}_api_key")->label('API Key / Token (Encrypted)')->password()->revealable(),
                    Forms\Components\TextInput::make("{$key}_api_secret")->label('API Secret (Optional / Encrypted)')->password()->revealable(),
                    Forms\Components\TextInput::make("{$key}_endpoint_url")->label('API Endpoint URL')->url()->columnSpanFull(),
                ])
                ->columns(3)
                ->collapsible()
                ->collapsed($key !== 'bdcourier');
        }

        return $form
            ->schema([
                Forms\Components\Section::make('Global Fraud Detection Rules')
                    ->schema([
                        Forms\Components\Toggle::make('is_enabled')->label('Enable Fraud Shield System')->default(true),
                        Forms\Components\Select::make('default_provider')
                            ->label('Primary Fraud Check Provider')
                            ->options(collect(FraudCheckerManager::PROVIDERS)->mapWithKeys(fn ($v, $k) => [$k => $v['label']]))
                            ->required(),
                        Forms\Components\TextInput::make('fake_threshold_rate')
                            ->label('Flag FAKE if Success Rate Below (%)')
                            ->numeric()
                            ->default(50)
                            ->required(),
                        Forms\Components\TextInput::make('fake_min_cancels')
                            ->label('OR Total Cancels ≥')
                            ->numeric()
                            ->default(3)
                            ->required(),
                    ])->columns(4),

                ...$providerSections,
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $s = $this->form->getState();
        $credentials = [];
        $providers = [];

        foreach (FraudCheckerManager::PROVIDERS as $key => $meta) {
            $credentials["{$key}_api_key"] = trim((string) ($s["{$key}_api_key"] ?? ''));
            $credentials["{$key}_api_secret"] = trim((string) ($s["{$key}_api_secret"] ?? ''));
            $providers[$key] = [
                'enabled' => (bool) ($s["{$key}_enabled"] ?? false),
                'endpoint_url' => trim((string) ($s["{$key}_endpoint_url"] ?? $meta['default_url'])),
            ];
        }

        IntegrationSetting::updateOrCreate(
            ['key' => 'fraud_shield'],
            [
                'group' => 'fraud',
                'label' => 'Courier Fraud Shield (6 Providers)',
                'is_enabled' => (bool) ($s['is_enabled'] ?? true),
                'is_default' => true,
                'mode' => 'live',
                'credentials' => $credentials,
                'settings' => [
                    'default_provider' => $s['default_provider'],
                    'fake_threshold_rate' => (float) ($s['fake_threshold_rate'] ?? 50),
                    'fake_min_cancels' => (int) ($s['fake_min_cancels'] ?? 3),
                    'providers' => $providers,
                ],
                'sort_order' => 60,
            ]
        );

        Notification::make()->title('Fraud Shield API settings saved (keys encrypted)!')->success()->send();
    }

    public function runTestCheck(FraudCheckerManager $manager): void
    {
        if (trim($this->testPhone) === '') {
            Notification::make()->title('Enter a BD phone number to test.')->danger()->send();
            return;
        }

        $record = $manager->checkPhone($this->testPhone);
        $this->testResult = $record->toArray();
        Notification::make()
            ->title($record->badge_label)
            ->body("Checked via {$record->provider}: {$record->total_parcels} total, {$record->success_parcels} delivered, {$record->cancel_parcels} cancelled.")
            ->color($record->is_fake ? 'danger' : 'success')
            ->send();
    }
}
