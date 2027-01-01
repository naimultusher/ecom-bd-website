<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OtpService;
use App\Support\MediaUrl;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    protected function formatUser(User $user): array
    {
        $user->loadMissing(['district:id,name', 'thana:id,name']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => MediaUrl::resolve($user->avatar),
            'district_id' => $user->district_id,
            'district_name' => $user->district?->name,
            'thana_id' => $user->thana_id,
            'thana_name' => $user->thana?->name,
            'address' => $user->address,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    public function register(Request $request, OtpService $otpService): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:24',
            'otp_token' => 'nullable|string|max:100',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $phone = PhoneNormalizer::normalize($data['phone']);
        if (! PhoneNormalizer::isValidBdMobile($phone)) {
            throw ValidationException::withMessages(['phone' => ['Please enter a valid Bangladeshi mobile number.']]);
        }

        if ($otpService->isRequiredFor('register') && ! $otpService->consumeToken($data['otp_token'] ?? null, $phone, 'register')) {
            throw ValidationException::withMessages([
                'otp_token' => ['Please verify your phone number with the 4-digit OTP before signing up.'],
            ]);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $phone,
            'password' => Hash::make($data['password']),
            'last_ip' => $request->ip(),
        ]);

        $token = $user->createToken('storefront')->plainTextToken;

        return response()->json(['user' => $this->formatUser($user), 'token' => $token], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        $login = trim($data['email']);
        $phone = PhoneNormalizer::normalize($login);

        $user = User::where('email', $login)
            ->when(PhoneNormalizer::isValidBdMobile($phone), fn ($q) => $q->orWhere('phone', $phone))
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['Invalid credentials.']]);
        }

        if ($user->is_blocked) {
            return response()->json(['message' => 'Account suspended. Please contact support.'], 403);
        }

        $token = $user->createToken('storefront')->plainTextToken;

        return response()->json(['user' => $this->formatUser($user), 'token' => $token]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $orders = Order::with('items')
            ->where(fn ($q) => $q->where('user_id', $user->id)->when($user->phone, fn ($sub) => $sub->orWhere('customer_phone', $user->phone)))
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'timeline_step' => $order->status->timelineStep(),
                'payment_method' => $order->payment_method->value,
                'payment_status' => $order->payment_status->value,
                'courier_provider' => $order->courier_provider,
                'courier_tracking_code' => $order->courier_tracking_code,
                'courier_status' => $order->courier_status,
                'shipping_address' => $order->shipping_address,
                'district_name' => $order->district_name,
                'thana_name' => $order->thana_name,
                'total_amount' => (float) $order->total_amount,
                'paid_amount' => (float) $order->paid_amount,
                'due_amount' => (float) $order->due_amount,
                'created_at' => $order->created_at->toIso8601String(),
                'items' => $order->items->map(fn ($item) => [
                    'product_name' => $item->product_name,
                    'product_slug' => $item->product_slug,
                    'variant_title' => $item->variant_title,
                    'thumbnail' => MediaUrl::resolve($item->thumbnail),
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'line_total' => (float) $item->line_total,
                ]),
            ]);

        return response()->json([
            'user' => $this->formatUser($user),
            'orders' => $orders,
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => 'required|string|max:24',
            'district_id' => 'nullable|integer|exists:districts,id',
            'thana_id' => 'nullable|integer|exists:thanas,id',
            'address' => 'nullable|string|max:500',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $phone = PhoneNormalizer::normalize($data['phone']);
        if (! PhoneNormalizer::isValidBdMobile($phone)) {
            throw ValidationException::withMessages(['phone' => ['Please enter a valid 11-digit Bangladeshi mobile number (01XXXXXXXXX).']]);
        }

        $phoneTaken = User::where('phone', $phone)->where('id', '!=', $user->id)->exists();
        if ($phoneTaken) {
            throw ValidationException::withMessages(['phone' => ['This phone number is already used by another account.']]);
        }

        $updates = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $phone,
            'district_id' => $data['district_id'] ?? null,
            'thana_id' => $data['thana_id'] ?? null,
            'address' => $data['address'] ?? null,
        ];

        if ($request->hasFile('avatar')) {
            if ($user->avatar && ! str_starts_with($user->avatar, 'http')) {
                Storage::disk('public')->delete($user->avatar);
            }
            $updates['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($updates);

        return response()->json([
            'message' => 'Profile updated successfully!',
            'user' => $this->formatUser($user->fresh()),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['Current password is incorrect.']]);
        }

        $user->update(['password' => Hash::make($data['password'])]);

        return response()->json(['message' => 'Password changed successfully!']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
