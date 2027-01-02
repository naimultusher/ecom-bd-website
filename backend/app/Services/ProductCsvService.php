<?php

namespace App\Services;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductCsvService
{
    /**
     * Ordered fixed columns before dynamic attr:* columns.
     */
    public const CORE_COLUMNS = [
        'id',
        'name',
        'slug',
        'sku',
        'category',
        'additional_categories',
        'brand',
        'short_description',
        'description',
        'search_keywords',
        'warranty_info',
        'delivery_note',
        'regular_price',
        'sale_price',
        'cost_price',
        'stock_quantity',
        'low_stock_threshold',
        'weight_kg',
        'thumbnail',
        'gallery_images',
        'has_variants',
        'is_featured',
        'is_exclusive',
        'is_trending',
        'is_pre_order',
        'is_emi_available',
        'is_active',
        'specifications',
        'variants',
        'attributes',
    ];

    /**
     * Ordered SEO & metric columns after dynamic attr:* columns.
     */
    public const TAIL_COLUMNS = [
        'seo_meta_title',
        'seo_meta_description',
        'seo_focus_keywords',
        'seo_canonical_url',
        'seo_is_indexable',
        'seo_image_alt',
        'seo_og_title',
        'seo_og_description',
        'seo_og_image',
        'seo_schema_type',
        'view_count',
        'sold_count',
        'rating_avg',
        'review_count',
    ];

    /**
     * Get all Attribute records ordered for consistent CSV column ordering.
     */
    public function getAttributes(): Collection
    {
        return Attribute::orderBy('sort_order')->orderBy('name')->get();
    }

    /**
     * Full CSV header list including one dynamic `attr:{slug}` column per product attribute.
     */
    public function getHeaders(?Collection $attributes = null): array
    {
        $attributes ??= $this->getAttributes();
        $attrCols = $attributes->map(fn (Attribute $a) => 'attr:' . $a->slug)->all();

        return array_merge(self::CORE_COLUMNS, $attrCols, self::TAIL_COLUMNS);
    }

    /**
     * Stream a CSV export of products (UTF-8 BOM so Excel displays ৳ and Bangla properly).
     */
    public function streamExport(string $scope = 'all', array $ids = []): StreamedResponse
    {
        $attributes = $this->getAttributes();
        $headers = $this->getHeaders($attributes);

        $query = Product::with([
            'category.parent',
            'categories.parent',
            'brand',
            'images',
            'variants',
            'attributeValues.attribute',
            'seoMeta',
        ])->orderBy('id');

        if ($scope === 'active') {
            $query->where('is_active', true);
        } elseif ($scope === 'emi') {
            $query->where('is_emi_available', true);
        } elseif ($scope === 'selected' && ! empty($ids)) {
            $query->whereIn('id', $ids);
        }

        $filename = 'products-export-' . $scope . '-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query, $headers, $attributes) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for proper Excel rendering of Bangla text and ৳ symbol
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            $query->chunk(100, function (Collection $products) use ($out, $attributes) {
                foreach ($products as $product) {
                    fputcsv($out, $this->formatProductRow($product, $attributes));
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Stream a ready-to-fill sample CSV template with all columns + dynamic attributes.
     */
    public function streamTemplate(): StreamedResponse
    {
        $attributes = $this->getAttributes();
        $headers = $this->getHeaders($attributes);

        $sample = [
            'id' => '',
            'name' => 'Sample Smartphone Pro Max',
            'slug' => 'sample-smartphone-pro-max',
            'sku' => 'SAMPLE-SP-001',
            'category' => 'Smartphones > Flagship Phones',
            'additional_categories' => 'Offers|Best Sellers',
            'brand' => 'Apple',
            'short_description' => 'Short summary shown below the product title.',
            'description' => '<p>Full HTML or plain text product description.</p>',
            'search_keywords' => 'sample phone মোবাইল স্মার্টফোন',
            'warranty_info' => '1 Year Official Brand Warranty (with TechHaat BD invoice).',
            'delivery_note' => 'Inside Dhaka: 24–48 hrs (৳70) • Outside Dhaka: 2–4 days (৳130)',
            'regular_price' => '155000.00',
            'sale_price' => '149999.00',
            'cost_price' => '138000.00',
            'stock_quantity' => '15',
            'low_stock_threshold' => '5',
            'weight_kg' => '0.450',
            'thumbnail' => 'https://placehold.co/800x800?text=Sample+Product',
            'gallery_images' => 'https://placehold.co/800x800?text=View+1::Front view|https://placehold.co/800x800?text=View+2::Back view',
            'has_variants' => '1',
            'is_featured' => '1',
            'is_exclusive' => '0',
            'is_trending' => '1',
            'is_pre_order' => '0',
            'is_emi_available' => '1',
            'is_active' => '1',
            'specifications' => json_encode([
                'Display' => '6.9" OLED 120Hz',
                'Battery' => '5000mAh',
                'Camera' => '48MP Triple',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'variants' => json_encode([
                [
                    'sku' => 'SAMPLE-SP-001-256-BLK',
                    'title' => '256GB / Black',
                    'regular_price' => 155000,
                    'sale_price' => 149999,
                    'stock_quantity' => 10,
                    'weight_kg' => 0.45,
                    'image' => '',
                    'attributes' => ['color' => 'Black', 'storage' => '256GB'],
                    'is_active' => true,
                ],
                [
                    'sku' => 'SAMPLE-SP-001-512-WHT',
                    'title' => '512GB / White',
                    'regular_price' => 175000,
                    'sale_price' => null,
                    'stock_quantity' => 5,
                    'weight_kg' => 0.45,
                    'image' => '',
                    'attributes' => ['color' => 'White', 'storage' => '512GB'],
                    'is_active' => true,
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'attributes' => '',
            'seo_meta_title' => 'Sample Smartphone Pro Max Price in Bangladesh',
            'seo_meta_description' => 'Buy Sample Smartphone Pro Max with official warranty and fast delivery across Bangladesh.',
            'seo_focus_keywords' => 'sample smartphone, smartphone price bd',
            'seo_canonical_url' => '',
            'seo_is_indexable' => '1',
            'seo_image_alt' => 'Sample Smartphone Pro Max',
            'seo_og_title' => 'Sample Smartphone Pro Max',
            'seo_og_description' => 'Official warranty & fast BD delivery.',
            'seo_og_image' => '',
            'seo_schema_type' => 'Product',
            'view_count' => '0',
            'sold_count' => '0',
            'rating_avg' => '0',
            'review_count' => '0',
        ];

        $row = [];
        foreach ($headers as $col) {
            if (str_starts_with($col, 'attr:')) {
                $slug = substr($col, 5);
                $row[] = match ($slug) {
                    'color' => 'Black|White',
                    'storage' => '256GB|512GB',
                    'ram' => '8GB|12GB',
                    default => '',
                };
            } else {
                $row[] = $sample[$col] ?? '';
            }
        }

        return response()->streamDownload(function () use ($headers, $row) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            fputcsv($out, $row);
            fclose($out);
        }, 'products-import-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Format a single Product model into a flat CSV row matching getHeaders().
     */
    protected function formatProductRow(Product $product, Collection $attributes): array
    {
        $categoryLabel = $this->formatCategoryPath($product->category);
        $additionalCategories = $product->categories
            ->map(fn (Category $c) => $this->formatCategoryPath($c))
            ->filter()
            ->unique()
            ->implode('|');

        $gallery = $product->images
            ->map(fn ($img) => $img->alt_text ? "{$img->path}::{$img->alt_text}" : (string) $img->path)
            ->filter()
            ->implode('|');

        $variants = $product->variants->map(fn ($v) => [
            'sku' => $v->sku,
            'title' => $v->title,
            'regular_price' => (float) $v->regular_price,
            'sale_price' => $v->sale_price !== null ? (float) $v->sale_price : null,
            'stock_quantity' => (int) $v->stock_quantity,
            'weight_kg' => $v->weight_kg !== null ? (float) $v->weight_kg : null,
            'image' => $v->image,
            'attributes' => $v->attributes ?? [],
            'is_active' => (bool) $v->is_active,
        ])->values()->all();

        // Group assigned attribute values by attribute slug
        $groupedAttrs = [];
        $summaryParts = [];
        foreach ($product->attributeValues as $av) {
            if (! $av->attribute) {
                continue;
            }
            $groupedAttrs[$av->attribute->slug][] = $av->value;
        }
        foreach ($attributes as $attr) {
            if (! empty($groupedAttrs[$attr->slug])) {
                $summaryParts[] = $attr->name . ': ' . implode(', ', $groupedAttrs[$attr->slug]);
            }
        }

        $seo = $product->seoMeta;

        $row = [
            $product->id,
            $product->name,
            $product->slug,
            $product->sku,
            $categoryLabel,
            $additionalCategories,
            $product->brand?->name ?? '',
            $product->short_description ?? '',
            $product->description ?? '',
            $product->search_keywords ?? '',
            $product->warranty_info ?? '',
            $product->delivery_note ?? '',
            $product->regular_price !== null ? (string) $product->regular_price : '',
            $product->sale_price !== null ? (string) $product->sale_price : '',
            $product->cost_price !== null ? (string) $product->cost_price : '',
            (string) $product->stock_quantity,
            (string) $product->low_stock_threshold,
            $product->weight_kg !== null ? (string) $product->weight_kg : '',
            $product->thumbnail ?? '',
            $gallery,
            $product->has_variants ? '1' : '0',
            $product->is_featured ? '1' : '0',
            $product->is_exclusive ? '1' : '0',
            $product->is_trending ? '1' : '0',
            $product->is_pre_order ? '1' : '0',
            $product->is_emi_available ? '1' : '0',
            $product->is_active ? '1' : '0',
            ! empty($product->specifications) ? json_encode($product->specifications, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '',
            ! empty($variants) ? json_encode($variants, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '',
            implode(' | ', $summaryParts),
        ];

        foreach ($attributes as $attr) {
            $row[] = implode('|', $groupedAttrs[$attr->slug] ?? []);
        }

        array_push(
            $row,
            $seo?->meta_title ?? '',
            $seo?->meta_description ?? '',
            $seo?->focus_keywords ?? '',
            $seo?->canonical_url ?? '',
            $seo ? ($seo->is_indexable ? '1' : '0') : '1',
            $seo?->image_alt ?? '',
            $seo?->og_title ?? '',
            $seo?->og_description ?? '',
            $seo?->og_image ?? '',
            $seo?->schema_type ?? 'Product',
            (string) $product->view_count,
            (string) $product->sold_count,
            (string) $product->rating_avg,
            (string) $product->review_count,
        );

        return $row;
    }

    /**
     * Import products from a CSV file path (absolute path on disk).
     */
    public function importFromFile(
        string $filePath,
        string $mode = 'upsert',
        bool $autoCreateRelations = true,
        bool $updateSeoAndImages = true
    ): array {
        $result = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'total_rows' => 0,
            'errors' => [],
        ];

        if (! is_file($filePath) || ! is_readable($filePath)) {
            $result['errors'][] = 'Could not read uploaded CSV file.';

            return $result;
        }

        $handle = fopen($filePath, 'r');
        if (! $handle) {
            $result['errors'][] = 'Failed to open CSV stream.';

            return $result;
        }

        $rawHeaders = fgetcsv($handle);
        if (! is_array($rawHeaders) || empty($rawHeaders)) {
            fclose($handle);
            $result['errors'][] = 'CSV file is empty or missing headers.';

            return $result;
        }

        // Strip UTF-8 BOM from first header if present
        $rawHeaders[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeaders[0]);
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rawHeaders);

        $rowNumber = 1;
        while (($rawRow = fgetcsv($handle)) !== false) {
            $rowNumber++;

            // Skip completely blank lines
            if (count(array_filter($rawRow, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $result['total_rows']++;
            $data = [];
            foreach ($headers as $idx => $key) {
                if ($key === '') {
                    continue;
                }
                $data[$key] = isset($rawRow[$idx]) ? trim((string) $rawRow[$idx]) : '';
            }

            try {
                DB::beginTransaction();
                $action = $this->processImportRow($data, $mode, $autoCreateRelations, $updateSeoAndImages);
                DB::commit();
                $result[$action]++;
            } catch (\Throwable $e) {
                DB::rollBack();
                $result['skipped']++;
                $label = $data['sku'] ?: ($data['name'] ?: "Row {$rowNumber}");
                $result['errors'][] = "Row {$rowNumber} ({$label}): {$e->getMessage()}";
            }
        }

        fclose($handle);

        return $result;
    }

    /**
     * Resolve a Filament FileUpload stored path (disk: local/public) to absolute file path.
     */
    public function resolveUploadedPath(string $storedPath): string
    {
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($storedPath)) {
                return Storage::disk($disk)->path($storedPath);
            }
        }

        return $storedPath;
    }

    protected function processImportRow(
        array $data,
        string $mode,
        bool $autoCreateRelations,
        bool $updateSeoAndImages
    ): string {
        $name = $data['name'] ?? '';
        $sku = $data['sku'] ?? '';
        $slug = ($data['slug'] ?? '') !== '' ? Str::slug($data['slug']) : Str::slug($name);

        if ($name === '') {
            throw new \InvalidArgumentException('Product name is required.');
        }

        if ($sku === '') {
            $sku = strtoupper(Str::slug($name, '-')) . '-' . strtoupper(Str::random(4));
        }

        // Find existing product (including soft-deleted only if matching SKU/slug cleanly)
        $existing = Product::where('sku', $sku)->first();
        if (! $existing && $slug !== '') {
            $existing = Product::where('slug', $slug)->first();
        }
        if (! $existing && ! empty($data['id']) && is_numeric($data['id'])) {
            $existing = Product::find((int) $data['id']);
        }

        if ($existing && $mode === 'create_only') {
            return 'skipped';
        }

        // Resolve Primary Category (supports "Parent > Sub")
        $categoryId = $existing?->category_id;
        if (($data['category'] ?? '') !== '') {
            $cat = $this->resolveCategoryPath($data['category'], $autoCreateRelations);
            $categoryId = $cat?->id ?? $categoryId;
        }
        if (! $categoryId) {
            if ($autoCreateRelations) {
                $fallback = Category::firstOrCreate(
                    ['slug' => 'uncategorized'],
                    ['name' => 'Uncategorized', 'is_active' => true]
                );
                $categoryId = $fallback->id;
            } else {
                throw new \InvalidArgumentException('Primary category is missing or does not exist.');
            }
        }

        // Resolve Brand
        $brandId = $existing?->brand_id;
        if (array_key_exists('brand', $data) && $data['brand'] !== '') {
            $brand = $this->resolveBrand($data['brand'], $autoCreateRelations);
            $brandId = $brand?->id;
        }

        // Parse pricing & numbers
        $regularPrice = $this->parseNumber($data['regular_price'] ?? '', $existing ? (float) $existing->regular_price : 0.0);
        if ($regularPrice <= 0 && ! $existing) {
            throw new \InvalidArgumentException('regular_price must be greater than 0.');
        }

        $salePrice = array_key_exists('sale_price', $data)
            ? ($data['sale_price'] !== '' ? $this->parseNullableNumber($data['sale_price']) : null)
            : $existing?->sale_price;

        $costPrice = array_key_exists('cost_price', $data)
            ? ($data['cost_price'] !== '' ? $this->parseNullableNumber($data['cost_price']) : null)
            : $existing?->cost_price;

        $specifications = $this->parseSpecifications($data['specifications'] ?? '');

        $payload = [
            'category_id' => $categoryId,
            'brand_id' => $brandId,
            'name' => $name,
            'slug' => $this->ensureUniqueSlug($slug ?: Str::slug($name), $existing?->id),
            'sku' => $sku,
            'short_description' => array_key_exists('short_description', $data) ? $data['short_description'] : $existing?->short_description,
            'description' => array_key_exists('description', $data) ? $data['description'] : $existing?->description,
            'search_keywords' => array_key_exists('search_keywords', $data) ? $data['search_keywords'] : $existing?->search_keywords,
            'warranty_info' => array_key_exists('warranty_info', $data) ? $data['warranty_info'] : $existing?->warranty_info,
            'delivery_note' => array_key_exists('delivery_note', $data) ? $data['delivery_note'] : $existing?->delivery_note,
            'regular_price' => $regularPrice,
            'sale_price' => $salePrice,
            'cost_price' => $costPrice,
            'stock_quantity' => array_key_exists('stock_quantity', $data) && $data['stock_quantity'] !== ''
                ? max(0, (int) $data['stock_quantity'])
                : ($existing?->stock_quantity ?? 0),
            'low_stock_threshold' => array_key_exists('low_stock_threshold', $data) && $data['low_stock_threshold'] !== ''
                ? max(0, (int) $data['low_stock_threshold'])
                : ($existing?->low_stock_threshold ?? 5),
            'weight_kg' => array_key_exists('weight_kg', $data) && $data['weight_kg'] !== ''
                ? $this->parseNumber($data['weight_kg'], 0.5)
                : ($existing?->weight_kg ?? 0.5),
            'is_featured' => $this->parseBool($data['is_featured'] ?? null, $existing?->is_featured ?? false),
            'is_exclusive' => $this->parseBool($data['is_exclusive'] ?? null, $existing?->is_exclusive ?? false),
            'is_trending' => $this->parseBool($data['is_trending'] ?? null, $existing?->is_trending ?? false),
            'is_pre_order' => $this->parseBool($data['is_pre_order'] ?? null, $existing?->is_pre_order ?? false),
            'is_emi_available' => $this->parseBool($data['is_emi_available'] ?? null, $existing?->is_emi_available ?? false),
            'is_active' => $this->parseBool($data['is_active'] ?? null, $existing?->is_active ?? true),
            'has_variants' => $this->parseBool($data['has_variants'] ?? null, $existing?->has_variants ?? false),
        ];

        if ($specifications !== null) {
            $payload['specifications'] = $specifications;
        }

        if (($updateSeoAndImages || ! $existing) && array_key_exists('thumbnail', $data) && $data['thumbnail'] !== '') {
            $payload['thumbnail'] = $data['thumbnail'];
        }

        if ($existing) {
            $existing->update($payload);
            $product = $existing;
            $action = 'updated';
        } else {
            $product = Product::create($payload);
            $action = 'created';
        }

        // Sync additional / sub-categories
        if (array_key_exists('additional_categories', $data) && $data['additional_categories'] !== '') {
            $catIds = [];
            foreach (explode('|', $data['additional_categories']) as $rawPath) {
                $rawPath = trim($rawPath);
                if ($rawPath === '') {
                    continue;
                }
                $c = $this->resolveCategoryPath($rawPath, $autoCreateRelations);
                if ($c) {
                    $catIds[] = $c->id;
                }
            }
            $product->categories()->sync(array_values(array_unique($catIds)));
        }

        // Sync gallery images
        if (($updateSeoAndImages || $action === 'created') && array_key_exists('gallery_images', $data) && $data['gallery_images'] !== '') {
            $product->images()->delete();
            $sort = 0;
            foreach (explode('|', $data['gallery_images']) as $rawImg) {
                $rawImg = trim($rawImg);
                if ($rawImg === '') {
                    continue;
                }
                [$path, $alt] = array_pad(explode('::', $rawImg, 2), 2, null);
                $path = trim((string) $path);
                if ($path === '') {
                    continue;
                }
                $product->images()->create([
                    'path' => $path,
                    'alt_text' => $alt !== null ? trim($alt) : null,
                    'is_primary' => $sort === 0,
                    'sort_order' => $sort++,
                ]);
            }
        }

        // Sync dynamic product attributes (attr:* columns + fallback `attributes` summary column)
        $attrValueIds = $this->resolveAttributeValueIds($data, $autoCreateRelations);
        if ($attrValueIds !== null) {
            $product->attributeValues()->sync($attrValueIds);
        }

        // Sync variations (JSON array)
        if (array_key_exists('variants', $data) && $data['variants'] !== '') {
            $decoded = json_decode($data['variants'], true);
            if (! is_array($decoded)) {
                throw new \InvalidArgumentException('variants column must be valid JSON array.');
            }
            foreach ($decoded as $v) {
                if (! is_array($v) || empty($v['title'])) {
                    continue;
                }
                $vSku = ! empty($v['sku'])
                    ? (string) $v['sku']
                    : $product->sku . '-' . strtoupper(Str::slug((string) $v['title']));

                $product->variants()->updateOrCreate(
                    ['sku' => $vSku],
                    [
                        'title' => (string) $v['title'],
                        'attributes' => is_array($v['attributes'] ?? null) ? $v['attributes'] : null,
                        'regular_price' => (float) ($v['regular_price'] ?? $product->regular_price),
                        'sale_price' => isset($v['sale_price']) && $v['sale_price'] !== '' && $v['sale_price'] !== null
                            ? (float) $v['sale_price']
                            : null,
                        'stock_quantity' => max(0, (int) ($v['stock_quantity'] ?? 0)),
                        'weight_kg' => isset($v['weight_kg']) && $v['weight_kg'] !== '' && $v['weight_kg'] !== null
                            ? (float) $v['weight_kg']
                            : null,
                        'image' => ! empty($v['image']) ? (string) $v['image'] : null,
                        'is_active' => array_key_exists('is_active', $v) ? (bool) $v['is_active'] : true,
                    ]
                );
            }
            $product->update(['has_variants' => $product->variants()->exists()]);
        }

        // Sync SEO Meta
        if ($updateSeoAndImages || $action === 'created') {
            $hasSeoInput = false;
            foreach (['seo_meta_title', 'seo_meta_description', 'seo_focus_keywords', 'seo_canonical_url', 'seo_image_alt', 'seo_og_title', 'seo_og_description', 'seo_og_image', 'seo_schema_type', 'seo_is_indexable'] as $seoKey) {
                if (isset($data[$seoKey]) && $data[$seoKey] !== '') {
                    $hasSeoInput = true;
                    break;
                }
            }
            if ($hasSeoInput) {
                $product->seoMeta()->updateOrCreate(
                    ['seoable_type' => Product::class, 'seoable_id' => $product->id],
                    [
                        'meta_title' => ($data['seo_meta_title'] ?? '') !== '' ? $data['seo_meta_title'] : null,
                        'meta_description' => ($data['seo_meta_description'] ?? '') !== '' ? $data['seo_meta_description'] : null,
                        'focus_keywords' => ($data['seo_focus_keywords'] ?? '') !== '' ? $data['seo_focus_keywords'] : null,
                        'canonical_url' => ($data['seo_canonical_url'] ?? '') !== '' ? $data['seo_canonical_url'] : null,
                        'is_indexable' => $this->parseBool($data['seo_is_indexable'] ?? null, true),
                        'image_alt' => ($data['seo_image_alt'] ?? '') !== '' ? $data['seo_image_alt'] : null,
                        'og_title' => ($data['seo_og_title'] ?? '') !== '' ? $data['seo_og_title'] : null,
                        'og_description' => ($data['seo_og_description'] ?? '') !== '' ? $data['seo_og_description'] : null,
                        'og_image' => ($data['seo_og_image'] ?? '') !== '' ? $data['seo_og_image'] : null,
                        'schema_type' => ($data['seo_schema_type'] ?? '') !== '' ? $data['seo_schema_type'] : 'Product',
                    ]
                );
            }
        }

        return $action;
    }

    /**
     * Resolve `attr:*` columns and/or `attributes` summary string into AttributeValue IDs.
     * Returns null if no attribute columns were present with values.
     */
    protected function resolveAttributeValueIds(array $data, bool $autoCreate): ?array
    {
        $hasAnyAttrCol = false;
        $pairs = [];

        foreach ($data as $key => $val) {
            if (! str_starts_with($key, 'attr:')) {
                continue;
            }
            $hasAnyAttrCol = true;
            $attrNameOrSlug = trim(substr($key, 5));
            if ($attrNameOrSlug === '' || $val === '') {
                continue;
            }
            foreach (preg_split('/[|,]/', $val) as $item) {
                $item = trim((string) $item);
                if ($item !== '') {
                    $pairs[] = [$attrNameOrSlug, $item];
                }
            }
        }

        // Fallback: parse `attributes` summary column ("Color: Black, White | Storage: 256GB")
        if (empty($pairs) && ! empty($data['attributes'])) {
            $hasAnyAttrCol = true;
            foreach (explode('|', $data['attributes']) as $segment) {
                if (! str_contains($segment, ':')) {
                    continue;
                }
                [$attrName, $vals] = explode(':', $segment, 2);
                $attrName = trim($attrName);
                foreach (explode(',', $vals) as $v) {
                    $v = trim($v);
                    if ($attrName !== '' && $v !== '') {
                        $pairs[] = [$attrName, $v];
                    }
                }
            }
        }

        if (! $hasAnyAttrCol) {
            return null;
        }

        $ids = [];
        foreach ($pairs as [$attrKey, $valueLabel]) {
            $attrSlug = Str::slug($attrKey);
            $attribute = Attribute::where('slug', $attrSlug)
                ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($attrKey)])
                ->first();

            if (! $attribute) {
                if (! $autoCreate) {
                    continue;
                }
                $attribute = Attribute::create([
                    'name' => Str::headline($attrKey),
                    'slug' => $attrSlug,
                    'display_type' => $attrSlug === 'color' ? 'color' : 'select',
                    'is_filterable' => true,
                ]);
            }

            $valSlug = Str::slug($valueLabel);
            $attrValue = AttributeValue::where('attribute_id', $attribute->id)
                ->where(function ($q) use ($valSlug, $valueLabel) {
                    $q->where('slug', $valSlug)
                        ->orWhereRaw('LOWER(value) = ?', [mb_strtolower($valueLabel)]);
                })
                ->first();

            if (! $attrValue) {
                if (! $autoCreate) {
                    continue;
                }
                $attrValue = AttributeValue::create([
                    'attribute_id' => $attribute->id,
                    'value' => $valueLabel,
                    'slug' => $valSlug !== '' ? $valSlug : Str::random(6),
                ]);
            }

            $ids[] = $attrValue->id;
        }

        return array_values(array_unique($ids));
    }

    protected function formatCategoryPath(?Category $category): string
    {
        if (! $category) {
            return '';
        }

        return $category->parent ? "{$category->parent->name} > {$category->name}" : $category->name;
    }

    protected function resolveCategoryPath(string $rawPath, bool $autoCreate): ?Category
    {
        $parts = array_values(array_filter(array_map('trim', preg_split('/\s*(?:>|›)\s*/u', $rawPath))));
        $parent = null;

        foreach ($parts as $part) {
            $slug = Str::slug($part);
            $query = Category::where(function ($q) use ($slug, $part) {
                $q->where('slug', $slug)
                    ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($part)]);
            });

            if ($parent) {
                $query->where('parent_id', $parent->id);
            }

            $cat = $query->first();

            if (! $cat) {
                if (! $autoCreate) {
                    return null;
                }
                $uniqueSlug = Category::where('slug', $slug)->exists()
                    ? ($parent ? Str::slug($parent->slug . '-' . $slug) : $slug . '-' . Str::random(4))
                    : $slug;

                $cat = Category::create([
                    'parent_id' => $parent?->id,
                    'name' => $part,
                    'slug' => $uniqueSlug,
                    'is_active' => true,
                ]);
            }

            $parent = $cat;
        }

        return $parent;
    }

    protected function resolveBrand(string $rawName, bool $autoCreate): ?Brand
    {
        $slug = Str::slug($rawName);
        $brand = Brand::where('slug', $slug)
            ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($rawName)])
            ->first();

        if (! $brand && $autoCreate) {
            $brand = Brand::create([
                'name' => $rawName,
                'slug' => $slug !== '' ? $slug : Str::random(6),
                'is_active' => true,
            ]);
        }

        return $brand;
    }

    protected function parseSpecifications(string $raw): ?array
    {
        if ($raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Fallback: "Display: 6.9 OLED | Battery: 5000mAh"
        $specs = [];
        foreach (explode('|', $raw) as $pair) {
            if (! str_contains($pair, ':')) {
                continue;
            }
            [$k, $v] = explode(':', $pair, 2);
            $k = trim($k);
            if ($k !== '') {
                $specs[$k] = trim($v);
            }
        }

        return ! empty($specs) ? $specs : null;
    }

    protected function parseBool(?string $val, bool $default): bool
    {
        if ($val === null || $val === '') {
            return $default;
        }

        $norm = strtolower(trim($val));
        if (in_array($norm, ['1', 'true', 'yes', 'y', 'on', 'active'], true)) {
            return true;
        }
        if (in_array($norm, ['0', 'false', 'no', 'n', 'off', 'inactive'], true)) {
            return false;
        }

        return $default;
    }

    protected function parseNumber(string $val, float $default): float
    {
        $clean = preg_replace('/[^\d.\-]/', '', $val);

        return $clean !== '' && is_numeric($clean) ? (float) $clean : $default;
    }

    protected function parseNullableNumber(string $val): ?float
    {
        $clean = preg_replace('/[^\d.\-]/', '', $val);

        return $clean !== '' && is_numeric($clean) ? (float) $clean : null;
    }

    protected function ensureUniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = $slug !== '' ? $slug : 'product';
        $candidate = $base;
        $i = 2;

        while (
            Product::withTrashed()
                ->where('slug', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = "{$base}-{$i}";
            $i++;
        }

        return $candidate;
    }
}
