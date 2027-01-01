<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IncompleteOrder;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IncompleteOrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => 'required|string|max:120',
            'customer_name' => 'nullable|string|max:120',
            'customer_phone' => 'required|string|max:24',
            'district_id' => 'nullable|integer|exists:districts,id',
            'thana_id' => 'nullable|integer|exists:thanas,id',
            'shipping_address' => 'nullable|string|max:500',
            'cart_items' => 'required|array|min:1',
            'estimated_total' => 'nullable|numeric|min:0',
            'coupon_code' => 'nullable|string|max:50',
        ]);

        $phone = PhoneNormalizer::normalize($data['customer_phone']);
        if (! PhoneNormalizer::isValidBdMobile($phone)) {
            return response()->json(['saved' => false], 200);
        }

        $record = IncompleteOrder::updateOrCreate(
            ['session_id' => $data['session_id'], 'customer_phone' => $phone],
            [
                'customer_name' => $data['customer_name'] ?? null,
                'district_id' => $data['district_id'] ?? null,
                'thana_id' => $data['thana_id'] ?? null,
                'shipping_address' => $data['shipping_address'] ?? null,
                'cart_items' => $data['cart_items'],
                'estimated_total' => $data['estimated_total'] ?? 0,
                'coupon_code' => $data['coupon_code'] ?? null,
                'customer_ip' => $request->ip(),
                'status' => 'abandoned',
            ]
        );

        return response()->json(['saved' => true, 'id' => $record->id]);
    }
}
