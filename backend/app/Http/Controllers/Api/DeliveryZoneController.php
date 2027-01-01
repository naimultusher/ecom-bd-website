<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryZoneController extends Controller
{
    public function districts(): JsonResponse
    {
        $districts = District::where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'bn_name', 'division', 'zone', 'delivery_charge']);

        return response()->json(['districts' => $districts]);
    }

    public function thanas(int $districtId): JsonResponse
    {
        $district = District::with(['thanas' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->findOrFail($districtId);

        return response()->json([
            'district' => [
                'id' => $district->id,
                'name' => $district->name,
                'zone' => $district->zone,
                'delivery_charge' => (float) $district->delivery_charge,
            ],
            'thanas' => $district->thanas->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'bn_name' => $t->bn_name,
                'effective_zone' => $t->effective_zone,
                'effective_delivery_charge' => $t->effective_delivery_charge,
            ]),
        ]);
    }

    public function calculate(Request $request, PricingService $pricingService): JsonResponse
    {
        $data = $request->validate([
            'district_id' => 'nullable|integer|exists:districts,id',
            'thana_id' => 'nullable|integer|exists:thanas,id',
        ]);

        return response()->json($pricingService->resolveDelivery($data['district_id'] ?? null, $data['thana_id'] ?? null));
    }
}
