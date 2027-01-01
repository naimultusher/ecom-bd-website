<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\Product;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $banners = Banner::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Banner $b) {
                $b->image = MediaUrl::resolve($b->image);
                $b->mobile_image = MediaUrl::resolve($b->mobile_image);

                return $b;
            })
            ->groupBy('placement');

        $featuredCategories = Category::where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->limit(16)
            ->get(['id', 'name', 'slug', 'icon', 'image'])
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'icon' => $c->icon,
                'image' => MediaUrl::resolve($c->image),
            ]);

        $flashSale = FlashSale::live()
            ->with(['items.product' => fn ($q) => $q->where('is_active', true)->with(['brand:id,name,slug', 'category:id,name,slug'])])
            ->first();

        $mapProduct = fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'sku' => $p->sku,
            'thumbnail' => MediaUrl::resolve($p->thumbnail),
            'regular_price' => (float) $p->regular_price,
            'sale_price' => $p->sale_price ? (float) $p->sale_price : null,
            'effective_price' => $p->effective_price,
            'discount_amount' => $p->discount_amount,
            'stock_quantity' => $p->stock_quantity,
            'in_stock' => $p->in_stock,
            'rating_avg' => (float) $p->rating_avg,
            'review_count' => $p->review_count,
            'brand' => $p->brand ? ['name' => $p->brand->name, 'slug' => $p->brand->slug] : null,
            'category' => $p->category ? ['name' => $p->category->name, 'slug' => $p->category->slug] : null,
        ];

        $exclusive = Product::where('is_active', true)->where('is_exclusive', true)->with(['brand', 'category'])->latest()->limit(10)->get()->map($mapProduct);
        $smartphones = Product::where('is_active', true)->whereHas('category', fn ($q) => $q->where('slug', 'smartphones'))->with(['brand', 'category'])->latest()->limit(10)->get()->map($mapProduct);
        $laptops = Product::where('is_active', true)->whereHas('category', fn ($q) => $q->where('slug', 'laptops'))->with(['brand', 'category'])->latest()->limit(10)->get()->map($mapProduct);
        $audio = Product::where('is_active', true)->whereHas('category', fn ($q) => $q->whereIn('slug', ['earbuds', 'speakers']))->with(['brand', 'category'])->latest()->limit(10)->get()->map($mapProduct);
        $featured = Product::where('is_active', true)->where('is_featured', true)->with(['brand', 'category'])->orderByDesc('sold_count')->limit(10)->get()->map($mapProduct);

        $flashSalePayload = null;
        if ($flashSale) {
            $flashSalePayload = [
                'id' => $flashSale->id,
                'title' => $flashSale->title,
                'subtitle' => $flashSale->subtitle,
                'badge_text' => $flashSale->badge_text,
                'ends_at' => $flashSale->ends_at->toIso8601String(),
                'items' => $flashSale->items->filter(fn ($i) => $i->product !== null)->map(fn ($i) => [
                    ...$mapProduct($i->product),
                    'flash_price' => (float) $i->flash_price,
                    'stock_limit' => $i->stock_limit,
                    'sold_count' => $i->sold_count,
                ])->values(),
            ];
        }

        return response()->json([
            'hero_sliders' => $banners->get('hero_slider', collect())->values(),
            'hero_side_top' => $banners->get('hero_side_top', collect())->first(),
            'hero_side_bottom' => $banners->get('hero_side_bottom', collect())->first(),
            'mid_page_banner' => $banners->get('mid_page', collect())->first(),
            'featured_categories' => $featuredCategories,
            'flash_sale' => $flashSalePayload,
            'sections' => [
                'exclusive' => $exclusive,
                'smartphones' => $smartphones,
                'laptops' => $laptops,
                'audio' => $audio,
                'featured' => $featured,
            ],
            'top_brands' => Brand::where('is_active', true)->where('is_featured', true)->orderBy('sort_order')->get(['id', 'name', 'slug']),
        ]);
    }
}
