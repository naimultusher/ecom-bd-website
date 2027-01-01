<?php

namespace App\Services\Whatsapp;

use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Models\WhatsappLog;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Http;

class WhatsappCloudService
{
    public function sendNewOrderAdminAlert(Order $order): ?WhatsappLog
    {
        $setting = IntegrationSetting::where('key', 'whatsapp_cloud')->first();
        if (! $setting || ! $setting->is_enabled) {
            return null;
        }

        $order->loadMissing('items');
        $frontendUrl = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');
        $recipient = PhoneNormalizer::toInternational($setting->settings['admin_recipient_phone'] ?? '')
            ?? preg_replace('/\D+/', '', (string) ($setting->settings['admin_recipient_phone'] ?? ''));

        $lines = [
            "🛍️ *NEW ORDER: #{$order->order_number}*",
            "━━━━━━━━━━━━━━━━",
            "👤 *Customer:* {$order->customer_name}",
            "📞 *Phone:* {$order->customer_phone}",
            "📍 *Address:* {$order->shipping_address}, {$order->thana_name}, {$order->district_name}",
            "💳 *Payment:* " . strtoupper($order->payment_method->value) . " ({$order->payment_status->value})",
            "",
            "*Ordered Items:*",
        ];

        foreach ($order->items as $i => $item) {
            $url = $item->product_slug ? "{$frontendUrl}/product/{$item->product_slug}" : $frontendUrl;
            $variant = $item->variant_title ? " ({$item->variant_title})" : '';
            $lines[] = ($i + 1) . ". {$item->product_name}{$variant} × {$item->quantity} — ৳" . number_format((float) $item->line_total);
            $lines[] = "   🔗 {$url}";
        }

        $lines[] = "";
        $lines[] = "Subtotal: ৳" . number_format((float) $order->subtotal);
        if ((float) $order->discount_amount > 0) {
            $lines[] = "Discount: -৳" . number_format((float) $order->discount_amount);
        }
        $lines[] = "Delivery: ৳" . number_format((float) $order->delivery_charge);
        $lines[] = "*Paid:* ৳" . number_format((float) $order->paid_amount);
        $lines[] = "*COD Due:* ৳" . number_format((float) $order->due_amount);

        $body = implode("\n", $lines);
        $creds = $setting->credentials ?? [];
        $version = $setting->settings['graph_version'] ?? 'v21.0';

        if (empty($creds['access_token']) || empty($creds['phone_number_id']) || empty($recipient)) {
            return WhatsappLog::create([
                'order_id' => $order->id,
                'recipient_phone' => $recipient ?: 'unconfigured',
                'message_body' => $body,
                'status' => 'failed',
                'provider_response' => 'Meta WhatsApp Cloud API credentials or recipient number missing.',
            ]);
        }

        try {
            $resp = Http::withToken($creds['access_token'])
                ->timeout(20)
                ->post("https://graph.facebook.com/{$version}/{$creds['phone_number_id']}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $recipient,
                    'type' => 'text',
                    'text' => ['preview_url' => true, 'body' => $body],
                ]);

            return WhatsappLog::create([
                'order_id' => $order->id,
                'recipient_phone' => $recipient,
                'message_body' => $body,
                'provider_message_id' => $resp->json('messages.0.id'),
                'status' => $resp->successful() ? 'sent' : 'failed',
                'provider_response' => mb_substr($resp->body(), 0, 1000),
            ]);
        } catch (\Throwable $e) {
            return WhatsappLog::create([
                'order_id' => $order->id,
                'recipient_phone' => $recipient,
                'message_body' => $body,
                'status' => 'failed',
                'provider_response' => $e->getMessage(),
            ]);
        }
    }
}
