<?php

namespace App\Services\AI;

use App\Models\IntegrationSetting;
use App\Models\Product;
use App\Services\SearchService;
use App\Support\MediaUrl;
use Illuminate\Support\Facades\Http;

class ChatbotService
{
    public function __construct(protected SearchService $searchService) {}

    public function reply(string $message, array $history = []): array
    {
        $setting = IntegrationSetting::where('key', 'ai_chatbot')->first();
        if (! $setting || ! $setting->is_enabled) {
            return [
                'enabled' => false,
                'reply' => 'Our AI assistant is temporarily paused. Please call our helpline or message us on WhatsApp!',
                'products' => [],
            ];
        }

        $products = $this->findRelevantInStockProducts($message);
        $frontendUrl = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');

        $productCards = $products->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'price' => $p->effective_price,
            'regular_price' => (float) $p->regular_price,
            'thumbnail' => MediaUrl::resolve($p->thumbnail),
            'category' => $p->category?->name,
            'url' => "{$frontendUrl}/product/{$p->slug}",
            'in_stock' => true,
        ])->values()->all();

        $creds = $setting->credentials ?? [];
        $settings = $setting->settings ?? [];
        $apiKey = $creds['api_key'] ?? '';
        $provider = $settings['provider'] ?? 'gemini';
        $model = $settings['model'] ?? 'gemini-2.0-flash';
        $systemPrompt = $settings['system_prompt'] ?? 'You are a helpful Bangladeshi e-commerce shopping assistant.';

        $catalogContext = collect($productCards)->map(
            fn ($p) => "- {$p['name']} | Price: ৳" . number_format($p['price']) . " | Category: {$p['category']} | Link: /product/{$p['slug']}"
        )->implode("\n");

        $fullReply = null;

        if ($apiKey !== '') {
            try {
                if ($provider === 'openai') {
                    $messages = [
                        ['role' => 'system', 'content' => $systemPrompt . "\n\nReal In-Stock Products:\n" . ($catalogContext ?: 'None directly matched.')],
                    ];
                    foreach (array_slice($history, -6) as $h) {
                        $messages[] = ['role' => $h['role'] === 'assistant' ? 'assistant' : 'user', 'content' => (string) ($h['content'] ?? '')];
                    }
                    $messages[] = ['role' => 'user', 'content' => $message];

                    $resp = Http::withToken($apiKey)->timeout(20)->post('https://api.openai.com/v1/chat/completions', [
                        'model' => $model ?: 'gpt-4o-mini',
                        'messages' => $messages,
                        'max_tokens' => 350,
                    ]);
                    $fullReply = $resp->json('choices.0.message.content');
                } else {
                    $resp = Http::timeout(20)->post(
                        "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                        [
                            'systemInstruction' => [
                                'parts' => [['text' => $systemPrompt . "\n\nReal In-Stock Products:\n" . ($catalogContext ?: 'None directly matched.')]],
                            ],
                            'contents' => [
                                ['role' => 'user', 'parts' => [['text' => $message]]],
                            ],
                        ]
                    );
                    $fullReply = $resp->json('candidates.0.content.parts.0.text');
                }
            } catch (\Throwable) {
                $fullReply = null;
            }
        }

        // Catalog-grounded fallback when API key isn't entered yet
        if (! $fullReply) {
            if (count($productCards) > 0) {
                $top = $productCards[0];
                $fullReply = "Here are the best in-stock matches I found for you! Top pick: **{$top['name']}** at **৳" . number_format($top['price']) . "**. Tap any product card below to view specs, warranty, and order with COD or EMI.";
            } else {
                $fullReply = "I couldn't find an exact in-stock match for that query right now. Try mentioning a category (e.g., *phone*, *laptop*, *earbuds*, *smartwatch*) or your budget (e.g., *under 10000 tk*)!";
            }
        }

        return [
            'enabled' => true,
            'reply' => $fullReply,
            'products' => $productCards,
        ];
    }

    protected function findRelevantInStockProducts(string $message)
    {
        $maxBudget = null;
        if (preg_match('/(?:under|below|within|max|budget|নিচে|ভিতরে)\s*(?:৳|tk|taka|bdt)?\s*(\d[\d,]*)(k)?/iu', $message, $m)) {
            $num = (float) str_replace(',', '', $m[1]);
            $maxBudget = ! empty($m[2]) ? $num * 1000 : $num;
        }

        $query = Product::query()
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->with('category:id,name,slug');

        if ($maxBudget) {
            $query->whereRaw('COALESCE(NULLIF(sale_price, 0), regular_price) <= ?', [$maxBudget]);
        }

        // Strip common filler words for broader match
        $keywords = preg_replace('/\b(under|below|best|show|me|for|in|with|price|tk|taka|bdt|please|want|need|buy|recommend|ai|budget|ami|chai|kinte|er|moddhe)\b/i', ' ', $message);
        $keywords = trim(preg_replace('/\s+/', ' ', (string) $keywords));

        if ($keywords !== '' && mb_strlen($keywords) >= 2) {
            $cloned = clone $query;
            $this->searchService->applySearch($cloned, $keywords);
            $results = $cloned->orderByDesc('is_featured')->orderByDesc('sold_count')->limit(4)->get();
            if ($results->isNotEmpty()) {
                return $results;
            }
        }

        return $query->orderByDesc('is_trending')->orderByDesc('is_featured')->limit(4)->get();
    }
}
