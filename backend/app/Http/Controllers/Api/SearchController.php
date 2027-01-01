<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\SearchService;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function suggest(Request $request, SearchService $searchService): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json(['items' => []]);
        }

        $items = $searchService->suggest($term, 8)->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'thumbnail' => MediaUrl::resolve($p->thumbnail),
            'effective_price' => $p->effective_price,
            'regular_price' => (float) $p->regular_price,
            'category' => $p->category?->name,
        ]);

        return response()->json(['items' => $items]);
    }
}
