<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\SmsTemplate;
use App\Services\Sms\SmsManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendOrderSmsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public Order $order,
        public string $templateKey
    ) {}

    public function handle(SmsManager $smsManager): void
    {
        $template = SmsTemplate::where('key', $this->templateKey)->where('is_active', true)->first();
        if (! $template) {
            return;
        }

        $message = $template->render([
            'customer_name' => $this->order->customer_name,
            'order_number' => $this->order->order_number,
            'tracking_code' => $this->order->courier_tracking_code ?? 'Pending',
            'courier_name' => ucfirst((string) ($this->order->courier_provider ?? 'Courier')),
            'total_amount' => number_format((float) $this->order->total_amount),
            'due_amount' => number_format((float) $this->order->due_amount),
        ]);

        $smsManager->send($this->order->customer_phone, $message, $this->order->id);
    }
}
