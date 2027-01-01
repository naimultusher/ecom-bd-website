<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $siteUrl = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');

        $urls = [
            ['loc' => "{$siteUrl}/", 'priority' => '1.0', 'lastmod' => now()->toAtomString()],
            ['loc' => "{$siteUrl}/shop", 'priority' => '0.9', 'lastmod' => now()->toAtomString()],
            ['loc' => "{$siteUrl}/blog", 'priority' => '0.8', 'lastmod' => now()->toAtomString()],
        ];

        Category::where('is_active', true)->with('seoMeta')->get()->each(function (Category $c) use (&$urls, $siteUrl) {
            if ($c->seoMeta && ! $c->seoMeta->is_indexable) {
                return;
            }
            $urls[] = ['loc' => "{$siteUrl}/shop/{$c->slug}", 'priority' => '0.8', 'lastmod' => $c->updated_at->toAtomString()];
        });

        Product::where('is_active', true)->with('seoMeta')->get()->each(function (Product $p) use (&$urls, $siteUrl) {
            if ($p->seoMeta && ! $p->seoMeta->is_indexable) {
                return;
            }
            $urls[] = ['loc' => "{$siteUrl}/product/{$p->slug}", 'priority' => '0.9', 'lastmod' => $p->updated_at->toAtomString()];
        });

        BlogPost::published()->with('seoMeta')->get()->each(function (BlogPost $b) use (&$urls, $siteUrl) {
            if ($b->seoMeta && ! $b->seoMeta->is_indexable) {
                return;
            }
            $urls[] = ['loc' => "{$siteUrl}/blog/{$b->slug}", 'priority' => '0.7', 'lastmod' => $b->updated_at->toAtomString()];
        });

        Page::published()->with('seoMeta')->get()->each(function (Page $page) use (&$urls, $siteUrl) {
            if ($page->seoMeta && ! $page->seoMeta->is_indexable) {
                return;
            }
            $urls[] = ['loc' => "{$siteUrl}/{$page->slug}", 'priority' => '0.5', 'lastmod' => $page->updated_at->toAtomString()];
        });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url><loc>" . htmlspecialchars($u['loc'], ENT_XML1) . "</loc><lastmod>{$u['lastmod']}</lastmod><priority>{$u['priority']}</priority></url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $siteUrl = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');
        $content = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /checkout\nDisallow: /account\n\nSitemap: {$siteUrl}/sitemap.xml\n";

        return response($content, 200)->header('Content-Type', 'text/plain');
    }
}
