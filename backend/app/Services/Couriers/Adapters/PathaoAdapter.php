<?php

namespace App\Services\Couriers\Adapters;

use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Services\Couriers\CourierInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PathaoAdapter implements CourierInterface
{
    public function __construct(protected IntegrationSetting $setting) {}

    protected function baseUrl(): string
    {
        $settings = $this->setting->settings ?? [];

        return rtrim(
            $this->setting->mode === 'live'
                ? ($settings['live_url'] ?? 'https://api-hermes.pathao.com')
                : ($settings['sandbox_url'] ?? 'https://courier-api-sandbox.pathao.com'),
            '/'
        );
    }

    protected function getAccessToken(): ?string
    {
        $creds = $this->setting->credentials ?? [];
        if (empty($creds['client_id']) || empty($creds['client_secret'])) {
            return null;
        }

        return Cache::remember("pathao_token_{$this->setting->mode}", now()->addHours(12), function () use ($creds) {
            $resp = Http::timeout(15)->post($this->baseUrl() . '/aladdin/api/v1/issue-token', [
                'client_id' => $creds['client_id'],
                'client_secret' => $creds['client_secret'],
                'username' => $creds['username'] ?? '',
                'password' => $creds['password'] ?? '',
                'grant_type' => 'password',
            ]);

            return $resp->json('access_token');
        });
    }

    public function createParcel(Order $order): array
    {
        $token = $this->getAccessToken();
        $storeId = $this->setting->credentials['store_id'] ?? null;

        if (! $token || ! $storeId) {
            return ['success' => false, 'message' => 'Pathao credentials or Store ID not configured in Admin Integration Settings.'];
        }

        $resp = Http::withToken($token)->timeout(20)->post($this->baseUrl() . '/aladdin/api/v1/orders', [
            'store_id' => (int) $storeId,
            'merchant_order_id' => $order->order_number,
            'recipient_name' => $order->customer_name,
            'recipient_phone' => $order->customer_phone,
            'recipient_address' => trim("{$order->shipping_address}, {$order->thana_name}, {$order->district_name}", ', '),
            'delivery_type' => 48,
            'item_type' => 2,
            'special_instruction' => $order->order_note ?? '',
            'item_quantity' => max(1, (int) $order->items()->sum('quantity')),
            'item_weight' => max(0.5, (float) $order->total_weight_kg),
            'amount_to_collect' => (int) round((float) $order->due_amount),
            'item_description' => "Order #{$order->order_number}",
        ]);

        if (! $resp->successful()) {
            return ['success' => false, 'message' => 'Pathao API error: ' . $resp->body(), 'raw' => $resp->json()];
        }

        $data = $resp->json('data') ?? [];

        return [
            'success' => true,
            'consignment_id' => (string) ($data['consignment_id'] ?? ''),
            'tracking_code' => (string) ($data['consignment_id'] ?? ''),
            'status' => $data['order_status'] ?? 'Pending',
            'raw' => $resp->json(),
        ];
    }

    public function getStatus(string $trackingCodeOrConsignmentId): array
    {
        $token = $this->getAccessToken();
        if (! $token) {
            return ['success' => false, 'status' => null];
        }

        $resp = Http::withToken($token)->timeout(15)->get($this->baseUrl() . "/aladdin/api/v1/orders/{$trackingCodeOrConsignmentId}/info");

        return ['success' => $resp->successful(), 'status' => $resp->json('data.order_status'), 'raw' => $resp->json()];
    }
}
