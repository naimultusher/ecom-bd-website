<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function validateCoupon(Request $request, PricingService $pricingService): JsonResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:50',
            'subtotal' => 'required|numeric|min:0',
            'delivery_charge' => 'nullable|numeric|min:0',
            'phone' => 'nullable|string|max:20',
        ]);

        $result = $pricingService->evaluateCoupon(
            $data['code'],
            (float) $data['subtotal'],
            (float) ($data['delivery_charge'] ?? 0),
            $data['phone'] ?? null
        );

        return response()->json([
            'valid' => true,
            'code' => $result['coupon']?->code,
            'discount' => $result['discount'],
            'free_delivery' => $result['free_delivery'],
            'message' => $result['message'],
        ]);
    }
}
