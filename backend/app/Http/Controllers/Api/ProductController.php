<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\SearchService;
use App\Services\SeoSchemaService;
use App\Support\MediaUrl;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request, SearchService $searchService, SeoSchemaService $seoSchema): JsonResponse
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with(['brand:id,name,slug', 'category:id,name,slug']);

        $activeCategory = null;
        if ($categorySlug = $request->query('category')) {
            $activeCategory = Category::with('seoMeta')->where('slug', $categorySlug)->where('is_active', true)->first();
            if ($activeCategory) {
                $catIds = array_merge([$activeCategory->id], $activeCategory->children()->pluck('id')->all());
                $query->where(function ($q) use ($catIds) {
                    $q->whereIn('category_id', $catIds)
                        ->orWhereHas('categories', fn ($c) => $c->whereIn('categories.id', $catIds));
                });
            }
        }

        if ($brands = $request->query('brand')) {
            $brandSlugs = is_array($brands) ? $brands : explode(',', (string) $brands);
            $query->whereHas('brand', fn ($b) => $b->whereIn('slug', array_filter($brandSlugs)));
        }

        if ($search = $request->query('q')) {
            $searchService->applySearch($query, (string) $search);
        }

        if ($minPrice = $request->query('min_price')) {
            $query->whereRaw('COALESCE(NULLIF(sale_price, 0), regular_price) >= ?', [(float) $minPrice]);
        }

        if ($maxPrice = $request->query('max_price')) {
            $query->whereRaw('COALESCE(NULLIF(sale_price, 0), regular_price) <= ?', [(float) $maxPrice]);
        }

        if ($request->query('in_stock') === '1') {
            $query->where('stock_quantity', '>', 0);
        }

        if ($attrs = $request->query('attrs')) {
            $attrSlugs = is_array($attrs) ? $attrs : explode(',', (string) $attrs);
            $attrSlugs = array_filter($attrSlugs);
            if (! empty($attrSlugs)) {
                $query->whereHas('attributeValues', fn ($av) => $av->whereIn('slug', $attrSlugs));
            }
        }

        match ($request->query('sort', 'featured')) {
            'price_asc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), regular_price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), regular_price) DESC'),
            'newest' => $query->latest(),
            'popular' => $query->orderByDesc('sold_count'),
            default => $query->orderByDesc('is_featured')->orderByDesc('sold_count'),
        };

        $perPage = min(36, max(6, (int) $request->query('per_page', 12)));
        $paginator = $query->paginate($perPage);

        $paginator->getCollection()->transform(fn (Product $p) => [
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
        ]);

        $filters = [
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']),
            'attributes' => Attribute::where('is_filterable', true)->with('values:id,attribute_id,value,slug,color_hex')->orderBy('sort_order')->get(['id', 'name', 'slug', 'display_type']),
            'price_range' => [
                'min' => (float) (Product::where('is_active', true)->min('sale_price') ?? 0),
                'max' => (float) (Product::where('is_active', true)->max('regular_price') ?? 250000),
            ],
        ];

        return response()->json([
            'products' => $paginator,
            'filters' => $filters,
            'category' => $activeCategory ? [
                'id' => $activeCategory->id,
                'name' => $activeCategory->name,
                'slug' => $activeCategory->slug,
                'banner_image' => MediaUrl::resolve($activeCategory->banner_image),
                'description' => $activeCategory->description,
                'seo_content' => $activeCategory->seo_content,
                'faq_items' => $activeCategory->faq_items ?? [],
                'children' => $activeCategory->children()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']),
                'seo_meta' => $activeCategory->seoMeta,
                'json_ld' => $seoSchema->forCategory($activeCategory),
            ] : null,
        ]);
    }

    public function show(string $slug, SeoSchemaService $seoSchema): JsonResponse
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with([
                'brand:id,name,slug',
                'category:id,name,slug',
                'images',
                'variants' => fn ($q) => $q->where('is_active', true),
                'questions' => fn ($q) => $q->where('is_approved', true),
                'reviews' => fn ($q) => $q->where('is_approved', true),
                'seoMeta',
            ])
            ->firstOrFail();

        $product->increment('view_count');

        $related = Product::where('is_active', true)
            ->where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->with(['brand:id,name,slug', 'category:id,name,slug'])
            ->limit(10)
            ->get()
            ->map(fn (Product $p) => [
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
            ]);

        $breadcrumbs = array_values(array_filter([
            ['name' => 'Home', 'url' => '/'],
            ['name' => 'Shop', 'url' => '/shop'],
            $product->category ? ['name' => $product->category->name, 'url' => "/shop/{$product->category->slug}"] : null,
            ['name' => $product->name, 'url' => "/product/{$product->slug}"],
        ]));

        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'short_description' => $product->short_description,
                'description' => $product->description,
                'specifications' => $product->specifications ?? [],
                'warranty_info' => $product->warranty_info,
                'delivery_note' => $product->delivery_note,
                'regular_price' => (float) $product->regular_price,
                'sale_price' => $product->sale_price ? (float) $product->sale_price : null,
                'effective_price' => $product->effective_price,
                'discount_amount' => $product->discount_amount,
                'stock_quantity' => $product->stock_quantity,
                'in_stock' => $product->in_stock,
                'has_variants' => $product->has_variants,
                'is_emi_available' => (bool) $product->is_emi_available,
                'thumbnail' => MediaUrl::resolve($product->thumbnail),
                'rating_avg' => (float) $product->rating_avg,
                'review_count' => $product->review_count,
                'brand' => $product->brand,
                'category' => $product->category,
                'images' => $product->images->map(fn ($img) => [
                    'id' => $img->id,
                    'path' => MediaUrl::resolve($img->path),
                    'alt_text' => $img->alt_text,
                    'is_primary' => $img->is_primary,
                ]),
                'variants' => $product->variants->map(fn ($v) => [
                    'id' => $v->id,
                    'sku' => $v->sku,
                    'title' => $v->title,
                    'attributes' => $v->attributes,
                    'regular_price' => (float) $v->regular_price,
                    'sale_price' => $v->sale_price ? (float) $v->sale_price : null,
                    'effective_price' => $v->effective_price,
                    'stock_quantity' => $v->stock_quantity,
                    'image' => MediaUrl::resolve($v->image),
                ]),
                'questions' => $product->questions,
                'reviews' => $product->reviews,
                'seo_meta' => $product->seoMeta,
            ],
            'related_products' => $related,
            'breadcrumbs' => $breadcrumbs,
            'json_ld' => [
                $seoSchema->forProduct($product),
                $seoSchema->forBreadcrumb($breadcrumbs),
            ],
        ]);
    }

    public function storeQuestion(Request $request, string $slug): JsonResponse
    {
        $product = Product::where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'nullable|string|max:20',
            'question' => 'required|string|min:5|max:1000',
        ]);

        $question = $product->questions()->create([
            'customer_name' => $data['customer_name'],
            'customer_phone' => PhoneNormalizer::normalize($data['customer_phone'] ?? null),
            'question' => $data['question'],
            'is_approved' => false,
        ]);

        return response()->json([
            'message' => 'Thank you! Your question has been submitted and will appear once answered.',
            'question' => $question,
        ], 201);
    }

    public function storeReview(Request $request, string $slug): JsonResponse
    {
        $product = Product::where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'nullable|string|max:20',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:160',
            'comment' => 'required|string|min:5|max:2000',
            'photos.*' => 'nullable|image|max:2048',
        ]);

        $photoUrls = [];
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $file) {
                $path = $file->store('reviews', 'public');
                $photoUrls[] = asset('storage/' . $path);
            }
        }

        $phone = PhoneNormalizer::normalize($data['customer_phone'] ?? null);
        $isVerified = $phone ? Order::where('customer_phone', $phone)
            ->where('status', 'delivered')
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->exists() : false;

        $review = $product->reviews()->create([
            'customer_name' => $data['customer_name'],
            'customer_phone' => $phone,
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'comment' => $data['comment'],
            'photos' => $photoUrls ?: null,
            'is_verified_buyer' => $isVerified,
            'is_approved' => false,
        ]);

        return response()->json([
            'message' => 'Thank you for your review! It will be visible after moderation.',
            'review' => $review,
        ], 201);
    }
}
