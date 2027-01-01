<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OtpService;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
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

        return response()->json(['user' => $user, 'token' => $token], 201);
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

        return response()->json(['user' => $user, 'token' => $token]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $orders = Order::with('items')
            ->where(fn ($q) => $q->where('user_id', $user->id)->when($user->phone, fn ($sub) => $sub->orWhere('customer_phone', $user->phone)))
            ->latest()
            ->limit(20)
            ->get();

        return response()->json(['user' => $user, 'orders' => $orders]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
