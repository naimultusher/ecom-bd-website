<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;

class SeoSchemaService
{
    public function forProduct(Product $product): array
    {
        $siteUrl = rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/');
        $meta = $product->seoMeta;

        if (! empty($meta?->custom_schema_jsonld)) {
            return $meta->custom_schema_jsonld;
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'image' => $product->images->pluck('path')->filter()->values()->all() ?: array_filter([$product->thumbnail]),
            'description' => $product->effective_meta_description,
            'sku' => $product->sku,
            'brand' => $product->brand ? [
                '@type' => 'Brand',
                'name' => $product->brand->name,
            ] : null,
            'offers' => [
                '@type' => 'Offer',
                'url' => "{$siteUrl}/product/{$product->slug}",
                'priceCurrency' => 'BDT',
                'price' => number_format($product->effective_price, 2, '.', ''),
                'availability' => $product->in_stock
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
            ],
        ];

        if ($product->review_count > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) $product->rating_avg,
                'reviewCount' => (string) $product->review_count,
            ];
        }

        return array_filter($schema, fn ($v) => $v !== null);
    }

    public function forFaq(?array $faqItems): ?array
    {
        if (empty($faqItems)) {
            return null;
        }

        $entities = [];
        foreach ($faqItems as $faq) {
            if (! empty($faq['question']) && ! empty($faq['answer'])) {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => $faq['question'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $faq['answer'],
                    ],
                ];
            }
        }

        if (empty($entities)) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    public function forBlogPost(BlogPost $post): array
    {
        $siteUrl = rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/');
        if (! empty($post->seoMeta?->custom_schema_jsonld)) {
            return $post->seoMeta->custom_schema_jsonld;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->title,
            'description' => $post->effective_meta_description,
            'image' => array_filter([$post->featured_image]),
            'datePublished' => optional($post->published_at ?? $post->created_at)->toIso8601String(),
            'dateModified' => optional($post->updated_at)->toIso8601String(),
            'author' => [
                '@type' => 'Person',
                'name' => $post->author?->name ?? 'TechHaat Editorial',
            ],
            'mainEntityOfPage' => "{$siteUrl}/blog/{$post->slug}",
        ];
    }

    public function forBreadcrumb(array $items): array
    {
        $siteUrl = rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/');

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn ($item, $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => str_starts_with($item['url'], 'http') ? $item['url'] : $siteUrl . $item['url'],
            ])->all(),
        ];
    }

    public function forPage(Page $page): array
    {
        if (! empty($page->seoMeta?->custom_schema_jsonld)) {
            return $page->seoMeta->custom_schema_jsonld;
        }

        if ($page->template === 'faqs') {
            $faqSchema = $this->forFaq($page->extra_data['faqs'] ?? []);
            if ($faqSchema) {
                return $faqSchema;
            }
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $page->title,
            'description' => $page->effective_meta_description,
        ];
    }

    public function forCategory(Category $category): array
    {
        $faqSchema = $this->forFaq($category->faq_items ?? []);

        return array_values(array_filter([
            [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $category->name,
                'description' => $category->effective_meta_description,
            ],
            $faqSchema,
        ]));
    }
}
