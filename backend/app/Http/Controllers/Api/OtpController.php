<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OtpController extends Controller
{
    public function send(Request $request, OtpService $otpService): JsonResponse
    {
        $data = $request->validate([
            'phone' => 'required|string|max:24',
            'purpose' => 'required|in:checkout,register',
        ]);

        $result = $otpService->send($data['phone'], $data['purpose'], $request->ip());

        return response()->json($result);
    }

    public function verify(Request $request, OtpService $otpService): JsonResponse
    {
        $data = $request->validate([
            'phone' => 'required|string|max:24',
            'purpose' => 'required|in:checkout,register',
            'code' => 'required|digits:4',
        ]);

        $result = $otpService->verify($data['phone'], $data['purpose'], $data['code']);

        return response()->json($result);
    }
}
