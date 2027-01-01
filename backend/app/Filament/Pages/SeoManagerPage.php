<?php

namespace App\Filament\Pages;

use App\Services\SeoSitemapService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SeoManagerPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';
    protected static ?string $navigationGroup = 'Content & CMS';
    protected static ?string $navigationLabel = 'SEO, Sitemap & Robots';
    protected static ?string $title = 'SEO Sitemap & Robots.txt Manager';
    protected static ?int $navigationSort = 5;
    protected static string $view = 'filament.pages.seo-manager-page';

    public ?array $data = [];
    public ?string $lastGeneratedAt = null;
    public int $totalUrls = 0;
    public array $breakdown = [];
    public string $xmlPreview = '';

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_integrations') || $u->can('manage_pages') || $u->can('manage_blog'));
    }

    public function mount(): void
    {
        $service = app(SeoSitemapService::class);
        $this->form->fill($service->getConfig());
        $this->loadStatsAndPreview($service);
    }

    protected function loadStatsAndPreview(SeoSitemapService $service): void
    {
        $stats = $service->getStats();
        $this->lastGeneratedAt = $stats['last_generated_at'];
        $this->totalUrls = $stats['total_urls'];
        $this->breakdown = $stats['breakdown'];
        $this->xmlPreview = $service->getSitemapXml();
    }

    protected static function priorityOptions(): array
    {
        return [
            '1.0' => '1.0 (Highest)',
            '0.9' => '0.9',
            '0.8' => '0.8',
            '0.7' => '0.7',
            '0.6' => '0.6',
            '0.5' => '0.5 (Default)',
            '0.3' => '0.3',
            '0.1' => '0.1 (Lowest)',
        ];
    }

    protected static function changefreqOptions(): array
    {
        return [
            'always' => 'Always',
            'hourly' => 'Hourly',
            'daily' => 'Daily',
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            'yearly' => 'Yearly',
            'never' => 'Never',
        ];
    }

    public function applyRobotsPreset(string $preset): void
    {
        $current = $this->form->getRawState();
        $siteUrl = rtrim((string) ($current['site_url'] ?? SeoSitemapService::defaultSiteUrl()), '/');

        $content = match ($preset) {
            'ecommerce' => SeoSitemapService::defaultRobotsTxt($siteUrl),
            'allow_all' => "User-agent: *\nAllow: /\n\nSitemap: {$siteUrl}/sitemap.xml\n",
            'block_all' => "User-agent: *\nDisallow: /\n",
            default => SeoSitemapService::defaultRobotsTxt($siteUrl),
        };

        $current['robots_txt'] = $content;
        if ($preset === 'block_all') {
            $current['auto_sync_sitemap_line'] = false;
        }
        $this->form->fill($current);

        Notification::make()
            ->title('Robots.txt preset loaded')
            ->body('Click "Save SEO Settings & Update Files" to publish it live.')
            ->info()
            ->send();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('SEO Controls')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Sitemap Generator (sitemap.xml)')
                            ->icon('heroicon-o-map')
                            ->schema([
                                Forms\Components\Section::make('General Sitemap Configuration')
                                    ->schema([
                                        Forms\Components\TextInput::make('site_url')
                                            ->label('Public Storefront Base URL')
                                            ->required()
                                            ->url()
                                            ->placeholder('https://yourdomain.com')
                                            ->helperText('Used as the prefix for every URL in sitemap.xml and the Sitemap directive in robots.txt.')
                                            ->columnSpan(2),
                                        Forms\Components\Toggle::make('respect_noindex')
                                            ->label('Respect "noindex" SEO Meta')
                                            ->helperText('Automatically skip items marked as non-indexable.')
                                            ->inline(false)
                                            ->default(true),
                                    ])->columns(3),

                                Forms\Components\Section::make('Included Sections, Priority & Frequency')
                                    ->description('Choose which storefront pages appear in sitemap.xml and how often Google should re-crawl them.')
                                    ->schema([
                                        Forms\Components\Toggle::make('include_home')->label('Homepage (/)')->inline(false),
                                        Forms\Components\Select::make('home_priority')->label('Priority')->options(self::priorityOptions()),
                                        Forms\Components\Select::make('home_changefreq')->label('Change Frequency')->options(self::changefreqOptions()),

                                        Forms\Components\Toggle::make('include_shop')->label('Shop Page (/shop)')->inline(false),
                                        Forms\Components\Select::make('shop_priority')->label('Priority')->options(self::priorityOptions()),
                                        Forms\Components\Select::make('shop_changefreq')->label('Change Frequency')->options(self::changefreqOptions()),

                                        Forms\Components\Toggle::make('include_categories')->label('Active Categories')->inline(false),
                                        Forms\Components\Select::make('categories_priority')->label('Priority')->options(self::priorityOptions()),
                                        Forms\Components\Select::make('categories_changefreq')->label('Change Frequency')->options(self::changefreqOptions()),

                                        Forms\Components\Toggle::make('include_brands')->label('Active Brands')->inline(false),
                                        Forms\Components\Select::make('brands_priority')->label('Priority')->options(self::priorityOptions()),
                                        Forms\Components\Select::make('brands_changefreq')->label('Change Frequency')->options(self::changefreqOptions()),

                                        Forms\Components\Toggle::make('include_products')->label('Active Products')->inline(false),
                                        Forms\Components\Select::make('products_priority')->label('Priority')->options(self::priorityOptions()),
                                        Forms\Components\Select::make('products_changefreq')->label('Change Frequency')->options(self::changefreqOptions()),

                                        Forms\Components\Toggle::make('include_blog')->label('Published Blog Posts')->inline(false),
                                        Forms\Components\Select::make('blog_priority')->label('Priority')->options(self::priorityOptions()),
                                        Forms\Components\Select::make('blog_changefreq')->label('Change Frequency')->options(self::changefreqOptions()),

                                        Forms\Components\Toggle::make('include_pages')->label('Published CMS Pages')->inline(false),
                                        Forms\Components\Select::make('pages_priority')->label('Priority')->options(self::priorityOptions()),
                                        Forms\Components\Select::make('pages_changefreq')->label('Change Frequency')->options(self::changefreqOptions()),
                                    ])->columns(3),

                                Forms\Components\Section::make('Custom URLs & Exclusions')
                                    ->schema([
                                        Forms\Components\Repeater::make('custom_urls')
                                            ->label('Extra Custom URLs')
                                            ->schema([
                                                Forms\Components\TextInput::make('loc')
                                                    ->label('Path or Full URL')
                                                    ->placeholder('/offers or https://yourdomain.com/campaign')
                                                    ->required()
                                                    ->columnSpan(2),
                                                Forms\Components\Select::make('priority')
                                                    ->options(self::priorityOptions())
                                                    ->default('0.6'),
                                                Forms\Components\Select::make('changefreq')
                                                    ->options(self::changefreqOptions())
                                                    ->default('weekly'),
                                            ])
                                            ->columns(4)
                                            ->defaultItems(0)
                                            ->addActionLabel('Add Custom URL')
                                            ->columnSpanFull(),

                                        Forms\Components\Textarea::make('excluded_paths')
                                            ->label('Excluded Paths (one per line)')
                                            ->rows(4)
                                            ->placeholder("/draft-promo\n/internal-page")
                                            ->helperText('Any URL matching these paths (or starting with them) will be omitted from sitemap.xml.')
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Robots.txt Editor (robots.txt)')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Forms\Components\Section::make('Control Search Engine Crawlers')
                                    ->description('Edit your live robots.txt directives. Changes immediately apply to both /robots.txt on your storefront and API server.')
                                    ->schema([
                                        Forms\Components\Toggle::make('auto_sync_sitemap_line')
                                            ->label('Automatically keep Sitemap: URL synced with Storefront Base URL')
                                            ->helperText('Turn this off if you want to block all indexing on a staging site.')
                                            ->default(true),
                                        Forms\Components\Textarea::make('robots_txt')
                                            ->label('robots.txt Content')
                                            ->rows(14)
                                            ->required()
                                            ->extraInputAttributes(['class' => 'font-mono text-xs leading-relaxed'])
                                            ->helperText('Standard directives: User-agent, Allow, Disallow, Crawl-delay, Sitemap.'),
                                    ]),
                            ]),
                    ])
                    ->persistTabInQueryString(),
            ])
            ->statePath('data');
    }

    public function generateNow(): void
    {
        $state = $this->form->getState();
        $service = app(SeoSitemapService::class);
        $result = $service->saveConfig($state, regenerateSitemap: true);

        $this->lastGeneratedAt = $result['last_generated_at'];
        $this->totalUrls = $result['total_urls'];
        $this->breakdown = $result['breakdown'];
        $this->xmlPreview = $result['xml'];

        Notification::make()
            ->title('Sitemap Generated Successfully!')
            ->body("Indexed {$result['total_urls']} URLs and updated sitemap.xml & robots.txt.")
            ->success()
            ->send();
    }

    public function save(): void
    {
        $this->generateNow();
    }
}
