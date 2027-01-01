<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class SslCommerzService
{
    protected function setting(): IntegrationSetting
    {
        $setting = IntegrationSetting::where('key', 'sslcommerz')->where('is_enabled', true)->first();
        if (! $setting) {
            throw new RuntimeException('SSLCommerz is currently disabled in Admin Integration Settings.');
        }

        return $setting;
    }

    protected function baseUrl(IntegrationSetting $setting): string
    {
        return $setting->mode === 'live'
            ? 'https://securepay.sslcommerz.com'
            : 'https://sandbox.sslcommerz.com';
    }

    public function initiate(Order $order, float $payableAmount, string $gatewayLabel = 'sslcommerz'): array
    {
        $setting = $this->setting();
        $creds = $setting->credentials ?? [];

        if (empty($creds['store_id']) || empty($creds['store_password'])) {
            return [
                'success' => false,
                'message' => 'SSLCommerz Store ID / Password not configured in Admin Integration Settings.',
            ];
        }

        $tranId = 'TXN-' . $order->order_number . '-' . strtoupper(Str::random(5));
        $appUrl = rtrim(config('app.url'), '/');

        Payment::create([
            'order_id' => $order->id,
            'transaction_id' => $tranId,
            'gateway' => $gatewayLabel,
            'currency' => 'BDT',
            'amount' => $payableAmount,
            'status' => 'pending',
        ]);

        $payload = [
            'store_id' => $creds['store_id'],
            'store_passwd' => $creds['store_password'],
            'total_amount' => number_format($payableAmount, 2, '.', ''),
            'currency' => 'BDT',
            'tran_id' => $tranId,
            'success_url' => "{$appUrl}/api/payments/sslcommerz/success",
            'fail_url' => "{$appUrl}/api/payments/sslcommerz/fail",
            'cancel_url' => "{$appUrl}/api/payments/sslcommerz/cancel",
            'ipn_url' => "{$appUrl}/api/payments/sslcommerz/ipn",
            'shipping_method' => 'Courier',
            'product_name' => "Order {$order->order_number}",
            'product_category' => 'E-Commerce',
            'product_profile' => 'physical-goods',
            'cus_name' => $order->customer_name,
            'cus_email' => $order->customer_email ?: 'customer@techhaatbd.com',
            'cus_add1' => $order->shipping_address,
            'cus_city' => $order->district_name ?: 'Dhaka',
            'cus_country' => 'Bangladesh',
            'cus_phone' => $order->customer_phone,
            'ship_name' => $order->customer_name,
            'ship_add1' => $order->shipping_address,
            'ship_city' => $order->district_name ?: 'Dhaka',
            'ship_country' => 'Bangladesh',
            'value_a' => $order->order_number,
        ];

        $response = Http::asForm()->timeout(25)->post($this->baseUrl($setting) . '/gwprocess/v4/api.php', $payload);
        $data = $response->json();

        if (! $response->successful() || empty($data['GatewayPageURL'])) {
            return [
                'success' => false,
                'message' => $data['failedreason'] ?? 'Unable to initiate SSLCommerz payment session.',
                'raw' => $data,
            ];
        }

        return [
            'success' => true,
            'transaction_id' => $tranId,
            'redirect_url' => $data['GatewayPageURL'],
        ];
    }

    /**
     * Server-to-server val_id verification with idempotency.
     */
    public function verifyAndCapture(array $payload): array
    {
        $setting = IntegrationSetting::where('key', 'sslcommerz')->first();
        if (! $setting) {
            return ['success' => false, 'message' => 'SSLCommerz setting not found.'];
        }

        $tranId = $payload['tran_id'] ?? null;
        $valId = $payload['val_id'] ?? null;

        if (! $tranId || ! $valId) {
            return ['success' => false, 'message' => 'Missing tran_id or val_id.'];
        }

        $creds = $setting->credentials ?? [];
        $validationResp = Http::timeout(20)->get($this->baseUrl($setting) . '/validator/api/validationserverAPI.php', [
            'val_id' => $valId,
            'store_id' => $creds['store_id'] ?? '',
            'store_passwd' => $creds['store_password'] ?? '',
            'format' => 'json',
        ]);

        $verified = $validationResp->json();
        $isValidStatus = in_array($verified['status'] ?? '', ['VALID', 'VALIDATED'], true);

        return DB::transaction(function () use ($tranId, $valId, $verified, $isValidStatus, $payload) {
            $payment = Payment::where('transaction_id', $tranId)->lockForUpdate()->first();
            if (! $payment) {
                return ['success' => false, 'message' => 'Payment record not found.'];
            }

            // Idempotent: already captured
            if ($payment->status === 'paid') {
                return ['success' => true, 'already_processed' => true, 'order_number' => $payment->order?->order_number];
            }

            if (! $isValidStatus) {
                $payment->update([
                    'status' => 'failed',
                    'val_id' => $valId,
                    'gateway_response' => $verified ?: $payload,
                ]);

                return ['success' => false, 'message' => 'Transaction verification failed.', 'order_number' => $payment->order?->order_number];
            }

            $verifiedAmount = (float) ($verified['amount'] ?? 0);
            if (abs($verifiedAmount - (float) $payment->amount) > 1.0) {
                return ['success' => false, 'message' => 'Payment amount mismatch.'];
            }

            $payment->update([
                'status' => 'paid',
                'val_id' => $valId,
                'bank_tran_id' => $verified['bank_tran_id'] ?? null,
                'gateway_response' => $verified,
                'paid_at' => now(),
            ]);

            $order = $payment->order()->lockForUpdate()->first();
            if ($order) {
                $newPaid = (float) $order->payments()->where('status', 'paid')->sum('amount');
                $newDue = max(0.0, (float) $order->total_amount - $newPaid);

                $order->update([
                    'paid_amount' => $newPaid,
                    'due_amount' => $newDue,
                    'payment_status' => $newDue <= 0.01 ? PaymentStatus::Paid : PaymentStatus::PartialPaid,
                    'status' => $order->status->value === 'pending' ? 'confirmed' : $order->status->value,
                    'confirmed_at' => $order->confirmed_at ?? now(),
                ]);
            }

            return ['success' => true, 'order_number' => $order?->order_number];
        });
    }
}
