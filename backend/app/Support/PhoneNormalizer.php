<?php

namespace App\Support;

class PhoneNormalizer
{
    /**
     * Normalize any Bangladeshi phone number format into 11-digit 01XXXXXXXXX.
     * Supports: +88017..., 88017..., 017..., 17..., Bengali digits (০১৭...), spaces/dashes.
     */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        // Convert Bangla numerals to English numerals
        $bangla = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $cleaned = str_replace($bangla, $english, trim($phone));

        // Strip everything except digits
        $digits = preg_replace('/\D+/', '', $cleaned) ?? '';

        if ($digits === '') {
            return null;
        }

        // Remove country code prefix
        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '008801') && strlen($digits) === 15) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '1') && strlen($digits) === 10) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    /**
     * Validate normalized Bangladeshi mobile number (013–019 + 8 digits).
     */
    public static function isValidBdMobile(?string $phone): bool
    {
        $normalized = self::normalize($phone);

        if ($normalized === null) {
            return false;
        }

        return (bool) preg_match('/^01[3-9]\d{8}$/', $normalized);
    }

    /**
     * Mask a phone number for public privacy display (e.g., 017****5678).
     */
    public static function mask(?string $phone): string
    {
        $normalized = self::normalize($phone) ?? '';

        if (strlen($normalized) < 7) {
            return str_repeat('*', strlen($normalized));
        }

        return substr($normalized, 0, 3) . '****' . substr($normalized, -4);
    }

    /**
     * Format phone for international API calls (8801XXXXXXXXX).
     */
    public static function toInternational(?string $phone): ?string
    {
        $normalized = self::normalize($phone);

        if (! self::isValidBdMobile($normalized)) {
            return null;
        }

        return '88' . $normalized;
    }
}
