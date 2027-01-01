<?php

namespace App\Services\Couriers;

use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Services\Couriers\Adapters\GenericBdCourierAdapter;
use App\Services\Couriers\Adapters\PathaoAdapter;
use App\Services\Couriers\Adapters\RedxAdapter;
use App\Services\Couriers\Adapters\SteadfastAdapter;
use RuntimeException;

class CourierManager
{
    public function resolve(?string $providerKey = null): array
    {
        $query = IntegrationSetting::where('group', 'courier')->where('is_enabled', true);

        $setting = $providerKey
            ? $query->where('key', $providerKey)->first()
            : $query->orderByDesc('is_default')->orderBy('sort_order')->first();

        if (! $setting) {
            throw new RuntimeException('Selected courier provider is not enabled in Integration Settings.');
        }

        $adapter = match ($setting->key) {
            'steadfast' => new SteadfastAdapter($setting),
            'pathao' => new PathaoAdapter($setting),
            'redx' => new RedxAdapter($setting),
            'paperfly', 'ecourier', 'carrybee' => new GenericBdCourierAdapter($setting, $setting->key),
            default => throw new RuntimeException("Unsupported courier provider: {$setting->key}"),
        };

        return ['setting' => $setting, 'adapter' => $adapter];
    }

    public function transferOrder(Order $order, ?string $providerKey = null): array
    {
        ['setting' => $setting, 'adapter' => $adapter] = $this->resolve($providerKey);

        $result = $adapter->createParcel($order);

        if ($result['success']) {
            $order->update([
                'courier_provider' => $setting->key,
                'courier_consignment_id' => $result['consignment_id'] ?: null,
                'courier_tracking_code' => $result['tracking_code'] ?: null,
                'courier_status' => $result['status'] ?? 'sent',
                'courier_sent_at' => now(),
                'status' => $order->status->value === 'pending' ? 'shipped' : $order->status->value,
                'shipped_at' => $order->shipped_at ?? now(),
            ]);
        }

        return $result;
    }
}
