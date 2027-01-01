<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\Marketing\MetaCapiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendMetaCapiEventJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function handle(MetaCapiService $service): void
    {
        $service->sendPurchaseEvent($this->order);
    }
}
