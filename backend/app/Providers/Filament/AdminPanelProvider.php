<?php

namespace App\Providers\Filament;

use App\Models\IntegrationSetting;
use App\Support\MediaUrl;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    protected function loadTheme(): array
    {
        $defaults = [
            'site_name' => 'TechHaat BD',
            'logo_light' => null,
            'favicon' => null,
            'header_bg' => '#0B0B0B',
            'primary_color' => '#F97316',
            'primary_hover' => '#EA580C',
            'accent_secondary' => '#7C3AED',
            'surface_bg' => '#F8F9FA',
        ];

        try {
            if (! Schema::hasTable('integration_settings')) {
                return $defaults;
            }
            $row = IntegrationSetting::where('key', 'store_theme')->first();

            return array_merge($defaults, $row?->public_config ?? []);
        } catch (\Throwable) {
            return $defaults;
        }
    }

    public function panel(Panel $panel): Panel
    {
        $theme = $this->loadTheme();
        $logoUrl = MediaUrl::resolve($theme['logo_light'] ?? null);
        $faviconUrl = MediaUrl::resolve($theme['favicon'] ?? null);
        $headerBg = e($theme['header_bg']);
        $primary = e($theme['primary_color']);
        $primaryHover = e($theme['primary_hover']);
        $secondary = e($theme['accent_secondary']);
        $surfaceBg = e($theme['surface_bg']);

        $panel = $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName($theme['site_name'] ?: 'TechHaat BD')
            ->font('Plus Jakarta Sans')
            ->darkMode(false)
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::hex($theme['primary_color'] ?: '#F97316'),
                'danger' => Color::Rose,
                'gray' => Color::Zinc,
                'info' => Color::Blue,
                'success' => Color::Green,
                'warning' => Color::Amber,
            ]);

        if ($logoUrl) {
            $panel->brandLogo($logoUrl)->brandLogoHeight('2rem');
        }

        if ($faviconUrl) {
            $panel->favicon($faviconUrl);
        }

        return $panel
            ->navigationGroups([
                'Orders & Fulfillment',
                'Catalog & Inventory',
                'Customers & Fraud',
                'Content & CMS',
                'Marketing & Comms',
                'Payments & Settings',
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => new HtmlString(<<<HTML
                    <style>
                        .fi-body {
                            background-color: {$surfaceBg} !important;
                        }
                        .fi-sidebar {
                            background-color: {$headerBg} !important;
                            border-right: 1px solid rgba(255,255,255,0.08) !important;
                        }
                        .fi-sidebar-header {
                            background-color: {$headerBg} !important;
                            border-bottom: 1px solid rgba(255,255,255,0.08) !important;
                        }
                        .fi-sidebar-header .fi-logo {
                            background: linear-gradient(90deg, {$primary}, {$secondary});
                            -webkit-background-clip: text;
                            -webkit-text-fill-color: transparent;
                            font-weight: 800;
                            letter-spacing: -0.02em;
                        }
                        .fi-sidebar-group-label {
                            color: #9CA3AF !important;
                            text-transform: uppercase;
                            letter-spacing: 0.06em;
                            font-size: 0.68rem !important;
                        }
                        .fi-sidebar-item-label,
                        .fi-sidebar-item-icon,
                        .fi-sidebar-group-collapse-button {
                            color: #E5E7EB !important;
                        }
                        .fi-sidebar-item-active > a,
                        .fi-sidebar-item > a:hover {
                            background-color: rgba(255,255,255,0.08) !important;
                            border-radius: 0.625rem !important;
                        }
                        .fi-sidebar-item-active > a .fi-sidebar-item-label,
                        .fi-sidebar-item-active > a .fi-sidebar-item-icon {
                            color: {$primary} !important;
                        }
                        .fi-section,
                        .fi-wi-stats-overview-stat,
                        .fi-ta-ctn {
                            border-radius: 0.75rem !important;
                            border: 1px solid #E5E7EB !important;
                            box-shadow: none !important;
                            background-color: #FFFFFF !important;
                        }
                        .fi-btn-color-primary {
                            background-color: {$primary} !important;
                        }
                        .fi-btn-color-primary:hover {
                            background-color: {$primaryHover} !important;
                        }
                    </style>
                HTML)
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
