<?php

namespace App\Services\Voice;

use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Models\VoiceCallLog;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Http;

class AiVoiceCallService
{
    public function triggerConfirmationCall(Order $order): ?VoiceCallLog
    {
        $setting = IntegrationSetting::where('key', 'ai_voice_call')->first();
        if (! $setting || ! $setting->is_enabled) {
            return null;
        }

        $settings = $setting->settings ?? [];
        $creds = $setting->credentials ?? [];
        $endpoint = $settings['endpoint_url'] ?? '';

        $template = $settings['prompt_template'] ?? 'Order #{order_number} total {total_amount} Tk. Press 1 to confirm, 2 to cancel.';
        $script = str_replace(
            ['{customer_name}', '{order_number}', '{total_amount}'],
            [$order->customer_name, $order->order_number, (string) round((float) $order->total_amount)],
            $template
        );

        $log = VoiceCallLog::create([
            'order_id' => $order->id,
            'phone' => $order->customer_phone,
            'provider' => $settings['provider'] ?? 'custom_webhook',
            'status' => 'queued',
        ]);

        if (empty($endpoint)) {
            $log->update([
                'status' => 'failed',
                'webhook_payload' => ['error' => 'Voice provider endpoint URL not configured.'],
            ]);

            return $log;
        }

        try {
            $resp = Http::withHeaders([
                'Authorization' => 'Bearer ' . ($creds['api_key'] ?? ''),
            ])->timeout(20)->post($endpoint, [
                'to' => PhoneNormalizer::toInternational($order->customer_phone),
                'caller_id' => $settings['caller_id'] ?? null,
                'language' => $settings['language'] ?? 'bn-BD',
                'message' => $script,
                'order_number' => $order->order_number,
                'webhook_url' => rtrim(config('app.url'), '/') . '/api/webhooks/voice-call',
            ]);

            $log->update([
                'call_sid' => $resp->json('call_sid') ?? $resp->json('id'),
                'status' => $resp->successful() ? 'initiated' : 'failed',
                'webhook_payload' => $resp->json() ?? ['raw' => $resp->body()],
            ]);
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'webhook_payload' => ['error' => $e->getMessage()],
            ]);
        }

        return $log;
    }

    public function handleWebhook(array $payload): ?VoiceCallLog
    {
        $callSid = $payload['call_sid'] ?? $payload['id'] ?? null;
        $orderNumber = $payload['order_number'] ?? null;
        $digit = (string) ($payload['dtmf_digit'] ?? $payload['digit'] ?? '');

        $log = $callSid
            ? VoiceCallLog::where('call_sid', $callSid)->first()
            : ($orderNumber ? VoiceCallLog::whereHas('order', fn ($q) => $q->where('order_number', $orderNumber))->latest()->first() : null);

        if (! $log) {
            return null;
        }

        $status = match ($digit) {
            '1' => 'confirmed',
            '2' => 'cancelled',
            default => $payload['status'] ?? 'answered',
        };

        $log->update([
            'dtmf_digit' => $digit !== '' ? $digit : $log->dtmf_digit,
            'status' => $status,
            'duration_seconds' => (int) ($payload['duration'] ?? $log->duration_seconds),
            'recording_url' => $payload['recording_url'] ?? $log->recording_url,
            'webhook_payload' => $payload,
        ]);

        if ($order = $log->order) {
            if ($digit === '1' && $order->status->value === 'pending') {
                $order->update(['status' => 'confirmed', 'confirmed_at' => now()]);
            } elseif ($digit === '2' && in_array($order->status->value, ['pending', 'confirmed'], true)) {
                $order->update(['status' => 'cancelled']);
            }
        }

        return $log;
    }
}
