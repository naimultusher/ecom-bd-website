<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Brand;
use App\Models\Category;
use App\Models\IntegrationSetting;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class SeoSitemapService
{
    public const SETTING_KEY = 'seo_settings';
    public const SITEMAP_CACHE_KEY = 'seo_sitemap_xml';
    public const ROBOTS_CACHE_KEY = 'seo_robots_txt';

    public static function defaultSiteUrl(): string
    {
        return rtrim((string) config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/');
    }

    public static function defaultRobotsTxt(?string $siteUrl = null): string
    {
        $url = rtrim($siteUrl ?: self::defaultSiteUrl(), '/');

        return implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /api',
            'Disallow: /checkout',
            'Disallow: /account',
            'Disallow: /order-success',
            'Disallow: /compare',
            'Disallow: /wishlist',
            '',
            "Sitemap: {$url}/sitemap.xml",
        ]) . "\n";
    }

    public static function defaults(): array
    {
        $siteUrl = self::defaultSiteUrl();

        return [
            'site_url' => $siteUrl,
            'include_home' => true,
            'home_priority' => '1.0',
            'home_changefreq' => 'daily',
            'include_shop' => true,
            'shop_priority' => '0.9',
            'shop_changefreq' => 'daily',
            'include_categories' => true,
            'categories_priority' => '0.8',
            'categories_changefreq' => 'weekly',
            'include_brands' => true,
            'brands_priority' => '0.7',
            'brands_changefreq' => 'weekly',
            'include_products' => true,
            'products_priority' => '0.9',
            'products_changefreq' => 'daily',
            'include_blog' => true,
            'blog_priority' => '0.7',
            'blog_changefreq' => 'weekly',
            'include_pages' => true,
            'pages_priority' => '0.5',
            'pages_changefreq' => 'monthly',
            'respect_noindex' => true,
            'excluded_paths' => '',
            'custom_urls' => [],
            'robots_txt' => self::defaultRobotsTxt($siteUrl),
            'auto_sync_sitemap_line' => true,
        ];
    }

    public function getConfig(): array
    {
        $row = IntegrationSetting::where('key', self::SETTING_KEY)->first();

        return array_merge(self::defaults(), is_array($row?->public_config) ? $row->public_config : []);
    }

    public function getStats(): array
    {
        $row = IntegrationSetting::where('key', self::SETTING_KEY)->first();
        $settings = is_array($row?->settings) ? $row->settings : [];

        return [
            'last_generated_at' => $settings['last_generated_at'] ?? null,
            'total_urls' => (int) ($settings['total_urls'] ?? 0),
            'breakdown' => is_array($settings['breakdown'] ?? null) ? $settings['breakdown'] : [],
        ];
    }

    public function saveConfig(array $config, bool $regenerateSitemap = true): array
    {
        $merged = array_merge(self::defaults(), $config);
        $merged['site_url'] = rtrim(trim((string) $merged['site_url']) ?: self::defaultSiteUrl(), '/');

        if (! empty($merged['auto_sync_sitemap_line'])) {
            $merged['robots_txt'] = $this->ensureSitemapLine(
                (string) ($merged['robots_txt'] ?? ''),
                $merged['site_url']
            );
        }

        $row = IntegrationSetting::updateOrCreate(
            ['key' => self::SETTING_KEY],
            [
                'group' => 'seo',
                'label' => 'SEO Sitemap & Robots.txt',
                'is_enabled' => true,
                'is_default' => true,
                'mode' => 'live',
                'public_config' => $merged,
                'sort_order' => 10,
            ]
        );

        $this->writeRobotsFile((string) $merged['robots_txt']);
        $this->forgetCache();

        if ($regenerateSitemap) {
            return $this->generateSitemap($merged, $row);
        }

        return $this->getStats();
    }

    public function buildSitemapData(?array $config = null): array
    {
        $cfg = array_merge(self::defaults(), $config ?? $this->getConfig());
        $siteUrl = rtrim((string) ($cfg['site_url'] ?: self::defaultSiteUrl()), '/');
        $respectNoIndex = (bool) ($cfg['respect_noindex'] ?? true);

        $excluded = collect(preg_split('/\r\n|\r|\n/', (string) ($cfg['excluded_paths'] ?? '')))
            ->map(fn ($line) => trim((string) $line))
            ->filter()
            ->map(fn ($line) => '/' . ltrim($line, '/'))
            ->values()
            ->all();

        $isExcluded = function (string $loc) use ($siteUrl, $excluded): bool {
            if (empty($excluded)) {
                return false;
            }
            $path = str_starts_with($loc, $siteUrl) ? substr($loc, strlen($siteUrl)) : $loc;
            $path = '/' . ltrim((string) $path, '/');

            foreach ($excluded as $ex) {
                if ($path === $ex || ($ex !== '/' && str_starts_with($path, rtrim($ex, '/') . '/'))) {
                    return true;
                }
            }

            return false;
        };

        $urls = [];
        $seen = [];
        $breakdown = [
            'home' => 0,
            'shop' => 0,
            'categories' => 0,
            'brands' => 0,
            'products' => 0,
            'blog' => 0,
            'pages' => 0,
            'custom' => 0,
        ];

        $addUrl = function (string $bucket, string $loc, ?string $lastmod, string $changefreq, string $priority) use (&$urls, &$seen, &$breakdown, $isExcluded): void {
            if ($loc === '' || isset($seen[$loc]) || $isExcluded($loc)) {
                return;
            }
            $seen[$loc] = true;
            $breakdown[$bucket] = ($breakdown[$bucket] ?? 0) + 1;
            $urls[] = [
                'loc' => $loc,
                'lastmod' => $lastmod ?: now()->toAtomString(),
                'changefreq' => $changefreq,
                'priority' => $priority,
            ];
        };

        $nowAtom = now()->toAtomString();

        if (! empty($cfg['include_home'])) {
            $addUrl('home', "{$siteUrl}/", $nowAtom, (string) $cfg['home_changefreq'], (string) $cfg['home_priority']);
        }

        if (! empty($cfg['include_shop'])) {
            $addUrl('shop', "{$siteUrl}/shop", $nowAtom, (string) $cfg['shop_changefreq'], (string) $cfg['shop_priority']);
        }

        if (! empty($cfg['include_categories'])) {
            Category::where('is_active', true)->with('seoMeta')->orderBy('sort_order')->get()
                ->each(function (Category $c) use ($addUrl, $siteUrl, $respectNoIndex, $cfg): void {
                    if ($respectNoIndex && $c->seoMeta && ! $c->seoMeta->is_indexable) {
                        return;
                    }
                    $addUrl('categories', "{$siteUrl}/shop/{$c->slug}", $c->updated_at?->toAtomString(), (string) $cfg['categories_changefreq'], (string) $cfg['categories_priority']);
                });
        }

        if (! empty($cfg['include_brands'])) {
            Brand::where('is_active', true)->orderBy('sort_order')->get()
                ->each(function (Brand $b) use ($addUrl, $siteUrl, $cfg): void {
                    $addUrl('brands', "{$siteUrl}/shop?brand={$b->slug}", $b->updated_at?->toAtomString(), (string) $cfg['brands_changefreq'], (string) $cfg['brands_priority']);
                });
        }

        if (! empty($cfg['include_products'])) {
            Product::where('is_active', true)->with('seoMeta')->get()
                ->each(function (Product $p) use ($addUrl, $siteUrl, $respectNoIndex, $cfg): void {
                    if ($respectNoIndex && $p->seoMeta && ! $p->seoMeta->is_indexable) {
                        return;
                    }
                    $addUrl('products', "{$siteUrl}/product/{$p->slug}", $p->updated_at?->toAtomString(), (string) $cfg['products_changefreq'], (string) $cfg['products_priority']);
                });
        }

        if (! empty($cfg['include_blog'])) {
            $addUrl('blog', "{$siteUrl}/blog", $nowAtom, (string) $cfg['blog_changefreq'], (string) $cfg['blog_priority']);
            BlogPost::published()->with('seoMeta')->get()
                ->each(function (BlogPost $b) use ($addUrl, $siteUrl, $respectNoIndex, $cfg): void {
                    if ($respectNoIndex && $b->seoMeta && ! $b->seoMeta->is_indexable) {
                        return;
                    }
                    $addUrl('blog', "{$siteUrl}/blog/{$b->slug}", $b->updated_at?->toAtomString(), (string) $cfg['blog_changefreq'], (string) $cfg['blog_priority']);
                });
        }

        if (! empty($cfg['include_pages'])) {
            Page::published()->with('seoMeta')->get()
                ->each(function (Page $page) use ($addUrl, $siteUrl, $respectNoIndex, $cfg): void {
                    if ($respectNoIndex && $page->seoMeta && ! $page->seoMeta->is_indexable) {
                        return;
                    }
                    $addUrl('pages', "{$siteUrl}/{$page->slug}", $page->updated_at?->toAtomString(), (string) $cfg['pages_changefreq'], (string) $cfg['pages_priority']);
                });
        }

        foreach ((array) ($cfg['custom_urls'] ?? []) as $custom) {
            $rawLoc = trim((string) ($custom['loc'] ?? ''));
            if ($rawLoc === '') {
                continue;
            }
            $loc = (str_starts_with($rawLoc, 'http://') || str_starts_with($rawLoc, 'https://'))
                ? $rawLoc
                : $siteUrl . '/' . ltrim($rawLoc, '/');

            $addUrl(
                'custom',
                $loc,
                $nowAtom,
                (string) ($custom['changefreq'] ?? 'weekly'),
                (string) ($custom['priority'] ?? '0.6')
            );
        }

        return [
            'site_url' => $siteUrl,
            'urls' => $urls,
            'total_urls' => count($urls),
            'breakdown' => $breakdown,
        ];
    }

    public function generateSitemap(?array $config = null, ?IntegrationSetting $row = null): array
    {
        $data = $this->buildSitemapData($config);
        $xml = $this->renderXml($data['urls']);

        $this->writeSitemapFile($xml);
        Cache::put(self::SITEMAP_CACHE_KEY, $xml, now()->addHours(12));

        $stats = [
            'last_generated_at' => now()->toIso8601String(),
            'total_urls' => $data['total_urls'],
            'breakdown' => $data['breakdown'],
        ];

        $row ??= IntegrationSetting::firstOrCreate(
            ['key' => self::SETTING_KEY],
            [
                'group' => 'seo',
                'label' => 'SEO Sitemap & Robots.txt',
                'is_enabled' => true,
                'is_default' => true,
                'mode' => 'live',
                'public_config' => self::defaults(),
                'sort_order' => 10,
            ]
        );
        $row->update(['settings' => $stats]);

        return [...$stats, 'xml' => $xml];
    }

    public function getSitemapXml(): string
    {
        return Cache::remember(self::SITEMAP_CACHE_KEY, now()->addHours(12), function () {
            $data = $this->buildSitemapData();

            return $this->renderXml($data['urls']);
        });
    }

    public function getRobotsTxt(): string
    {
        return Cache::remember(self::ROBOTS_CACHE_KEY, now()->addHours(12), function () {
            $cfg = $this->getConfig();
            $siteUrl = rtrim((string) ($cfg['site_url'] ?: self::defaultSiteUrl()), '/');
            $content = (string) ($cfg['robots_txt'] ?? self::defaultRobotsTxt($siteUrl));

            if (! empty($cfg['auto_sync_sitemap_line'])) {
                $content = $this->ensureSitemapLine($content, $siteUrl);
            }

            return rtrim($content) . "\n";
        });
    }

    public function ensureSitemapLine(string $robotsTxt, string $siteUrl): string
    {
        $sitemapUrl = rtrim($siteUrl, '/') . '/sitemap.xml';
        $lines = preg_split('/\r\n|\r|\n/', rtrim($robotsTxt)) ?: [];

        $hasSitemap = false;
        foreach ($lines as $i => $line) {
            if (preg_match('/^\s*Sitemap\s*:/i', $line)) {
                $lines[$i] = "Sitemap: {$sitemapUrl}";
                $hasSitemap = true;
            }
        }

        if (! $hasSitemap) {
            if (! empty($lines) && end($lines) !== '') {
                $lines[] = '';
            }
            $lines[] = "Sitemap: {$sitemapUrl}";
        }

        return implode("\n", $lines) . "\n";
    }

    protected function renderXml(array $urls): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $u) {
            $loc = htmlspecialchars((string) $u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lastmod = htmlspecialchars((string) $u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $changefreq = htmlspecialchars((string) ($u['changefreq'] ?? 'weekly'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $priority = htmlspecialchars((string) ($u['priority'] ?? '0.5'), ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $lines[] = '  <url>';
            $lines[] = "    <loc>{$loc}</loc>";
            $lines[] = "    <lastmod>{$lastmod}</lastmod>";
            $lines[] = "    <changefreq>{$changefreq}</changefreq>";
            $lines[] = "    <priority>{$priority}</priority>";
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines) . "\n";
    }

    protected function writeSitemapFile(string $xml): void
    {
        try {
            File::put(public_path('sitemap.xml'), $xml);
        } catch (\Throwable) {
            // Read-only filesystem fallback: served dynamically via controller & cache
        }
    }

    protected function writeRobotsFile(string $content): void
    {
        try {
            File::put(public_path('robots.txt'), rtrim($content) . "\n");
        } catch (\Throwable) {
            // Read-only filesystem fallback: served dynamically via controller & cache
        }
    }

    public function forgetCache(): void
    {
        Cache::forget(self::SITEMAP_CACHE_KEY);
        Cache::forget(self::ROBOTS_CACHE_KEY);
    }
}
