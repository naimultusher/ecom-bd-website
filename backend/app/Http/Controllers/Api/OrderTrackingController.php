<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderTrackingController extends Controller
{
    public function track(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => 'required|string|max:24',
            'order_number' => 'nullable|string|max:50',
        ]);

        $phone = PhoneNormalizer::normalize($data['phone']);
        if (! PhoneNormalizer::isValidBdMobile($phone)) {
            return response()->json([
                'message' => 'Please enter a valid 11-digit Bangladeshi mobile number (01XXXXXXXXX).',
            ], 422);
        }

        $query = Order::with('items')
            ->where('customer_phone', $phone)
            ->latest();

        if (! empty($data['order_number'])) {
            $query->where('order_number', strtoupper(trim($data['order_number'])));
        }

        $orders = $query->limit(10)->get()->map(fn (Order $order) => [
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'timeline_step' => $order->status->timelineStep(),
            'payment_method' => $order->payment_method->value,
            'payment_status' => $order->payment_status->value,
            'courier_provider' => $order->courier_provider,
            'courier_tracking_code' => $order->courier_tracking_code,
            'courier_status' => $order->courier_status,
            'masked_address' => $order->masked_address,
            'customer_phone_masked' => PhoneNormalizer::mask($order->customer_phone),
            'subtotal' => (float) $order->subtotal,
            'discount_amount' => (float) $order->discount_amount,
            'delivery_charge' => (float) $order->delivery_charge,
            'total_amount' => (float) $order->total_amount,
            'paid_amount' => (float) $order->paid_amount,
            'due_amount' => (float) $order->due_amount,
            'created_at' => $order->created_at->toIso8601String(),
            'items' => $order->items->map(fn ($item) => [
                'product_name' => $item->product_name,
                'product_slug' => $item->product_slug,
                'variant_title' => $item->variant_title,
                'thumbnail' => $item->thumbnail,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
            ]),
        ]);

        return response()->json(['orders' => $orders]);
    }
}
