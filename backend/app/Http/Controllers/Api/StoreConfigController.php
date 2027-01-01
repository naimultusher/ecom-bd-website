<?php

namespace App\Http\Controllers\Api;

use App\Enums\PageFooterGroup;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Services\IntegrationConfigService;
use Illuminate\Http\JsonResponse;

class StoreConfigController extends Controller
{
    public function __invoke(IntegrationConfigService $configService): JsonResponse
    {
        $config = $configService->getPublicConfig();

        $navCategories = Category::where('is_active', true)
            ->where('show_in_nav', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->select(['id', 'parent_id', 'name', 'slug', 'icon'])])
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'icon']);

        $footerAbout = Page::published()
            ->where('footer_group', PageFooterGroup::AboutUs)
            ->orderBy('sort_order')
            ->get(['id', 'title', 'slug', 'template']);

        $footerPolicy = Page::published()
            ->where('footer_group', PageFooterGroup::Policy)
            ->orderBy('sort_order')
            ->get(['id', 'title', 'slug', 'template']);

        return response()->json([
            ...$config,
            'nav_categories' => $navCategories,
            'footer_links' => [
                'about_us' => $footerAbout,
                'policy' => $footerPolicy,
            ],
        ]);
    }
}
