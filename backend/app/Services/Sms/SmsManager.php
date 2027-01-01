<?php

namespace App\Services\Sms;

use App\Models\IntegrationSetting;
use App\Models\SmsLog;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Http;

class SmsManager
{
    public function resolveActiveProvider(?string $providerKey = null): ?IntegrationSetting
    {
        $query = IntegrationSetting::where('group', 'sms')->where('is_enabled', true);

        return $providerKey
            ? $query->where('key', $providerKey)->first()
            : $query->orderByDesc('is_default')->orderBy('sort_order')->first();
    }

    public function send(
        string $phone,
        string $message,
        ?int $orderId = null,
        ?int $campaignId = null,
        ?string $providerKey = null
    ): SmsLog {
        $normalized = PhoneNormalizer::normalize($phone) ?? $phone;
        $intlPhone = PhoneNormalizer::toInternational($normalized) ?? $normalized;
        $setting = $this->resolveActiveProvider($providerKey);

        if (! $setting) {
            return SmsLog::create([
                'order_id' => $orderId,
                'sms_campaign_id' => $campaignId,
                'provider' => $providerKey ?? 'none',
                'phone' => $normalized,
                'message' => $message,
                'status' => 'failed',
                'provider_response' => 'No active Bangladeshi SMS gateway enabled in Admin Integration Settings.',
            ]);
        }

        $creds = $setting->credentials ?? [];
        $baseUrl = $setting->settings['base_url'] ?? '';

        try {
            $resp = match ($setting->key) {
                'ssl_wireless' => Http::timeout(15)->post($baseUrl, [
                    'api_token' => $creds['api_token'] ?? '',
                    'sid' => $creds['sid'] ?? '',
                    'msisdn' => $intlPhone,
                    'sms' => $message,
                    'csms_id' => 'TH' . time() . rand(100, 999),
                ]),
                'bulksmsbd' => Http::timeout(15)->get($baseUrl, [
                    'api_key' => $creds['api_key'] ?? '',
                    'type' => 'text',
                    'number' => $intlPhone,
                    'senderid' => $creds['sender_id'] ?? '',
                    'message' => $message,
                ]),
                'mimsms' => Http::timeout(15)->post($baseUrl, [
                    'UserName' => $creds['username'] ?? '',
                    'Apikey' => $creds['api_key'] ?? '',
                    'MobileNumber' => $intlPhone,
                    'SenderName' => $creds['sender_name'] ?? '',
                    'TransactionType' => 'T',
                    'Message' => $message,
                ]),
                'alpha_sms' => Http::timeout(15)->post($baseUrl, [
                    'api_key' => $creds['api_key'] ?? '',
                    'msg' => $message,
                    'to' => $intlPhone,
                    'sender_id' => $creds['sender_id'] ?? '',
                ]),
                'greenweb' => Http::timeout(15)->asForm()->post($baseUrl, [
                    'token' => $creds['token'] ?? '',
                    'to' => $normalized,
                    'message' => $message,
                ]),
                default => null,
            };

            $ok = $resp && $resp->successful();

            return SmsLog::create([
                'order_id' => $orderId,
                'sms_campaign_id' => $campaignId,
                'provider' => $setting->key,
                'phone' => $normalized,
                'message' => $message,
                'status' => $ok ? 'sent' : 'failed',
                'provider_response' => $resp ? mb_substr($resp->body(), 0, 1000) : 'Unsupported provider.',
            ]);
        } catch (\Throwable $e) {
            return SmsLog::create([
                'order_id' => $orderId,
                'sms_campaign_id' => $campaignId,
                'provider' => $setting->key,
                'phone' => $normalized,
                'message' => $message,
                'status' => 'failed',
                'provider_response' => $e->getMessage(),
            ]);
        }
    }
}
