<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\SeoSchemaService;
use Illuminate\Http\JsonResponse;

class PageController extends Controller
{
    public function show(string $slug, SeoSchemaService $seoSchema): JsonResponse
    {
        $page = Page::published()->with('seoMeta')->where('slug', $slug)->firstOrFail();

        return response()->json([
            'page' => $page,
            'json_ld' => $seoSchema->forPage($page),
        ]);
    }
}
