<?php

namespace App\Providers\Filament;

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
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('TechHaat BD')
            ->font('Plus Jakarta Sans')
            ->darkMode(false)
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::hex('#F97316'),
                'danger' => Color::Rose,
                'gray' => Color::Zinc,
                'info' => Color::Blue,
                'success' => Color::Green,
                'warning' => Color::Amber,
            ])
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
                fn () => new HtmlString(<<<'HTML'
                    <style>
                        /* Strict TechHaat BD Brand System: #0B0B0B Sidebar, #F8F9FA Canvas, #FFFFFF Cards, #F97316 Accent */
                        .fi-body {
                            background-color: #F8F9FA !important;
                        }
                        .fi-sidebar {
                            background-color: #0B0B0B !important;
                            border-right: 1px solid #1F1F1F !important;
                        }
                        .fi-sidebar-header {
                            background-color: #0B0B0B !important;
                            border-bottom: 1px solid #1F1F1F !important;
                        }
                        .fi-sidebar-header .fi-logo {
                            background: linear-gradient(90deg, #F97316, #7C3AED);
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
                            background-color: #1A1A1A !important;
                            border-radius: 0.625rem !important;
                        }
                        .fi-sidebar-item-active > a .fi-sidebar-item-label,
                        .fi-sidebar-item-active > a .fi-sidebar-item-icon {
                            color: #F97316 !important;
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
                            background-color: #F97316 !important;
                        }
                        .fi-btn-color-primary:hover {
                            background-color: #EA580C !important;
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
