<?php

namespace App\Services\Couriers\Adapters;

use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Services\Couriers\CourierInterface;
use Illuminate\Support\Facades\Http;

class SteadfastAdapter implements CourierInterface
{
    public function __construct(protected IntegrationSetting $setting) {}

    public function createParcel(Order $order): array
    {
        $creds = $this->setting->credentials ?? [];
        $baseUrl = rtrim($this->setting->settings['base_url'] ?? 'https://portal.packzy.com/api/v1', '/');

        if (empty($creds['api_key']) || empty($creds['secret_key'])) {
            return [
                'success' => false,
                'message' => 'Steadfast API Key / Secret Key not configured in Admin Integration Settings.',
            ];
        }

        $response = Http::withHeaders([
            'Api-Key' => $creds['api_key'],
            'Secret-Key' => $creds['secret_key'],
            'Content-Type' => 'application/json',
        ])->timeout(20)->post("{$baseUrl}/create_order", [
            'invoice' => $order->order_number,
            'recipient_name' => $order->customer_name,
            'recipient_phone' => $order->customer_phone,
            'recipient_address' => trim("{$order->shipping_address}, {$order->thana_name}, {$order->district_name}", ', '),
            'cod_amount' => (float) $order->due_amount,
            'note' => $order->order_note ?? '',
        ]);

        if (! $response->successful()) {
            return ['success' => false, 'message' => 'Steadfast API error: ' . $response->body(), 'raw' => $response->json()];
        }

        $data = $response->json();
        $consignment = $data['consignment'] ?? [];

        return [
            'success' => ($data['status'] ?? 0) === 200,
            'consignment_id' => (string) ($consignment['consignment_id'] ?? ''),
            'tracking_code' => (string) ($consignment['tracking_code'] ?? ''),
            'status' => $consignment['status'] ?? 'in_review',
            'raw' => $data,
        ];
    }

    public function getStatus(string $trackingCodeOrConsignmentId): array
    {
        $creds = $this->setting->credentials ?? [];
        $baseUrl = rtrim($this->setting->settings['base_url'] ?? 'https://portal.packzy.com/api/v1', '/');

        $response = Http::withHeaders([
            'Api-Key' => $creds['api_key'] ?? '',
            'Secret-Key' => $creds['secret_key'] ?? '',
        ])->timeout(15)->get("{$baseUrl}/status_by_trackingcode/{$trackingCodeOrConsignmentId}");

        return ['success' => $response->successful(), 'status' => $response->json('delivery_status'), 'raw' => $response->json()];
    }
}
