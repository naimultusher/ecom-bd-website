<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class SearchService
{
    /**
     * Common Banglish-to-English synonym map for fuzzy Bangladeshi shopping search.
     */
    protected array $synonyms = [
        'phon' => 'phone',
        'fon' => 'phone',
        'mobail' => 'mobile',
        'mobaile' => 'mobile',
        'earbud' => 'earbuds',
        'erbud' => 'earbuds',
        'hedphone' => 'headphone',
        'leptop' => 'laptop',
        'labtop' => 'laptop',
        'ghori' => 'watch',
        'smartwach' => 'smartwatch',
        'spikar' => 'speaker',
        'maus' => 'mouse',
        'pawar bank' => 'power bank',
        'powerbank' => 'power bank',
        'ifone' => 'iphone',
        'samsang' => 'samsung',
        'shaomi' => 'xiaomi',
        'anker' => 'anker',
    ];

    public function applySearch(Builder $query, string $term): Builder
    {
        $cleaned = trim($term);
        if ($cleaned === '') {
            return $query;
        }

        $lower = mb_strtolower($cleaned);
        $terms = [$cleaned];

        foreach ($this->synonyms as $banglish => $english) {
            if (str_contains($lower, $banglish)) {
                $terms[] = str_ireplace($banglish, $english, $cleaned);
                $terms[] = $english;
            }
        }

        $terms = array_values(array_unique(array_filter($terms)));

        return $query->where(function (Builder $q) use ($terms) {
            foreach ($terms as $t) {
                $like = '%' . $t . '%';
                $q->orWhere('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('search_keywords', 'like', $like)
                    ->orWhere('short_description', 'like', $like)
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $like))
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like));
            }
        });
    }

    public function suggest(string $term, int $limit = 8)
    {
        return $this->applySearch(
            Product::query()->where('is_active', true)->with(['category:id,name,slug', 'brand:id,name,slug']),
            $term
        )
            ->orderByDesc('is_featured')
            ->orderByDesc('sold_count')
            ->limit($limit)
            ->get();
    }
}
