<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\Voice\AiVoiceCallService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class TriggerAiVoiceCallJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public Order $order) {}

    public function handle(AiVoiceCallService $service): void
    {
        $service->triggerConfirmationCall($this->order);
    }
}
