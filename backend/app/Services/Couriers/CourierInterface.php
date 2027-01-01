<?php

namespace App\Services\Couriers;

use App\Models\Order;

interface CourierInterface
{
    public function createParcel(Order $order): array;

    public function getStatus(string $trackingCodeOrConsignmentId): array;
}
