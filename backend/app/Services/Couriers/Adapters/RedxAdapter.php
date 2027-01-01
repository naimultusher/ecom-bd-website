<?php

namespace App\Services\Couriers\Adapters;

use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Services\Couriers\CourierInterface;
use Illuminate\Support\Facades\Http;

class RedxAdapter implements CourierInterface
{
    public function __construct(protected IntegrationSetting $setting) {}

    protected function baseUrl(): string
    {
        $s = $this->setting->settings ?? [];

        return rtrim($this->setting->mode === 'live' ? ($s['live_url'] ?? 'https://openapi.redx.com.bd/v1.0.0-beta') : ($s['sandbox_url'] ?? 'https://sandbox.redx.com.bd/v1.0.0-beta'), '/');
    }

    public function createParcel(Order $order): array
    {
        $token = $this->setting->credentials['api_token'] ?? null;
        if (! $token) {
            return ['success' => false, 'message' => 'RedX API token not configured.'];
        }

        $resp = Http::withHeaders(['API-ACCESS-TOKEN' => "Bearer {$token}"])
            ->timeout(20)
            ->post($this->baseUrl() . '/parcel', [
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'delivery_area' => $order->thana_name ?? $order->district_name ?? 'Dhaka',
                'delivery_area_id' => 1,
                'customer_address' => trim("{$order->shipping_address}, {$order->thana_name}, {$order->district_name}", ', '),
                'merchant_invoice_id' => $order->order_number,
                'cash_collection_amount' => (int) round((float) $order->due_amount),
                'parcel_weight' => (int) round(max(0.5, (float) $order->total_weight_kg) * 1000),
                'instruction' => $order->order_note ?? '',
                'value' => (int) round((float) $order->total_amount),
            ]);

        if (! $resp->successful()) {
            return ['success' => false, 'message' => 'RedX API error: ' . $resp->body(), 'raw' => $resp->json()];
        }

        $tracking = (string) ($resp->json('tracking_id') ?? '');

        return ['success' => $tracking !== '', 'consignment_id' => $tracking, 'tracking_code' => $tracking, 'status' => 'pickup-pending', 'raw' => $resp->json()];
    }

    public function getStatus(string $trackingCodeOrConsignmentId): array
    {
        $token = $this->setting->credentials['api_token'] ?? '';
        $resp = Http::withHeaders(['API-ACCESS-TOKEN' => "Bearer {$token}"])->timeout(15)->get($this->baseUrl() . "/parcel/track/{$trackingCodeOrConsignmentId}");

        return ['success' => $resp->successful(), 'status' => $resp->json('tracking.0.message_en'), 'raw' => $resp->json()];
    }
}
