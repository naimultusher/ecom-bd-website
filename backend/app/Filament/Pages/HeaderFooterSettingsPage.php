<?php

namespace App\Filament\Pages;

use App\Enums\PageFooterGroup;
use App\Models\Category;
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
            'socials' => [
                'facebook' => 'https://facebook.com/techhaatbd',
                'instagram' => 'https://instagram.com/techhaatbd',
                'youtube' => 'https://youtube.com/@techhaatbd',
                'tiktok' => 'https://tiktok.com/@techhaatbd',
                'whatsapp' => 'https://wa.me/8801700000100',
                'messenger' => '',
                'x' => '',
                'linkedin' => '',
                'telegram' => '',
                'pinterest' => '',
            ],
        ];
    }

    public function mount(): void
    {
        $row = IntegrationSetting::where('key', 'header_footer')->first();
        $storeRow = IntegrationSetting::where('key', 'store_info')->first();
        $storePub = $storeRow?->public_config ?? [];

        $saved = array_merge(self::defaultPayload(), $row?->public_config ?? []);
        $saved['header_category_ids'] = Category::where('show_in_nav', true)
            ->orderBy('sort_order')
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        $saved['contact_tagline'] = $storePub['tagline'] ?? 'Authentic Tech & Gadgets in Bangladesh';
        $saved['contact_helpline'] = $storePub['helpline'] ?? '09678-001122';
        $saved['contact_whatsapp'] = $storePub['whatsapp_number'] ?? '8801700000100';
        $saved['contact_email'] = $storePub['email'] ?? 'support@techhaatbd.com';
        $saved['contact_address'] = $storePub['address'] ?? 'House 12, Road 8, Dhanmondi, Dhaka-1209, Bangladesh';
        $saved['contact_outlets'] = $storePub['outlets'] ?? [
            ['name' => 'Jamuna Future Park', 'details' => 'Level 4, Block A'],
            ['name' => 'Bashundhara City', 'details' => 'Level 6, Block C'],
            ['name' => 'Multiplan Center', 'details' => 'Level 3, Shop 314'],
        ];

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
                            Forms\Components\ViewField::make('header_variant')
                                ->label('Select Header Variation (5 Live Previews)')
                                ->view('filament.components.header-variant-picker')
                                ->required()
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('announcement_text')
                                ->label('Top Announcement Strip Text (used in Layout #4)')
                                ->maxLength(200)
                                ->columnSpanFull(),
                            Forms\Components\ColorPicker::make('header_bg')->label('Header Background')->live()->required(),
                            Forms\Components\ColorPicker::make('header_text')->label('Header Text & Icons')->live()->required(),
                            Forms\Components\ColorPicker::make('header_accent')->label('Header Accent / Button Color')->live()->required(),
                            Forms\Components\ColorPicker::make('subnav_bg')->label('Category Bar Background')->live()->required(),
                            Forms\Components\ColorPicker::make('subnav_text')->label('Category Bar Text')->live()->required(),
                            Forms\Components\Toggle::make('show_category_bar')->label('Show Category Sub-Navbar')->default(true),
                        ])->columns(3),

                    Forms\Components\Tabs\Tab::make('Header Navigation Links')
                        ->icon('heroicon-o-link')
                        ->schema([
                            Forms\Components\Section::make('Categories Bar (Directly Under Header)')
                                ->description('Check which categories should appear in the white horizontal bar right beneath your header. To change their left-to-right order, drag rows in Catalog & Inventory → Categories.')
                                ->schema([
                                    Forms\Components\CheckboxList::make('header_category_ids')
                                        ->label('Categories Shown Under Header')
                                        ->options(fn () => Category::where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                                        ->bulkToggleable()
                                        ->columns(4)
                                        ->searchable(),
                                ]),
                            Forms\Components\Repeater::make('nav_links')
                                ->label('Top Bar Custom Links (Add / Remove / Reorder)')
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
                            Forms\Components\ViewField::make('footer_variant')
                                ->label('Select Footer Variation (5 Live Previews)')
                                ->view('filament.components.footer-variant-picker')
                                ->required()
                                ->columnSpanFull(),
                            Forms\Components\ColorPicker::make('footer_bg')->label('Footer Background')->live()->required(),
                            Forms\Components\ColorPicker::make('footer_text')->label('Footer Text Color')->live()->required(),
                            Forms\Components\ColorPicker::make('footer_heading')->label('Footer Headings Color')->live()->required(),
                            Forms\Components\ColorPicker::make('footer_accent')->label('Footer Link Hover / Accent')->live()->required(),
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

                    Forms\Components\Tabs\Tab::make('Contact Info & Outlets')
                        ->icon('heroicon-o-phone')
                        ->schema([
                            Forms\Components\Section::make('Header & Footer Contact Details')
                                ->description('Updates your Header helpline, Footer contact block, green WhatsApp button, and printed invoices instantly.')
                                ->schema([
                                    Forms\Components\TextInput::make('contact_helpline')
                                        ->label('Helpline Phone Number')
                                        ->required()
                                        ->placeholder('09678-001122'),
                                    Forms\Components\TextInput::make('contact_whatsapp')
                                        ->label('WhatsApp Number (for Chat Button)')
                                        ->placeholder('8801700000100'),
                                    Forms\Components\TextInput::make('contact_email')
                                        ->label('Support Email Address')
                                        ->email()
                                        ->placeholder('support@techhaatbd.com'),
                                    Forms\Components\TextInput::make('contact_address')
                                        ->label('Store / Head Office Address')
                                        ->placeholder('House 12, Road 8, Dhanmondi, Dhaka-1209'),
                                    Forms\Components\Textarea::make('contact_tagline')
                                        ->label('Footer Brand Tagline')
                                        ->rows(2)
                                        ->columnSpanFull(),
                                ])->columns(2),

                            Forms\Components\Repeater::make('contact_outlets')
                                ->label('Physical Store Locations / Outlets (Shown in Footer)')
                                ->reorderable()
                                ->schema([
                                    Forms\Components\TextInput::make('name')->required()->placeholder('Jamuna Future Park'),
                                    Forms\Components\TextInput::make('details')->required()->placeholder('Level 4, Block A'),
                                ])
                                ->columns(2)
                                ->addActionLabel('Add Outlet'),
                        ]),

                    Forms\Components\Tabs\Tab::make('Social Media Links')
                        ->icon('heroicon-o-share')
                        ->schema([
                            Forms\Components\Placeholder::make('socials_hint')
                                ->hiddenLabel()
                                ->content('Enter the full URL (e.g. https://facebook.com/yourpage) OR type # to show a placeholder icon. Leave a field EMPTY to hide that icon from your website.'),
                            Forms\Components\Grid::make(2)->schema([
                                Forms\Components\TextInput::make('socials.facebook')->label('Facebook URL (or #)')->placeholder('https://facebook.com/...'),
                                Forms\Components\TextInput::make('socials.instagram')->label('Instagram URL (or #)')->placeholder('https://instagram.com/...'),
                                Forms\Components\TextInput::make('socials.youtube')->label('YouTube URL (or #)')->placeholder('https://youtube.com/@...'),
                                Forms\Components\TextInput::make('socials.tiktok')->label('TikTok URL (or #)')->placeholder('https://tiktok.com/@...'),
                                Forms\Components\TextInput::make('socials.whatsapp')->label('WhatsApp URL (or #)')->placeholder('https://wa.me/8801XXXXXXXXX'),
                                Forms\Components\TextInput::make('socials.messenger')->label('Messenger URL (or #)')->placeholder('https://m.me/...'),
                                Forms\Components\TextInput::make('socials.x')->label('X (Twitter) URL (or #)')->placeholder('https://x.com/...'),
                                Forms\Components\TextInput::make('socials.linkedin')->label('LinkedIn URL (or #)')->placeholder('https://linkedin.com/company/...'),
                                Forms\Components\TextInput::make('socials.telegram')->label('Telegram URL (or #)')->placeholder('https://t.me/...'),
                                Forms\Components\TextInput::make('socials.pinterest')->label('Pinterest URL (or #)')->placeholder('https://pinterest.com/...'),
                            ]),
                        ]),
                ])->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        // Sync categories shown in the bar directly under the header
        $selectedCatIds = collect($state['header_category_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();
        unset($state['header_category_ids']);

        Category::query()->update(['show_in_nav' => false]);
        if (! empty($selectedCatIds)) {
            Category::whereIn('id', $selectedCatIds)->update(['show_in_nav' => true]);
        }

        // Sync contact info & outlets directly into store_info (single source of truth for header, footer & invoices)
        $storeInfo = IntegrationSetting::firstOrCreate(
            ['key' => 'store_info'],
            ['group' => 'store', 'label' => 'Store General Information', 'is_enabled' => true, 'is_default' => true, 'mode' => 'live', 'sort_order' => 1]
        );
        $storePub = $storeInfo->public_config ?? [];
        $storePub['tagline'] = $state['contact_tagline'] ?? ($storePub['tagline'] ?? '');
        $storePub['helpline'] = $state['contact_helpline'] ?? ($storePub['helpline'] ?? '');
        $storePub['whatsapp_number'] = $state['contact_whatsapp'] ?? ($storePub['whatsapp_number'] ?? '');
        $storePub['email'] = $state['contact_email'] ?? ($storePub['email'] ?? '');
        $storePub['address'] = $state['contact_address'] ?? ($storePub['address'] ?? '');
        $storePub['outlets'] = array_values($state['contact_outlets'] ?? []);
        $storeInfo->update(['public_config' => $storePub]);

        unset(
            $state['contact_tagline'],
            $state['contact_helpline'],
            $state['contact_whatsapp'],
            $state['contact_email'],
            $state['contact_address'],
            $state['contact_outlets']
        );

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
