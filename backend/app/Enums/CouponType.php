<?php

namespace App\Enums;

enum CouponType: string
{
    case Fixed = 'fixed';
    case Percentage = 'percentage';
    case FreeDelivery = 'free_delivery';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Fixed Amount (৳)',
            self::Percentage => 'Percentage (%)',
            self::FreeDelivery => 'Free Delivery',
        };
    }
}
