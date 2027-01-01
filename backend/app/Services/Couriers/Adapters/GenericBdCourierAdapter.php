<?php

namespace App\Services\Couriers\Adapters;

use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Services\Couriers\CourierInterface;
use Illuminate\Support\Facades\Http;

class GenericBdCourierAdapter implements CourierInterface
{
    public function __construct(
        protected IntegrationSetting $setting,
        protected string $providerKey
    ) {}

    public function createParcel(Order $order): array
    {
        $creds = $this->setting->credentials ?? [];
        $settings = $this->setting->settings ?? [];
        $baseUrl = rtrim($this->setting->mode === 'live' ? ($settings['live_url'] ?? $settings['base_url'] ?? '') : ($settings['sandbox_url'] ?? $settings['base_url'] ?? ''), '/');

        if (empty($creds) || empty(array_filter($creds))) {
            return [
                'success' => false,
                'message' => "{$this->setting->label} credentials are not configured in Admin Integration Settings.",
            ];
        }

        // Standardized adapter dispatch per provider (Paperfly / eCourier / Carrybee)
        if ($this->providerKey === 'paperfly') {
            $resp = Http::withBasicAuth($creds['username'] ?? '', $creds['password'] ?? '')
                ->withHeaders(['paperflykey' => $creds['api_key'] ?? ''])
                ->timeout(20)
                ->post("{$baseUrl}/merchant/api/service/new_order.php", [
                    'merOrderRef' => $order->order_number,
                    'custname' => $order->customer_name,
                    'custaddress' => $order->shipping_address,
                    'customermobile' => $order->customer_phone,
                    'customerThana' => $order->thana_name,
                    'customerDistrict' => $order->district_name,
                    'packagePrice' => (float) $order->due_amount,
                    'max_weight' => (string) max(0.5, (float) $order->total_weight_kg),
                    'productBrief' => "Order #{$order->order_number}",
                ]);
            $code = (string) ($resp->json('success.tracking_number') ?? '');

            return ['success' => $resp->successful() && $code !== '', 'consignment_id' => $code, 'tracking_code' => $code, 'status' => 'created', 'raw' => $resp->json()];
        }

        if ($this->providerKey === 'ecourier') {
            $resp = Http::withHeaders([
                'USER-ID' => $creds['user_id'] ?? '',
                'API-KEY' => $creds['api_key'] ?? '',
                'API-SECRET' => $creds['api_secret'] ?? '',
            ])->timeout(20)->post("{$baseUrl}/order-place", [
                'recipient_name' => $order->customer_name,
                'recipient_mobile' => $order->customer_phone,
                'recipient_city' => $order->district_name,
                'recipient_area' => $order->thana_name,
                'recipient_address' => $order->shipping_address,
                'package_code' => '#1411',
                'product_price' => (float) $order->due_amount,
                'payment_method' => $order->due_amount > 0 ? 'COD' : 'MPAY',
                'recipient_invoice' => $order->order_number,
            ]);
            $code = (string) ($resp->json('ID') ?? '');

            return ['success' => $resp->successful() && $code !== '', 'consignment_id' => $code, 'tracking_code' => $code, 'status' => 'placed', 'raw' => $resp->json()];
        }

        // Carrybee
        $resp = Http::withHeaders([
            'Client-ID' => $creds['client_id'] ?? '',
            'Client-Secret' => $creds['client_secret'] ?? '',
            'Client-Context' => $creds['client_context'] ?? '',
        ])->timeout(20)->post("{$baseUrl}/api/v2/orders", [
            'store_id' => $creds['store_id'] ?? '',
            'merchant_order_id' => $order->order_number,
            'delivery_type' => 1,
            'product_type' => 1,
            'recipient_phone' => $order->customer_phone,
            'recipient_name' => $order->customer_name,
            'recipient_address' => trim("{$order->shipping_address}, {$order->thana_name}, {$order->district_name}", ', '),
            'item_weight' => (int) round(max(0.5, (float) $order->total_weight_kg) * 1000),
            'collectable_amount' => (int) round((float) $order->due_amount),
        ]);
        $code = (string) ($resp->json('data.order.consignment_id') ?? '');

        return ['success' => $resp->successful() && $code !== '', 'consignment_id' => $code, 'tracking_code' => $code, 'status' => 'pending', 'raw' => $resp->json()];
    }

    public function getStatus(string $trackingCodeOrConsignmentId): array
    {
        return ['success' => false, 'status' => null, 'message' => 'Use webhook sync for real-time tracking updates.'];
    }
}
