<?php

namespace App\Services;

use App\Models\IntegrationSetting;
use App\Support\MediaUrl;
use Illuminate\Support\Facades\Cache;

class IntegrationConfigService
{
    public const PUBLIC_CACHE_KEY = 'store_public_config';

    public function get(string $key): ?IntegrationSetting
    {
        return IntegrationSetting::where('key', $key)->first();
    }

    public function isEnabled(string $key): bool
    {
        return (bool) IntegrationSetting::where('key', $key)->value('is_enabled');
    }

    public function getCredentials(string $key): array
    {
        $record = $this->get($key);

        return is_array($record?->credentials) ? $record->credentials : [];
    }

    public function getSettings(string $key): array
    {
        $record = $this->get($key);

        return is_array($record?->settings) ? $record->settings : [];
    }

    public function getPublicConfig(): array
    {
        return Cache::remember(self::PUBLIC_CACHE_KEY, now()->addMinutes(30), function () {
            $store = IntegrationSetting::where('key', 'store_info')->first();
            $themeRow = IntegrationSetting::where('key', 'store_theme')->first();
            $themeRaw = array_merge([
                'site_name' => $store?->public_config['store_name'] ?? 'TechHaat BD',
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
            ], $themeRow?->public_config ?? []);

            $theme = [
                ...$themeRaw,
                'logo_light' => MediaUrl::resolve($themeRaw['logo_light'] ?? null),
                'logo_dark' => MediaUrl::resolve($themeRaw['logo_dark'] ?? null),
                'favicon' => MediaUrl::resolve($themeRaw['favicon'] ?? null),
            ];

            $hfRow = IntegrationSetting::where('key', 'header_footer')->first();
            $headerFooter = array_merge(
                \App\Filament\Pages\HeaderFooterSettingsPage::defaultPayload(),
                $hfRow?->public_config ?? []
            );

            $paymentMethods = IntegrationSetting::where('group', 'payment')
                ->where('is_enabled', true)
                ->orderBy('sort_order')
                ->get()
                ->map(fn (IntegrationSetting $item) => [
                    'key' => $item->key,
                    'label' => $item->label,
                    'is_default' => $item->is_default,
                    'mode' => $item->mode,
                    'config' => $item->public_config ?? [],
                ])
                ->values()
                ->all();

            $chatbot = IntegrationSetting::where('key', 'ai_chatbot')->first();
            $marketingRows = IntegrationSetting::where('group', 'marketing')->get()->keyBy('key');
            $pixel = $marketingRows->get('meta_pixel');
            $otp = IntegrationSetting::where('key', 'phone_otp')->first();
            $otpPub = $otp?->public_config ?? [];

            $pixels = [];
            foreach (['meta_pixel', 'google_tag_manager', 'google_analytics_4', 'google_ads', 'tiktok_pixel', 'snapchat_pixel', 'pinterest_tag', 'microsoft_clarity', 'custom_tracking_scripts'] as $mKey) {
                $row = $marketingRows->get($mKey);
                if ($row && $row->is_enabled) {
                    $pixels[$mKey] = $row->public_config ?? [];
                }
            }

            $activeCouriers = IntegrationSetting::where('group', 'courier')
                ->where('is_enabled', true)
                ->orderBy('sort_order')
                ->get(['key', 'label', 'is_default'])
                ->toArray();

            return [
                'store' => $store?->public_config ?? [
                    'store_name' => 'TechHaat BD',
                    'currency' => 'BDT',
                    'currency_symbol' => '৳',
                    'helpline' => '09678-001122',
                ],
                'theme' => $theme,
                'header_footer' => $headerFooter,
                'delivery_defaults' => $store?->settings ?? [
                    'default_inside_dhaka_charge' => 70,
                    'default_sub_dhaka_charge' => 100,
                    'default_outside_dhaka_charge' => 130,
                ],
                'payment_methods' => $paymentMethods,
                'chatbot' => [
                    'enabled' => (bool) $chatbot?->is_enabled,
                    'config' => $chatbot?->public_config ?? [],
                ],
                'otp' => [
                    'enabled' => (bool) $otp?->is_enabled,
                    'require_on_checkout' => (bool) ($otpPub['require_on_checkout'] ?? true),
                    'require_on_signup' => (bool) ($otpPub['require_on_signup'] ?? true),
                    'resend_seconds' => (int) ($otpPub['resend_seconds'] ?? 60),
                    'expiry_minutes' => (int) ($otpPub['expiry_minutes'] ?? 5),
                ],
                'marketing' => [
                    'meta_pixel_enabled' => (bool) $pixel?->is_enabled,
                    'meta_pixel_id' => $pixel?->is_enabled ? ($pixel?->public_config['pixel_id'] ?? null) : null,
                    'pixels' => $pixels,
                ],
                'active_couriers' => $activeCouriers,
            ];
        });
    }

    public function forgetCache(): void
    {
        Cache::forget(self::PUBLIC_CACHE_KEY);
    }
}
