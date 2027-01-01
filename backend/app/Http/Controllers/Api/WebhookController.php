<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Voice\AiVoiceCallService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function courier(Request $request, string $provider): JsonResponse
    {
        $consignmentId = $request->input('consignment_id')
            ?? $request->input('tracking_code')
            ?? $request->input('tracking_id');

        $invoice = $request->input('invoice') ?? $request->input('merchant_order_id') ?? $request->input('merchant_invoice_id');
        $rawStatus = strtolower((string) ($request->input('status') ?? $request->input('order_status') ?? ''));

        $order = Order::query()
            ->when($consignmentId, fn ($q) => $q->where('courier_consignment_id', $consignmentId)->orWhere('courier_tracking_code', $consignmentId))
            ->when(! $consignmentId && $invoice, fn ($q) => $q->where('order_number', $invoice))
            ->first();

        if (! $order) {
            return response()->json(['status' => 'ignored', 'message' => 'Order not matched.']);
        }

        $mappedOrderStatus = match (true) {
            str_contains($rawStatus, 'delivered') => 'delivered',
            str_contains($rawStatus, 'return') => 'returned',
            str_contains($rawStatus, 'cancel') => 'cancelled',
            str_contains($rawStatus, 'transit'), str_contains($rawStatus, 'shipped') => 'shipped',
            default => $order->status->value,
        };

        $order->update([
            'courier_provider' => $provider,
            'courier_status' => $rawStatus ?: $order->courier_status,
            'status' => $mappedOrderStatus,
            'delivered_at' => $mappedOrderStatus === 'delivered' ? ($order->delivered_at ?? now()) : $order->delivered_at,
        ]);

        return response()->json(['status' => 'ok', 'order_number' => $order->order_number]);
    }

    public function voiceCall(Request $request, AiVoiceCallService $service): JsonResponse
    {
        $log = $service->handleWebhook($request->all());

        if (! $log) {
            return response()->json(['status' => 'ignored'], 404);
        }

        return response()->json(['status' => 'ok', 'call_status' => $log->status]);
    }
}
