<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\Whatsapp\WhatsappCloudService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendAdminWhatsappAlertJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Order $order) {}

    public function handle(WhatsappCloudService $service): void
    {
        $service->sendNewOrderAdminAlert($this->order);
    }
}
