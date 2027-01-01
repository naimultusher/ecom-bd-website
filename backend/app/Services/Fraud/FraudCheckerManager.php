<?php

namespace App\Services\Fraud;

use App\Models\FraudCheck;
use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Http;

class FraudCheckerManager
{
    public const PROVIDERS = [
        'bdcourier' => [
            'label' => 'BD Courier (BDCourier)',
            'default_url' => 'https://bdcourier.com/api/courier-check',
        ],
        'fraudbd' => [
            'label' => 'Fraud BD',
            'default_url' => 'https://fraudbd.com/api/check-courier-info',
        ],
        'fraudcheckerbd' => [
            'label' => 'Fraud Checker BD',
            'default_url' => 'https://api.fraudcheckerbd.com/v1/check',
        ],
        'smartposbd' => [
            'label' => 'SmartPOSBD Fraud Checker',
            'default_url' => 'https://smartposbd.com/api/fraud-check',
        ],
        'pixahunt' => [
            'label' => 'Pixahunt Courier Fraud Shield',
            'default_url' => 'https://api.pixahunt.com/v1/courier-check',
        ],
        'ecomsolvebd' => [
            'label' => 'EcomSolveBD',
            'default_url' => 'https://ecomsolvebd.com/api/fraud-checker',
        ],
    ];

    public function getConfig(): array
    {
        $row = IntegrationSetting::where('key', 'fraud_shield')->first();

        return [
            'enabled' => (bool) ($row?->is_enabled ?? false),
            'default_provider' => $row?->settings['default_provider'] ?? 'bdcourier',
            'fake_threshold_rate' => (float) ($row?->settings['fake_threshold_rate'] ?? 50),
            'fake_min_cancels' => (int) ($row?->settings['fake_min_cancels'] ?? 3),
            'providers' => $row?->settings['providers'] ?? [],
            'credentials' => $row?->credentials ?? [],
        ];
    }

    public function checkPhone(string $rawPhone, ?string $providerKey = null): FraudCheck
    {
        $phone = PhoneNormalizer::normalize($rawPhone) ?? $rawPhone;
        $cfg = $this->getConfig();
        $provider = $providerKey ?: $cfg['default_provider'];

        $providerCfg = $cfg['providers'][$provider] ?? [];
        $apiKey = trim((string) ($cfg['credentials'][$provider . '_api_key'] ?? ''));
        $apiSecret = trim((string) ($cfg['credentials'][$provider . '_api_secret'] ?? ''));
        $endpoint = trim((string) ($providerCfg['endpoint_url'] ?? (self::PROVIDERS[$provider]['default_url'] ?? '')));
        $providerEnabled = (bool) ($providerCfg['enabled'] ?? false);

        // Try live external API if configured & enabled
        if ($cfg['enabled'] && $providerEnabled && $apiKey !== '' && $endpoint !== '') {
            try {
                $response = match ($provider) {
                    'bdcourier' => Http::withToken($apiKey)->timeout(15)->post($endpoint, ['phone' => $phone]),
                    'fraudbd' => Http::withHeaders(['api_key' => $apiKey, 'Accept' => 'application/json'])->timeout(15)->post($endpoint, ['phone_number' => $phone]),
                    'fraudcheckerbd' => Http::withToken($apiKey)->timeout(15)->get($endpoint, ['phone' => $phone]),
                    'smartposbd' => Http::withHeaders(['Authorization' => "Bearer {$apiKey}", 'X-API-Secret' => $apiSecret])->timeout(15)->post($endpoint, ['phone' => $phone]),
                    'pixahunt' => Http::withHeaders(['x-api-key' => $apiKey])->timeout(15)->post($endpoint, ['phone' => $phone]),
                    'ecomsolvebd' => Http::withToken($apiKey)->timeout(15)->post($endpoint, ['phone' => $phone]),
                    default => null,
                };

                if ($response && $response->successful()) {
                    $parsed = $this->parseExternalResponse($response->json() ?? [], $cfg['fake_threshold_rate'], $cfg['fake_min_cancels']);

                    return FraudCheck::updateOrCreate(
                        ['phone' => $phone],
                        [
                            'provider' => $provider,
                            'total_parcels' => $parsed['total'],
                            'success_parcels' => $parsed['success'],
                            'cancel_parcels' => $parsed['cancel'],
                            'success_rate' => $parsed['rate'],
                            'risk_level' => $parsed['risk_level'],
                            'is_fake' => $parsed['is_fake'],
                            'courier_breakdown' => $parsed['breakdown'],
                            'raw_response' => $response->json(),
                            'checked_at' => now(),
                        ]
                    );
                }
            } catch (\Throwable) {
                // Fall through cleanly to local history calculation
            }
        }

        // Local store order history calculation (fallback when external API key not active yet)
        $localOrders = Order::where('customer_phone', $phone)->get();
        $total = $localOrders->count();
        $cancel = $localOrders->whereIn('status', [
            \App\Enums\OrderStatus::Cancelled,
            \App\Enums\OrderStatus::Returned,
        ])->count();
        $success = $localOrders->where('status', \App\Enums\OrderStatus::Delivered)->count();
        $nonCancel = max(0, $total - $cancel);
        $rate = $total > 0 ? round(($nonCancel / $total) * 100, 2) : 100.00;

        $isFake = ($total >= 2 && $rate < $cfg['fake_threshold_rate']) || ($cancel >= $cfg['fake_min_cancels']);
        $risk = $isFake ? 'high' : ($cancel >= 1 && $rate < 80 ? 'medium' : ($total > 0 ? 'low' : 'unknown'));

        return FraudCheck::updateOrCreate(
            ['phone' => $phone],
            [
                'provider' => 'local_history',
                'total_parcels' => $total,
                'success_parcels' => $success,
                'cancel_parcels' => $cancel,
                'success_rate' => $rate,
                'risk_level' => $risk,
                'is_fake' => $isFake,
                'courier_breakdown' => [
                    'store_orders' => ['total' => $total, 'success' => $success, 'cancel' => $cancel],
                ],
                'raw_response' => null,
                'checked_at' => now(),
            ]
        );
    }

    /**
     * Normalize varied JSON response shapes from BD Courier, Fraud BD, etc.
     */
    protected function parseExternalResponse(array $json, float $thresholdRate, int $minCancels): array
    {
        $summary = $json['courierData']['summary']
            ?? $json['data']['summary']
            ?? $json['summary']
            ?? $json['data']
            ?? $json;

        $total = (int) ($summary['total_parcel'] ?? $summary['total_parcels'] ?? $summary['total'] ?? 0);
        $success = (int) ($summary['success_parcel'] ?? $summary['success_parcels'] ?? $summary['delivered'] ?? $summary['success'] ?? 0);
        $cancel = (int) ($summary['cancelled_parcel'] ?? $summary['cancel_parcels'] ?? $summary['cancelled'] ?? $summary['cancel'] ?? 0);

        if ($total === 0 && ($success + $cancel) > 0) {
            $total = $success + $cancel;
        }

        $rate = isset($summary['success_ratio'])
            ? (float) $summary['success_ratio']
            : ($total > 0 ? round(($success / $total) * 100, 2) : 100.00);

        $isFake = ($total >= 2 && $rate < $thresholdRate) || ($cancel >= $minCancels);
        $risk = $isFake ? 'high' : ($total > 0 && $rate < 80 ? 'medium' : ($total > 0 ? 'low' : 'unknown'));

        $breakdown = $json['courierData'] ?? $json['data']['couriers'] ?? $json['couriers'] ?? null;

        return [
            'total' => $total,
            'success' => $success,
            'cancel' => $cancel,
            'rate' => $rate,
            'risk_level' => $risk,
            'is_fake' => $isFake,
            'breakdown' => is_array($breakdown) ? $breakdown : null,
        ];
    }
}
