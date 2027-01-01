<?php

namespace App\Services\AI;

use App\Models\IntegrationSetting;
use App\Models\Product;
use App\Models\WhatsappLog;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Http;

class BanglaMarketingAgentService
{
    public function getSetting(): ?IntegrationSetting
    {
        return IntegrationSetting::where('key', 'ai_marketing_agent')->first();
    }

    public function generateBanglaMessage(
        string $campaignBrief,
        string $customerName = 'প্রিয় গ্রাহক',
        ?Product $product = null,
        ?string $lastProductName = null,
        ?string $overrideChannel = null
    ): array {
        $setting = $this->getSetting();
        $settings = $setting?->settings ?? [];
        $creds = $setting?->credentials ?? [];

        $provider = $settings['provider'] ?? 'gemini';
        $model = $settings['model'] ?? ($provider === 'openai' ? 'gpt-4o-mini' : 'gemini-2.0-flash');
        $channel = $overrideChannel ?: ($settings['channel'] ?? 'sms');
        $tone = $settings['tone'] ?? 'friendly';
        $storeLink = rtrim((string) ($settings['store_link'] ?? env('FRONTEND_URL', 'http://localhost:3000')), '/');
        $maxChars = $channel === 'sms' ? (int) ($settings['max_length'] ?? 220) : 600;
        $systemPrompt = $settings['system_prompt'] ?? 'আপনি একটি আধুনিক বাংলাদেশি ই-কমার্স স্টোরের দক্ষ মার্কেটিং এজেন্ট। সবসময় শুদ্ধ, আকর্ষণীয় এবং সংক্ষিপ্ত বাংলায় (বাংলা হরফে) মার্কেটিং মেসেজ লিখুন।';

        $apiKey = $provider === 'openai'
            ? trim((string) ($creds['openai_api_key'] ?? ''))
            : trim((string) ($creds['gemini_api_key'] ?? ''));

        $productContext = '';
        $link = $storeLink;
        if ($product) {
            $price = number_format($product->effective_price);
            $productContext = "Featured Product: {$product->name}, Price: ৳{$price}";
            $link = "{$storeLink}/product/{$product->slug}";
        }

        $userPrompt = implode("\n", array_filter([
            "Write ONE promotional marketing message strictly in natural Bangla script (বাংলা).",
            "Channel: " . strtoupper($channel) . " (keep under {$maxChars} characters).",
            "Tone: {$tone}.",
            "Customer Name: {$customerName}.",
            $lastProductName ? "Customer previously bought: {$lastProductName}." : null,
            $productContext ?: null,
            "Offer / Campaign Brief: {$campaignBrief}",
            "Include this link at the end: {$link}",
            "Return ONLY the final Bangla message text — no quotes, no headings, no English explanation.",
        ]));

        $generated = null;

        if ($setting?->is_enabled && $apiKey !== '') {
            try {
                if ($provider === 'openai') {
                    $resp = Http::withToken($apiKey)->timeout(25)->post('https://api.openai.com/v1/chat/completions', [
                        'model' => $model ?: 'gpt-4o-mini',
                        'messages' => [
                            ['role' => 'system', 'content' => $systemPrompt],
                            ['role' => 'user', 'content' => $userPrompt],
                        ],
                        'max_tokens' => 350,
                        'temperature' => 0.7,
                    ]);
                    $generated = trim((string) $resp->json('choices.0.message.content'));
                } else {
                    $resp = Http::timeout(25)->post(
                        "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                        [
                            'systemInstruction' => [
                                'parts' => [['text' => $systemPrompt]],
                            ],
                            'contents' => [
                                ['role' => 'user', 'parts' => [['text' => $userPrompt]]],
                            ],
                        ]
                    );
                    $generated = trim((string) $resp->json('candidates.0.content.parts.0.text'));
                }
            } catch (\Throwable) {
                $generated = null;
            }
        }

        $usedFallback = false;
        if (! $generated) {
            $usedFallback = true;
            $prodLine = $product
                ? " এখন {$product->name} পাচ্ছেন মাত্র ৳" . number_format($product->effective_price) . "!"
                : '';
            $generated = "আসসালামু আলাইকুম {$customerName}! {$campaignBrief}{$prodLine} সীমিত সময়ের অফার—এখনই অর্ডার করুন: {$link}";
        }

        return [
            'message' => $generated,
            'provider' => $provider,
            'model' => $model,
            'used_fallback' => $usedFallback,
            'enabled' => (bool) ($setting?->is_enabled ?? false),
            'has_api_key' => $apiKey !== '',
            'char_count' => mb_strlen($generated),
        ];
    }

    public function sendWhatsappToCustomer(string $phone, string $message): WhatsappLog
    {
        $setting = IntegrationSetting::where('key', 'whatsapp_cloud')->first();
        $intlPhone = PhoneNormalizer::toInternational($phone) ?? preg_replace('/\D+/', '', $phone);

        if (! $setting || ! $setting->is_enabled) {
            return WhatsappLog::create([
                'recipient_phone' => $intlPhone ?: $phone,
                'message_body' => $message,
                'status' => 'failed',
                'provider_response' => 'Meta WhatsApp Cloud API is disabled in Integration Hub.',
            ]);
        }

        $creds = $setting->credentials ?? [];
        $version = $setting->settings['graph_version'] ?? 'v21.0';

        if (empty($creds['access_token']) || empty($creds['phone_number_id'])) {
            return WhatsappLog::create([
                'recipient_phone' => $intlPhone ?: $phone,
                'message_body' => $message,
                'status' => 'failed',
                'provider_response' => 'WhatsApp Cloud API credentials missing.',
            ]);
        }

        try {
            $resp = Http::withToken($creds['access_token'])
                ->timeout(20)
                ->post("https://graph.facebook.com/{$version}/{$creds['phone_number_id']}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $intlPhone,
                    'type' => 'text',
                    'text' => ['preview_url' => true, 'body' => $message],
                ]);

            return WhatsappLog::create([
                'recipient_phone' => $intlPhone,
                'message_body' => $message,
                'provider_message_id' => $resp->json('messages.0.id'),
                'status' => $resp->successful() ? 'sent' : 'failed',
                'provider_response' => mb_substr($resp->body(), 0, 1000),
            ]);
        } catch (\Throwable $e) {
            return WhatsappLog::create([
                'recipient_phone' => $intlPhone,
                'message_body' => $message,
                'status' => 'failed',
                'provider_response' => $e->getMessage(),
            ]);
        }
    }
}
