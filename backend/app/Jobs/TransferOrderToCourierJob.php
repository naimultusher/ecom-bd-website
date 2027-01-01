<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\Couriers\CourierManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class TransferOrderToCourierJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Order $order,
        public ?string $providerKey = null
    ) {}

    public function handle(CourierManager $manager): void
    {
        $result = $manager->transferOrder($this->order, $this->providerKey);

        if ($result['success']) {
            SendOrderSmsJob::dispatch($this->order->fresh(), 'order_shipped');
        }
    }
}
