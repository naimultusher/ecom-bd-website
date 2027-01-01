<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function toggle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => 'required|string|max:120',
            'product_id' => 'required|integer|exists:products,id',
            'action' => 'nullable|in:add,remove,toggle',
            'customer_name' => 'nullable|string|max:120',
            'customer_phone' => 'nullable|string|max:24',
        ]);

        $user = $request->user('sanctum');
        $phone = PhoneNormalizer::normalize($data['customer_phone'] ?? $user?->phone);
        $name = $data['customer_name'] ?? $user?->name;

        $existing = Wishlist::where('session_id', $data['session_id'])
            ->where('product_id', $data['product_id'])
            ->first();

        $action = $data['action'] ?? 'toggle';

        if ($action === 'remove' || ($action === 'toggle' && $existing)) {
            $existing?->delete();

            return response()->json(['saved' => false]);
        }

        $record = Wishlist::updateOrCreate(
            ['session_id' => $data['session_id'], 'product_id' => $data['product_id']],
            [
                'user_id' => $user?->id ?? $existing?->user_id,
                'customer_name' => $name ?: $existing?->customer_name,
                'customer_phone' => PhoneNormalizer::isValidBdMobile($phone) ? $phone : $existing?->customer_phone,
            ]
        );

        return response()->json(['saved' => true, 'id' => $record->id]);
    }

    public function updateContact(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => 'required|string|max:120',
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'required|string|max:24',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'integer|exists:products,id',
        ]);

        $phone = PhoneNormalizer::normalize($data['customer_phone']);
        if (! PhoneNormalizer::isValidBdMobile($phone)) {
            return response()->json(['message' => 'Please enter a valid 11-digit Bangladeshi mobile number (01XXXXXXXXX).'], 422);
        }

        $user = $request->user('sanctum');

        // Ensure current wishlist products exist for this session
        foreach ($data['product_ids'] ?? [] as $pid) {
            Wishlist::updateOrCreate(
                ['session_id' => $data['session_id'], 'product_id' => $pid],
                [
                    'user_id' => $user?->id,
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $phone,
                ]
            );
        }

        $updated = Wishlist::where('session_id', $data['session_id'])->update([
            'customer_name' => $data['customer_name'],
            'customer_phone' => $phone,
            'user_id' => $user?->id,
        ]);

        return response()->json([
            'saved' => true,
            'updated' => $updated,
            'message' => 'Saved! Our team will contact you about discounts & stock updates for your wishlist items.',
        ]);
    }
}
