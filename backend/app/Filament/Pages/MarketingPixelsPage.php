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

class MarketingPixelsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';
    protected static ?string $navigationGroup = 'Marketing & Comms';
    protected static ?string $navigationLabel = 'Marketing Pixels & Tags';
    protected static ?string $title = 'Marketing Pixels, Analytics & Server-Side Tracking';
    protected static ?int $navigationSort = 2;
    protected static string $view = 'filament.pages.marketing-pixels-page';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_marketing_sms') || $u->can('manage_integrations'));
    }

    public function mount(): void
    {
        $load = fn (string $key) => IntegrationSetting::where('key', $key)->first();

        $meta = $load('meta_pixel');
        $gtm = $load('google_tag_manager');
        $ga4 = $load('google_analytics_4');
        $gads = $load('google_ads');
        $tiktok = $load('tiktok_pixel');
        $snap = $load('snapchat_pixel');
        $pin = $load('pinterest_tag');
        $clarity = $load('microsoft_clarity');
        $custom = $load('custom_tracking_scripts');

        $this->form->fill([
            'meta_enabled' => (bool) ($meta?->is_enabled ?? false),
            'meta_pixel_id' => $meta?->public_config['pixel_id'] ?? '',
            'meta_capi_token' => $meta?->credentials['capi_access_token'] ?? '',
            'meta_test_code' => $meta?->settings['test_event_code'] ?? '',

            'gtm_enabled' => (bool) ($gtm?->is_enabled ?? false),
            'gtm_container_id' => $gtm?->public_config['container_id'] ?? '',

            'ga4_enabled' => (bool) ($ga4?->is_enabled ?? false),
            'ga4_measurement_id' => $ga4?->public_config['measurement_id'] ?? '',
            'ga4_api_secret' => $ga4?->credentials['api_secret'] ?? '',

            'gads_enabled' => (bool) ($gads?->is_enabled ?? false),
            'gads_conversion_id' => $gads?->public_config['conversion_id'] ?? '',
            'gads_conversion_label' => $gads?->public_config['conversion_label'] ?? '',

            'tiktok_enabled' => (bool) ($tiktok?->is_enabled ?? false),
            'tiktok_pixel_id' => $tiktok?->public_config['pixel_id'] ?? '',
            'tiktok_access_token' => $tiktok?->credentials['access_token'] ?? '',
            'tiktok_test_code' => $tiktok?->settings['test_event_code'] ?? '',

            'snap_enabled' => (bool) ($snap?->is_enabled ?? false),
            'snap_pixel_id' => $snap?->public_config['pixel_id'] ?? '',

            'pin_enabled' => (bool) ($pin?->is_enabled ?? false),
            'pin_tag_id' => $pin?->public_config['tag_id'] ?? '',

            'clarity_enabled' => (bool) ($clarity?->is_enabled ?? false),
            'clarity_project_id' => $clarity?->public_config['project_id'] ?? '',

            'custom_enabled' => (bool) ($custom?->is_enabled ?? false),
            'custom_head_script' => $custom?->public_config['head_script'] ?? '',
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Meta Pixel & Conversions API (Facebook / Instagram)')
                    ->description('Track PageView, ViewContent, AddToCart, InitiateCheckout, and server-side Purchase events.')
                    ->schema([
                        Forms\Components\Toggle::make('meta_enabled')->label('Enable Meta Pixel')->columnSpanFull(),
                        Forms\Components\TextInput::make('meta_pixel_id')->label('Meta Pixel ID')->placeholder('123456789012345'),
                        Forms\Components\TextInput::make('meta_capi_token')->label('Conversions API Access Token (Encrypted)')->password()->revealable(),
                        Forms\Components\TextInput::make('meta_test_code')->label('Test Event Code (Optional)')->placeholder('TEST12345'),
                    ])->columns(3)->collapsible(),

                Forms\Components\Section::make('Google Tag Manager (GTM)')
                    ->description('Manage all your Google & third-party tags from a single GTM container.')
                    ->schema([
                        Forms\Components\Toggle::make('gtm_enabled')->label('Enable Google Tag Manager'),
                        Forms\Components\TextInput::make('gtm_container_id')->label('Container ID')->placeholder('GTM-XXXXXXX'),
                    ])->columns(2)->collapsible(),

                Forms\Components\Section::make('Google Analytics 4 (GA4)')
                    ->description('Track traffic, conversions, and e-commerce funnel analytics.')
                    ->schema([
                        Forms\Components\Toggle::make('ga4_enabled')->label('Enable GA4')->columnSpanFull(),
                        Forms\Components\TextInput::make('ga4_measurement_id')->label('Measurement ID')->placeholder('G-XXXXXXXXXX'),
                        Forms\Components\TextInput::make('ga4_api_secret')->label('Measurement Protocol API Secret (Encrypted)')->password()->revealable(),
                    ])->columns(2)->collapsible(),

                Forms\Components\Section::make('Google Ads Conversion Tracking')
                    ->description('Measure ROAS and purchases from Google Search & YouTube Ads.')
                    ->schema([
                        Forms\Components\Toggle::make('gads_enabled')->label('Enable Google Ads Tag')->columnSpanFull(),
                        Forms\Components\TextInput::make('gads_conversion_id')->label('Conversion ID')->placeholder('AW-XXXXXXXXX'),
                        Forms\Components\TextInput::make('gads_conversion_label')->label('Purchase Conversion Label')->placeholder('AbCdEfGhIjKl'),
                    ])->columns(2)->collapsible(),

                Forms\Components\Section::make('TikTok Pixel & Events API')
                    ->description('Optimize TikTok Ads with browser pixel + encrypted server-side Events API token.')
                    ->schema([
                        Forms\Components\Toggle::make('tiktok_enabled')->label('Enable TikTok Pixel')->columnSpanFull(),
                        Forms\Components\TextInput::make('tiktok_pixel_id')->label('TikTok Pixel ID')->placeholder('CXXXXXXXXXXXXXXX'),
                        Forms\Components\TextInput::make('tiktok_access_token')->label('Events API Access Token (Encrypted)')->password()->revealable(),
                        Forms\Components\TextInput::make('tiktok_test_code')->label('Test Event Code (Optional)'),
                    ])->columns(3)->collapsible(),

                Forms\Components\Section::make('Snapchat, Pinterest & Microsoft Clarity')
                    ->description('Additional industry pixels & heatmap analytics.')
                    ->schema([
                        Forms\Components\Toggle::make('snap_enabled')->label('Enable Snapchat Pixel'),
                        Forms\Components\TextInput::make('snap_pixel_id')->label('Snapchat Pixel ID')->placeholder('xxxxxxxx-xxxx-xxxx-xxxx'),
                        Forms\Components\Toggle::make('pin_enabled')->label('Enable Pinterest Tag'),
                        Forms\Components\TextInput::make('pin_tag_id')->label('Pinterest Tag ID')->placeholder('2612345678901'),
                        Forms\Components\Toggle::make('clarity_enabled')->label('Enable Microsoft Clarity (Heatmaps)'),
                        Forms\Components\TextInput::make('clarity_project_id')->label('Clarity Project ID')->placeholder('abcde12345'),
                    ])->columns(2)->collapsible(),

                Forms\Components\Section::make('Custom Verification / Extra Pixel Script')
                    ->description('Optional raw <script> or <meta> verification snippet (e.g., LinkedIn Insight, X Pixel, Google Search Console).')
                    ->schema([
                        Forms\Components\Toggle::make('custom_enabled')->label('Inject Custom Script'),
                        Forms\Components\Textarea::make('custom_head_script')
                            ->label('Custom Head Snippet')
                            ->rows(4)
                            ->placeholder('<meta name="google-site-verification" content="..." />'),
                    ])->collapsible()->collapsed(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $s = $this->form->getState();

        $upsert = function (string $key, string $label, bool $enabled, array $public, array $creds = [], array $settings = [], int $order = 50) {
            IntegrationSetting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => 'marketing',
                    'label' => $label,
                    'is_enabled' => $enabled,
                    'mode' => 'live',
                    'public_config' => $public,
                    'credentials' => $creds ?: null,
                    'settings' => $settings ?: null,
                    'sort_order' => $order,
                ]
            );
        };

        $upsert('meta_pixel', 'Meta Pixel & Conversion API (CAPI)', (bool) $s['meta_enabled'],
            ['pixel_id' => trim((string) ($s['meta_pixel_id'] ?? ''))],
            ['capi_access_token' => trim((string) ($s['meta_capi_token'] ?? ''))],
            ['test_event_code' => trim((string) ($s['meta_test_code'] ?? ''))], 50);

        $upsert('google_tag_manager', 'Google Tag Manager (GTM)', (bool) $s['gtm_enabled'],
            ['container_id' => trim((string) ($s['gtm_container_id'] ?? ''))], [], [], 51);

        $upsert('google_analytics_4', 'Google Analytics 4 (GA4)', (bool) $s['ga4_enabled'],
            ['measurement_id' => trim((string) ($s['ga4_measurement_id'] ?? ''))],
            ['api_secret' => trim((string) ($s['ga4_api_secret'] ?? ''))], [], 52);

        $upsert('google_ads', 'Google Ads Conversion Tracking', (bool) $s['gads_enabled'],
            [
                'conversion_id' => trim((string) ($s['gads_conversion_id'] ?? '')),
                'conversion_label' => trim((string) ($s['gads_conversion_label'] ?? '')),
            ], [], [], 53);

        $upsert('tiktok_pixel', 'TikTok Pixel & Events API', (bool) $s['tiktok_enabled'],
            ['pixel_id' => trim((string) ($s['tiktok_pixel_id'] ?? ''))],
            ['access_token' => trim((string) ($s['tiktok_access_token'] ?? ''))],
            ['test_event_code' => trim((string) ($s['tiktok_test_code'] ?? ''))], 54);

        $upsert('snapchat_pixel', 'Snapchat Pixel', (bool) $s['snap_enabled'],
            ['pixel_id' => trim((string) ($s['snap_pixel_id'] ?? ''))], [], [], 55);

        $upsert('pinterest_tag', 'Pinterest Tag', (bool) $s['pin_enabled'],
            ['tag_id' => trim((string) ($s['pin_tag_id'] ?? ''))], [], [], 56);

        $upsert('microsoft_clarity', 'Microsoft Clarity', (bool) $s['clarity_enabled'],
            ['project_id' => trim((string) ($s['clarity_project_id'] ?? ''))], [], [], 57);

        $upsert('custom_tracking_scripts', 'Custom Tracking & Verification Scripts', (bool) $s['custom_enabled'],
            ['head_script' => (string) ($s['custom_head_script'] ?? '')], [], [], 58);

        app(IntegrationConfigService::class)->forgetCache();

        Notification::make()
            ->title('Marketing Pixels & Tracking Settings Saved!')
            ->body('Storefront scripts updated immediately — all API tokens remain encrypted server-side.')
            ->success()
            ->send();
    }
}
