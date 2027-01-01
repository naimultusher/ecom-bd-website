<?php

namespace App\Services;

use App\Models\IntegrationSetting;
use App\Models\PhoneOtp;
use App\Services\Sms\SmsManager;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(protected SmsManager $smsManager) {}

    public function config(): array
    {
        $setting = IntegrationSetting::where('key', 'phone_otp')->first();
        $pub = $setting?->public_config ?? [];
        $internal = $setting?->settings ?? [];

        return [
            'enabled' => (bool) ($setting?->is_enabled ?? false),
            'require_on_checkout' => (bool) ($pub['require_on_checkout'] ?? true),
            'require_on_signup' => (bool) ($pub['require_on_signup'] ?? true),
            'otp_length' => 4,
            'resend_seconds' => (int) ($pub['resend_seconds'] ?? 60),
            'expiry_minutes' => (int) ($pub['expiry_minutes'] ?? 5),
            'max_attempts' => (int) ($internal['max_attempts'] ?? 5),
            'message_template' => (string) ($internal['message_template'] ?? 'Your TechHaat BD verification code is {otp}. Valid for {minutes} minutes. Do not share this code.'),
        ];
    }

    public function isRequiredFor(string $purpose): bool
    {
        $cfg = $this->config();
        if (! $cfg['enabled']) {
            return false;
        }

        return $purpose === 'checkout' ? $cfg['require_on_checkout'] : $cfg['require_on_signup'];
    }

    public function send(string $rawPhone, string $purpose, ?string $ip = null): array
    {
        $phone = PhoneNormalizer::normalize($rawPhone);
        if (! PhoneNormalizer::isValidBdMobile($phone)) {
            throw ValidationException::withMessages([
                'phone' => ['Please enter a valid 11-digit Bangladeshi mobile number (01XXXXXXXXX).'],
            ]);
        }

        $cfg = $this->config();

        // Resend cooldown check
        $latest = PhoneOtp::where('phone', $phone)
            ->where('purpose', $purpose)
            ->latest()
            ->first();

        if ($latest && $latest->created_at->diffInSeconds(now()) < $cfg['resend_seconds']) {
            $wait = $cfg['resend_seconds'] - (int) $latest->created_at->diffInSeconds(now());
            throw ValidationException::withMessages([
                'phone' => ["Please wait {$wait} seconds before requesting a new OTP."],
            ]);
        }

        // 4-digit cryptographically random OTP
        $code = (string) random_int(1000, 9999);

        PhoneOtp::create([
            'phone' => $phone,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes($cfg['expiry_minutes']),
            'ip_address' => $ip,
        ]);

        $message = str_replace(
            ['{otp}', '{minutes}'],
            [$code, (string) $cfg['expiry_minutes']],
            $cfg['message_template']
        );

        $smsLog = $this->smsManager->send($phone, $message);

        $isLocalDebug = config('app.env') === 'local' && config('app.debug') === true;

        $payload = [
            'sent' => $smsLog->status === 'sent',
            'phone' => $phone,
            'expires_in_seconds' => $cfg['expiry_minutes'] * 60,
            'resend_seconds' => $cfg['resend_seconds'],
            'sms_status' => $smsLog->status,
            'message' => $smsLog->status === 'sent'
                ? "A 4-digit OTP has been sent to {$phone}."
                : ($isLocalDebug
                    ? "SMS gateway not enabled yet — use local test OTP below."
                    : "Unable to send OTP right now. Please try again later."),
        ];

        // Expose OTP only in local debug when SMS gateway isn't configured yet
        if ($isLocalDebug && $smsLog->status !== 'sent') {
            $payload['dev_otp'] = $code;
        }

        return $payload;
    }

    public function verify(string $rawPhone, string $purpose, string $code): array
    {
        $phone = PhoneNormalizer::normalize($rawPhone);
        if (! PhoneNormalizer::isValidBdMobile($phone)) {
            throw ValidationException::withMessages(['phone' => ['Invalid Bangladeshi mobile number.']]);
        }

        $cfg = $this->config();
        $otp = PhoneOtp::where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('token_used_at')
            ->latest()
            ->first();

        if (! $otp) {
            throw ValidationException::withMessages(['code' => ['No OTP request found. Please send a new OTP.']]);
        }

        if ($otp->expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => ['This OTP has expired. Please request a new one.']]);
        }

        if ($otp->attempts >= $cfg['max_attempts']) {
            throw ValidationException::withMessages(['code' => ['Too many invalid attempts. Please request a new OTP.']]);
        }

        if (! Hash::check(trim($code), $otp->code_hash)) {
            $otp->increment('attempts');
            throw ValidationException::withMessages(['code' => ['Invalid 4-digit OTP code.']]);
        }

        $token = (string) Str::uuid();
        $otp->update([
            'verified_at' => now(),
            'verification_token' => $token,
        ]);

        return [
            'verified' => true,
            'phone' => $phone,
            'verification_token' => $token,
            'message' => 'Phone number verified successfully!',
        ];
    }

    public function consumeToken(?string $token, string $phone, string $purpose): bool
    {
        if (! $token) {
            return false;
        }

        $normalized = PhoneNormalizer::normalize($phone);
        $otp = PhoneOtp::where('verification_token', $token)
            ->where('phone', $normalized)
            ->where('purpose', $purpose)
            ->whereNotNull('verified_at')
            ->whereNull('token_used_at')
            ->where('expires_at', '>=', now()->subMinutes(15)) // Allow short grace after verification
            ->first();

        if (! $otp) {
            return false;
        }

        $otp->update(['token_used_at' => now()]);

        return true;
    }
}
