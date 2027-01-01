<?php

namespace App\Services\Marketing;

use App\Models\IntegrationSetting;
use App\Models\Order;
use Illuminate\Support\Facades\Http;

class MetaCapiService
{
    public function sendPurchaseEvent(Order $order): bool
    {
        $setting = IntegrationSetting::where('key', 'meta_pixel')->first();
        if (! $setting || ! $setting->is_enabled) {
            return false;
        }

        $pixelId = $setting->public_config['pixel_id'] ?? null;
        $token = $setting->credentials['capi_access_token'] ?? null;

        if (! $pixelId || ! $token) {
            return false;
        }

        $payload = [
            'data' => [
                [
                    'event_name' => 'Purchase',
                    'event_time' => time(),
                    'event_id' => $order->order_number,
                    'action_source' => 'website',
                    'user_data' => [
                        'ph' => [hash('sha256', '88' . $order->customer_phone)],
                        'client_ip_address' => $order->customer_ip,
                        'client_user_agent' => $order->user_agent,
                    ],
                    'custom_data' => [
                        'currency' => 'BDT',
                        'value' => (float) $order->total_amount,
                        'order_id' => $order->order_number,
                    ],
                ],
            ],
        ];

        if (! empty($setting->settings['test_event_code'])) {
            $payload['test_event_code'] = $setting->settings['test_event_code'];
        }

        $resp = Http::timeout(15)->post(
            "https://graph.facebook.com/v21.0/{$pixelId}/events?access_token={$token}",
            $payload
        );

        return $resp->successful();
    }
}
