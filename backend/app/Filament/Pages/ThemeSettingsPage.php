<?php

namespace App\Filament\Pages;

use App\Models\IntegrationSetting;
use App\Services\IntegrationConfigService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ThemeSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-paint-brush';
    protected static ?string $navigationGroup = 'Payments & Settings';
    protected static ?string $navigationLabel = 'Theme, Logo & Favicon';
    protected static ?string $title = 'Website Theme, Logo & Favicon';
    protected static ?int $navigationSort = 0;
    protected static string $view = 'filament.pages.theme-settings-page';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_integrations'));
    }

    public static function defaults(): array
    {
        return [
            'site_name' => 'TechHaat BD',
            'logo_light' => null,
            'logo_dark' => null,
            'favicon' => null,
            'header_bg' => '#0B0B0B',
            'primary_color' => '#F97316',
            'primary_hover' => '#EA580C',
            'accent_secondary' => '#7C3AED',
            'body_bg' => '#FFFFFF',
            'surface_bg' => '#F8F9FA',
            'badge_success_bg' => '#DCFCE7',
            'badge_success_text' => '#16A34A',
        ];
    }

    public function mount(): void
    {
        $row = IntegrationSetting::where('key', 'store_theme')->first();
        $saved = array_merge(self::defaults(), $row?->public_config ?? []);
        $this->form->fill($saved);
    }

    public function applyPreset(string $preset): void
    {
        $presets = [
            'default_orange' => [
                'header_bg' => '#0B0B0B',
                'primary_color' => '#F97316',
                'primary_hover' => '#EA580C',
                'accent_secondary' => '#7C3AED',
                'body_bg' => '#FFFFFF',
                'surface_bg' => '#F8F9FA',
                'badge_success_bg' => '#DCFCE7',
                'badge_success_text' => '#16A34A',
            ],
            'emerald' => [
                'header_bg' => '#071F18',
                'primary_color' => '#10B981',
                'primary_hover' => '#059669',
                'accent_secondary' => '#06B6D4',
                'body_bg' => '#FFFFFF',
                'surface_bg' => '#F0FDF9',
                'badge_success_bg' => '#DCFCE7',
                'badge_success_text' => '#15803D',
            ],
            'royal_indigo' => [
                'header_bg' => '#0F172A',
                'primary_color' => '#6366F1',
                'primary_hover' => '#4F46E5',
                'accent_secondary' => '#EC4899',
                'body_bg' => '#FFFFFF',
                'surface_bg' => '#F8FAFC',
                'badge_success_bg' => '#DCFCE7',
                'badge_success_text' => '#16A34A',
            ],
            'crimson' => [
                'header_bg' => '#111111',
                'primary_color' => '#EF4444',
                'primary_hover' => '#DC2626',
                'accent_secondary' => '#F59E0B',
                'body_bg' => '#FFFFFF',
                'surface_bg' => '#FEF2F2',
                'badge_success_bg' => '#DCFCE7',
                'badge_success_text' => '#16A34A',
            ],
            'ocean_blue' => [
                'header_bg' => '#0B1220',
                'primary_color' => '#2563EB',
                'primary_hover' => '#1D4ED8',
                'accent_secondary' => '#06B6D4',
                'body_bg' => '#FFFFFF',
                'surface_bg' => '#F0F7FF',
                'badge_success_bg' => '#DCFCE7',
                'badge_success_text' => '#16A34A',
            ],
        ];

        if (isset($presets[$preset])) {
            $current = $this->form->getRawState();
            $this->form->fill(array_merge($current, $presets[$preset]));
            Notification::make()->title('Preset loaded — click "Save Theme & Branding" to apply live!')->info()->send();
        }
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Brand Identity, Logo & Favicon')
                    ->description('Upload your storefront & admin panel logos and browser tab favicon.')
                    ->schema([
                        Forms\Components\TextInput::make('site_name')
                            ->label('Store / Brand Name')
                            ->required()
                            ->maxLength(80)
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('logo_light')
                            ->label('Header / Footer Logo (For Dark Backgrounds)')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->helperText('Recommended: PNG/SVG with transparent background (e.g., 220×56px).'),
                        Forms\Components\FileUpload::make('logo_dark')
                            ->label('Invoice / Light-BG Logo (Optional)')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->helperText('Used on light backgrounds and printed invoices.'),
                        Forms\Components\FileUpload::make('favicon')
                            ->label('Website Favicon (Browser Tab Icon)')
                            ->disk('public')
                            ->directory('branding')
                            ->acceptedFileTypes(['image/png', 'image/x-icon', 'image/vnd.microsoft.icon', 'image/svg+xml', 'image/webp'])
                            ->helperText('Recommended: Square 64×64 PNG, SVG, or .ICO file.')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Global Website Color Theme')
                    ->description('These colors dynamically re-theme your entire Next.js storefront AND Admin Panel immediately after saving.')
                    ->schema([
                        Forms\Components\ColorPicker::make('header_bg')->label('Header, Footer & Admin Sidebar')->required(),
                        Forms\Components\ColorPicker::make('primary_color')->label('Primary Accent (Buttons / CTAs / Badges)')->required(),
                        Forms\Components\ColorPicker::make('primary_hover')->label('Primary Accent Hover')->required(),
                        Forms\Components\ColorPicker::make('accent_secondary')->label('Gradient End Color')->required(),
                        Forms\Components\ColorPicker::make('body_bg')->label('Website Background Canvas')->required(),
                        Forms\Components\ColorPicker::make('surface_bg')->label('Card / Soft Section Background')->required(),
                        Forms\Components\ColorPicker::make('badge_success_bg')->label('Save / In-Stock Badge Background')->required(),
                        Forms\Components\ColorPicker::make('badge_success_text')->label('Save / In-Stock Badge Text')->required(),
                    ])->columns(4),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        IntegrationSetting::updateOrCreate(
            ['key' => 'store_theme'],
            [
                'group' => 'store',
                'label' => 'Website Theme, Logo & Favicon',
                'is_enabled' => true,
                'is_default' => true,
                'mode' => 'live',
                'public_config' => $state,
                'sort_order' => 2,
            ]
        );

        // Keep store_info name synced
        if (! empty($state['site_name'])) {
            $storeInfo = IntegrationSetting::where('key', 'store_info')->first();
            if ($storeInfo) {
                $pub = $storeInfo->public_config ?? [];
                $pub['store_name'] = $state['site_name'];
                $storeInfo->update(['public_config' => $pub]);
            }
        }

        app(IntegrationConfigService::class)->forgetCache();

        Notification::make()
            ->title('Theme, Logo & Favicon Saved!')
            ->body('Refresh your storefront and admin panel to see the new branding & colors live.')
            ->success()
            ->send();
    }
}
