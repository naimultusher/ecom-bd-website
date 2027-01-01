<?php

namespace App\Jobs;

use App\Models\IncompleteOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\SmsCampaign;
use App\Models\User;
use App\Services\AI\BanglaMarketingAgentService;
use App\Services\Sms\SmsManager;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class RunAiMarketingAgentJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public function __construct(
        public SmsCampaign $campaign,
        public string $brief,
        public string $channel = 'sms',
        public ?int $productId = null
    ) {}

    public function handle(BanglaMarketingAgentService $agent, SmsManager $smsManager): void
    {
        $this->campaign->update(['status' => 'sending']);
        $product = $this->productId ? Product::find($this->productId) : null;

        // Collect unique recipients with name + optional last purchased product
        $recipients = [];

        $addRecipient = function (?string $phone, ?string $name, ?string $lastProduct = null) use (&$recipients) {
            $norm = PhoneNormalizer::normalize($phone);
            if (! PhoneNormalizer::isValidBdMobile($norm)) {
                return;
            }
            if (! isset($recipients[$norm])) {
                $recipients[$norm] = [
                    'phone' => $norm,
                    'name' => $name ?: 'প্রিয় গ্রাহক',
                    'last_product' => $lastProduct,
                ];
            }
        };

        $audience = $this->campaign->audience;

        if ($audience === 'signed_up') {
            User::where('is_admin', false)->whereNotNull('phone')->get()->each(
                fn (User $u) => $addRecipient($u->phone, $u->name)
            );
        } elseif ($audience === 'district' && $this->campaign->district_id) {
            Order::with('items')->where('district_id', $this->campaign->district_id)->latest()->get()->each(
                fn (Order $o) => $addRecipient($o->customer_phone, $o->customer_name, $o->items->first()?->product_name)
            );
        } elseif ($audience === 'repeat_buyers') {
            $repeatPhones = Order::query()
                ->select('customer_phone', DB::raw('COUNT(*) as cnt'))
                ->whereNotNull('customer_phone')
                ->groupBy('customer_phone')
                ->having('cnt', '>=', 2)
                ->pluck('customer_phone');
            Order::with('items')->whereIn('customer_phone', $repeatPhones)->latest()->get()->each(
                fn (Order $o) => $addRecipient($o->customer_phone, $o->customer_name, $o->items->first()?->product_name)
            );
        } elseif ($audience === 'abandoned') {
            IncompleteOrder::where('status', 'abandoned')->latest()->get()->each(
                fn (IncompleteOrder $io) => $addRecipient($io->customer_phone, $io->customer_name)
            );
        } else {
            Order::with('items')->latest()->get()->each(
                fn (Order $o) => $addRecipient($o->customer_phone, $o->customer_name, $o->items->first()?->product_name)
            );
            User::where('is_admin', false)->whereNotNull('phone')->get()->each(
                fn (User $u) => $addRecipient($u->phone, $u->name)
            );
        }

        $this->campaign->update(['total_recipients' => count($recipients)]);

        $sent = 0;
        $failed = 0;

        foreach ($recipients as $r) {
            $aiResult = $agent->generateBanglaMessage(
                $this->brief,
                $r['name'],
                $product,
                $r['last_product'],
                $this->channel
            );

            if ($this->channel === 'whatsapp') {
                $log = $agent->sendWhatsappToCustomer($r['phone'], $aiResult['message']);
            } else {
                $log = $smsManager->send($r['phone'], $aiResult['message'], null, $this->campaign->id);
            }

            $log->status === 'sent' ? $sent++ : $failed++;
        }

        $this->campaign->update([
            'sent_count' => $sent,
            'failed_count' => $failed,
            'status' => ($failed === count($recipients) && count($recipients) > 0) ? 'failed' : 'completed',
            'sent_at' => now(),
        ]);
    }
}
