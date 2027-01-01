<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Product;
use App\Services\SeoSchemaService;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function sidebarData(): array
    {
        $banner = Banner::where('is_active', true)->where('placement', 'blog_sidebar')->orderBy('sort_order')->first();
        if ($banner) {
            $banner->image = MediaUrl::resolve($banner->image);
        }

        return [
            'categories' => BlogCategory::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']),
            'banner' => $banner,
            'trending_products' => Product::where('is_active', true)
                ->where('is_trending', true)
                ->orderByDesc('sold_count')
                ->limit(4)
                ->get()
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'slug' => $p->slug,
                    'thumbnail' => MediaUrl::resolve($p->thumbnail),
                    'effective_price' => $p->effective_price,
                    'regular_price' => (float) $p->regular_price,
                ]),
            'recent_posts' => BlogPost::published()
                ->latest('published_at')
                ->limit(5)
                ->get(['id', 'title', 'slug', 'featured_image', 'published_at']),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $query = BlogPost::published()->with(['category:id,name,slug', 'author:id,name'])->latest('published_at');

        if ($category = $request->query('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category));
        }

        if ($search = $request->query('q')) {
            $like = '%' . trim((string) $search) . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('excerpt', 'like', $like)->orWhere('content', 'like', $like));
        }

        $posts = $query->paginate(8);

        return response()->json([
            'posts' => $posts,
            'sidebar' => $this->sidebarData(),
        ]);
    }

    public function show(string $slug, SeoSchemaService $seoSchema): JsonResponse
    {
        $post = BlogPost::published()
            ->where('slug', $slug)
            ->with(['category:id,name,slug', 'author:id,name', 'seoMeta'])
            ->firstOrFail();

        $post->increment('view_count');

        $prev = BlogPost::published()->where('id', '<', $post->id)->orderByDesc('id')->first(['id', 'title', 'slug']);
        $next = BlogPost::published()->where('id', '>', $post->id)->orderBy('id')->first(['id', 'title', 'slug']);

        $related = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->when($post->blog_category_id, fn ($q) => $q->where('blog_category_id', $post->blog_category_id))
            ->with('category:id,name,slug')
            ->latest('published_at')
            ->limit(2)
            ->get();

        $jsonLd = array_values(array_filter([
            $seoSchema->forBlogPost($post),
            $seoSchema->forFaq($post->faq_items ?? []),
        ]));

        return response()->json([
            'post' => $post,
            'prev_post' => $prev,
            'next_post' => $next,
            'related_posts' => $related,
            'sidebar' => $this->sidebarData(),
            'json_ld' => $jsonLd,
        ]);
    }
}
