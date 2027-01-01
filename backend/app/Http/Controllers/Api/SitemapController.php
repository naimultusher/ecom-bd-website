<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SeoSitemapService;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(SeoSitemapService $service): Response
    {
        return response($service->getSitemapXml(), 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=300');
    }

    public function robots(SeoSitemapService $service): Response
    {
        return response($service->getRobotsTxt(), 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=300');
    }
}
