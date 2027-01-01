<?php

namespace App\Filament\Pages;

use App\Enums\PageFooterGroup;
use App\Models\IntegrationSetting;
use App\Models\Page as CmsPage;
use App\Services\IntegrationConfigService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class HeaderFooterSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-view-columns';
    protected static ?string $navigationGroup = 'Payments & Settings';
    protected static ?string $navigationLabel = 'Header & Footer Builder';
    protected static ?string $title = 'Header & Footer Builder (Layouts, Colors & Links)';
    protected static ?int $navigationSort = 0;
    protected static string $view = 'filament.pages.header-footer-settings-page';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_integrations'));
    }

    public static function defaultPayload(): array
    {
        $aboutLinks = CmsPage::published()
            ->where('footer_group', PageFooterGroup::AboutUs)
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($p) => [
                'label' => $p->title,
                'url' => $p->slug === 'blog' ? '/blog' : ($p->slug === 'order-tracking' ? '/order-tracking' : "/{$p->slug}"),
            ])->all();

        $policyLinks = CmsPage::published()
            ->where('footer_group', PageFooterGroup::Policy)
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($p) => ['label' => $p->title, 'url' => "/{$p->slug}"])->all();

        return [
            'header_variant' => 'classic_dark',
            'header_bg' => '#0B0B0B',
            'header_text' => '#FFFFFF',
            'header_accent' => '#F97316',
            'subnav_bg' => '#FFFFFF',
            'subnav_text' => '#1F2937',
            'show_category_bar' => true,
            'announcement_text' => 'Free delivery inside Dhaka on orders above ৳5,000! • Official Warranty • EMI Available',
            'nav_links' => [
                ['label' => 'Blog', 'url' => '/blog', 'is_highlight' => false, 'open_in_new_tab' => false],
                ['label' => 'Pre-Order', 'url' => '/shop?pre_order=1', 'is_highlight' => false, 'open_in_new_tab' => false],
                ['label' => 'Offers', 'url' => '/shop', 'is_highlight' => false, 'open_in_new_tab' => false],
                ['label' => 'Track Order', 'url' => '/order-tracking', 'is_highlight' => true, 'open_in_new_tab' => false],
            ],

            'footer_variant' => 'rich_4col',
            'footer_bg' => '#0B0B0B',
            'footer_text' => '#D1D5DB',
            'footer_heading' => '#FFFFFF',
            'footer_accent' => '#F97316',
            'copyright_text' => '© {year} {store_name}. All rights reserved.',
            'footer_subtext' => 'SSLCommerz • bKash • Nagad • Cash on Delivery • Nationwide Courier',
            'footer_columns' => [
                ['title' => 'About Us', 'links' => $aboutLinks],
                ['title' => 'Policy', 'links' => $policyLinks],
            ],
            'footer_bottom_links' => [
                ['label' => 'Privacy Policy', 'url' => '/privacy-policy'],
                ['label' => 'Contact Us', 'url' => '/contact-us'],
                ['label' => 'Track Order', 'url' => '/order-tracking'],
            ],
        ];
    }

    public function mount(): void
    {
        $row = IntegrationSetting::where('key', 'header_footer')->first();
        $saved = array_merge(self::defaultPayload(), $row?->public_config ?? []);
        $this->form->fill($saved);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Header & Footer')->tabs([
                    Forms\Components\Tabs\Tab::make('Header Layout & Colors')
                        ->icon('heroicon-o-window')
                        ->schema([
                            Forms\Components\Select::make('header_variant')
                                ->label('Select Header Variation (5 Layouts)')
                                ->options([
                                    'classic_dark' => '1. Classic Split — Logo left, pill search center, nav links + icons right',
                                    'centered_logo' => '2. Centered Logo Boutique — Links left, centered logo, search strip below',
                                    'minimal_clean' => '3. Minimal Single-Row — Sleek compact bar with inline links & icons',
                                    'announcement_split' => '4. Announcement + Split Bar — Top promo ribbon + wide search header',
                                    'mega_search' => '5. Marketplace Search-First — Extra-wide search + All Categories pill',
                                ])
                                ->required()
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('announcement_text')
                                ->label('Top Announcement Strip Text (used in Layout #4)')
                                ->maxLength(200)
                                ->columnSpanFull(),
                            Forms\Components\ColorPicker::make('header_bg')->label('Header Background')->required(),
                            Forms\Components\ColorPicker::make('header_text')->label('Header Text & Icons')->required(),
                            Forms\Components\ColorPicker::make('header_accent')->label('Header Accent / Button Color')->required(),
                            Forms\Components\ColorPicker::make('subnav_bg')->label('Category Bar Background')->required(),
                            Forms\Components\ColorPicker::make('subnav_text')->label('Category Bar Text')->required(),
                            Forms\Components\Toggle::make('show_category_bar')->label('Show Category Sub-Navbar')->default(true),
                        ])->columns(3),

                    Forms\Components\Tabs\Tab::make('Header Navigation Links')
                        ->icon('heroicon-o-link')
                        ->schema([
                            Forms\Components\Repeater::make('nav_links')
                                ->label('Navigation Bar Links (Add / Remove / Reorder)')
                                ->reorderable()
                                ->cloneable()
                                ->schema([
                                    Forms\Components\TextInput::make('label')->required()->placeholder('Offers'),
                                    Forms\Components\TextInput::make('url')->required()->placeholder('/shop or https://...'),
                                    Forms\Components\Toggle::make('is_highlight')->label('Gradient Pill CTA'),
                                    Forms\Components\Toggle::make('open_in_new_tab')->label('New Tab'),
                                ])
                                ->columns(4)
                                ->addActionLabel('Add Navigation Link')
                                ->itemLabel(fn (array $state): ?string => $state['label'] ?? 'Link'),
                        ]),

                    Forms\Components\Tabs\Tab::make('Footer Layout & Colors')
                        ->icon('heroicon-o-rectangle-group')
                        ->schema([
                            Forms\Components\Select::make('footer_variant')
                                ->label('Select Footer Variation (5 Layouts)')
                                ->options([
                                    'rich_4col' => '1. Rich 4-Column Store — Brand, Link Columns, WhatsApp & Outlets',
                                    'minimal_centered' => '2. Minimal Centered — Centered logo, horizontal link row & social bar',
                                    'newsletter_split' => '3. Split Brand + Columns — Highlighted contact box left + grid right',
                                    'dark_compact' => '4. Compact Modern Grid — Tight 3-column layout with crisp bottom strip',
                                    'boxed_cards' => '5. Elevated Card Columns — Rounded cards for Brand, Links & Support',
                                ])
                                ->required()
                                ->columnSpanFull(),
                            Forms\Components\ColorPicker::make('footer_bg')->label('Footer Background')->required(),
                            Forms\Components\ColorPicker::make('footer_text')->label('Footer Text Color')->required(),
                            Forms\Components\ColorPicker::make('footer_heading')->label('Footer Headings Color')->required(),
                            Forms\Components\ColorPicker::make('footer_accent')->label('Footer Link Hover / Accent')->required(),
                            Forms\Components\TextInput::make('copyright_text')
                                ->label('Copyright Text')
                                ->helperText('Supports {year} and {store_name} placeholders.')
                                ->required()
                                ->columnSpan(2),
                            Forms\Components\TextInput::make('footer_subtext')
                                ->label('Right-side Payment / Delivery Line')
                                ->placeholder('SSLCommerz • bKash • Nagad • Cash on Delivery')
                                ->columnSpan(2),
                        ])->columns(4),

                    Forms\Components\Tabs\Tab::make('Footer Links')
                        ->icon('heroicon-o-list-bullet')
                        ->schema([
                            Forms\Components\Repeater::make('footer_columns')
                                ->label('Footer Link Columns (Add / Remove Columns & Links)')
                                ->reorderable()
                                ->collapsible()
                                ->schema([
                                    Forms\Components\TextInput::make('title')
                                        ->label('Column Heading')
                                        ->required()
                                        ->placeholder('e.g., About Us, Policy, Quick Links'),
                                    Forms\Components\Repeater::make('links')
                                        ->label('Links in this Column')
                                        ->reorderable()
                                        ->schema([
                                            Forms\Components\TextInput::make('label')->required()->placeholder('About Us'),
                                            Forms\Components\TextInput::make('url')->required()->placeholder('/about-us'),
                                        ])
                                        ->columns(2)
                                        ->addActionLabel('Add Link'),
                                ])
                                ->addActionLabel('Add Footer Column')
                                ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'Column'),

                            Forms\Components\Repeater::make('footer_bottom_links')
                                ->label('Bottom Legal / Quick Links (next to Copyright)')
                                ->reorderable()
                                ->schema([
                                    Forms\Components\TextInput::make('label')->required(),
                                    Forms\Components\TextInput::make('url')->required(),
                                ])
                                ->columns(2)
                                ->addActionLabel('Add Bottom Link'),
                        ]),
                ])->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        IntegrationSetting::updateOrCreate(
            ['key' => 'header_footer'],
            [
                'group' => 'store',
                'label' => 'Header & Footer Builder',
                'is_enabled' => true,
                'is_default' => true,
                'mode' => 'live',
                'public_config' => $state,
                'sort_order' => 3,
            ]
        );

        app(IntegrationConfigService::class)->forgetCache();

        Notification::make()
            ->title('Header & Footer Settings Saved!')
            ->body('Your new layout variation, colors, navigation links, and footer copyright are now live.')
            ->success()
            ->send();
    }
}
