<?php

namespace App\Services;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\District;
use App\Models\IntegrationSetting;
use App\Models\Thana;
use App\Support\PhoneNormalizer;
use Illuminate\Validation\ValidationException;

class PricingService
{
    public function resolveDelivery(?int $districtId, ?int $thanaId): array
    {
        $district = $districtId ? District::find($districtId) : null;
        $thana = $thanaId ? Thana::with('district')->find($thanaId) : null;

        if ($thana && ! $district) {
            $district = $thana->district;
        }

        if ($thana) {
            return [
                'zone' => $thana->effective_zone,
                'charge' => $thana->effective_delivery_charge,
                'district_name' => $district?->name,
                'thana_name' => $thana->name,
            ];
        }

        if ($district) {
            return [
                'zone' => $district->zone,
                'charge' => (float) $district->delivery_charge,
                'district_name' => $district->name,
                'thana_name' => null,
            ];
        }

        return [
            'zone' => 'outside_dhaka',
            'charge' => 130.00,
            'district_name' => null,
            'thana_name' => null,
        ];
    }

    public function evaluateCoupon(?string $code, float $subtotal, float $deliveryCharge, ?string $phone = null): array
    {
        if (! $code) {
            return ['coupon' => null, 'discount' => 0.00, 'free_delivery' => false, 'message' => null];
        }

        $coupon = Coupon::whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])
            ->where('is_active', true)
            ->first();

        if (! $coupon) {
            throw ValidationException::withMessages(['coupon_code' => ['Invalid coupon code.']]);
        }

        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            throw ValidationException::withMessages(['coupon_code' => ['This coupon is not active yet.']]);
        }

        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            throw ValidationException::withMessages(['coupon_code' => ['This coupon has expired.']]);
        }

        if ($coupon->usage_limit !== null && $coupon->usage_count >= $coupon->usage_limit) {
            throw ValidationException::withMessages(['coupon_code' => ['This coupon has reached its usage limit.']]);
        }

        if ($subtotal < (float) $coupon->min_order_amount) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Minimum order amount is ৳' . number_format((float) $coupon->min_order_amount) . '.'],
            ]);
        }

        if ($phone) {
            $normalized = PhoneNormalizer::normalize($phone);
            if ($normalized) {
                $usedByPhone = CouponUsage::where('coupon_id', $coupon->id)
                    ->where('customer_phone', $normalized)
                    ->count();

                if ($usedByPhone >= $coupon->per_phone_limit) {
                    throw ValidationException::withMessages(['coupon_code' => ['You have already used this coupon the maximum number of times.']]);
                }
            }
        }

        $discount = 0.00;
        $freeDelivery = false;

        if ($coupon->type === CouponType::Fixed) {
            $discount = min((float) $coupon->value, $subtotal);
        } elseif ($coupon->type === CouponType::Percentage) {
            $discount = round($subtotal * ((float) $coupon->value / 100), 2);
            if ($coupon->max_discount !== null) {
                $discount = min($discount, (float) $coupon->max_discount);
            }
            $discount = min($discount, $subtotal);
        } elseif ($coupon->type === CouponType::FreeDelivery) {
            $freeDelivery = true;
            $discount = $deliveryCharge;
        }

        return [
            'coupon' => $coupon,
            'discount' => round($discount, 2),
            'free_delivery' => $freeDelivery,
            'message' => 'Coupon applied successfully!',
        ];
    }

    public function calculatePartialCodAdvance(float $totalAmount, float $deliveryCharge): float
    {
        $config = IntegrationSetting::where('key', 'partial_cod')->first();
        $rule = $config?->public_config['advance_rule'] ?? 'delivery_charge';
        $amount = (float) ($config?->public_config['advance_amount'] ?? $deliveryCharge);

        return match ($rule) {
            'fixed' => min($totalAmount, max(0.0, $amount)),
            'percentage' => min($totalAmount, round($totalAmount * ($amount / 100), 2)),
            default => min($totalAmount, max(0.0, $deliveryCharge)),
        };
    }
}
