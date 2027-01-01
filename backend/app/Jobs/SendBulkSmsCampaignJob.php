<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\SmsCampaign;
use App\Models\User;
use App\Services\Sms\SmsManager;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class SendBulkSmsCampaignJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public function __construct(
        public SmsCampaign $campaign,
        public ?array $explicitPhones = null
    ) {}

    public function handle(SmsManager $smsManager): void
    {
        $this->campaign->update(['status' => 'sending']);

        if (is_array($this->explicitPhones) && count($this->explicitPhones) > 0) {
            $phones = collect($this->explicitPhones)
                ->map(fn ($p) => PhoneNormalizer::normalize((string) $p))
                ->filter()
                ->unique()
                ->values();
        } elseif ($this->campaign->audience === 'signed_up') {
            $phones = User::where('is_admin', false)
                ->whereNotNull('phone')
                ->pluck('phone')
                ->map(fn ($p) => PhoneNormalizer::normalize((string) $p))
                ->filter()
                ->unique()
                ->values();
        } elseif ($this->campaign->audience === 'district' && $this->campaign->district_id) {
            $phones = Order::where('district_id', $this->campaign->district_id)
                ->whereNotNull('customer_phone')
                ->pluck('customer_phone')
                ->map(fn ($p) => PhoneNormalizer::normalize((string) $p))
                ->filter()
                ->unique()
                ->values();
        } elseif ($this->campaign->audience === 'repeat_buyers') {
            $phones = Order::query()
                ->select('customer_phone', DB::raw('COUNT(*) as cnt'))
                ->whereNotNull('customer_phone')
                ->groupBy('customer_phone')
                ->having('cnt', '>=', 2)
                ->pluck('customer_phone')
                ->map(fn ($p) => PhoneNormalizer::normalize((string) $p))
                ->filter()
                ->unique()
                ->values();
        } else {
            // 'all' = merge guest/registered orders + signed-up users
            $orderPhones = Order::whereNotNull('customer_phone')->pluck('customer_phone');
            $userPhones = User::where('is_admin', false)->whereNotNull('phone')->pluck('phone');
            $phones = $orderPhones->merge($userPhones)
                ->map(fn ($p) => PhoneNormalizer::normalize((string) $p))
                ->filter()
                ->unique()
                ->values();
        }

        $this->campaign->update(['total_recipients' => $phones->count()]);

        $sent = 0;
        $failed = 0;

        foreach ($phones as $phone) {
            $log = $smsManager->send($phone, $this->campaign->message, null, $this->campaign->id, $this->campaign->provider ?: null);
            $log->status === 'sent' ? $sent++ : $failed++;
        }

        $this->campaign->update([
            'sent_count' => $sent,
            'failed_count' => $failed,
            'status' => $failed === $phones->count() && $phones->count() > 0 ? 'failed' : 'completed',
            'sent_at' => now(),
        ]);
    }
}
