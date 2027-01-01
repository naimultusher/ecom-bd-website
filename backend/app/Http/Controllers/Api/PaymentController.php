<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Payments\SslCommerzService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function sslSuccess(Request $request, SslCommerzService $service): RedirectResponse
    {
        $result = $service->verifyAndCapture($request->all());
        $frontend = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');
        $orderNumber = $result['order_number'] ?? $request->input('value_a', '');

        if ($result['success']) {
            return redirect()->away("{$frontend}/order-success/{$orderNumber}?payment=success");
        }

        return redirect()->away("{$frontend}/order-success/{$orderNumber}?payment=failed");
    }

    public function sslFail(Request $request): RedirectResponse
    {
        $frontend = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');
        $orderNumber = $request->input('value_a', '');

        return redirect()->away("{$frontend}/order-success/{$orderNumber}?payment=failed");
    }

    public function sslCancel(Request $request): RedirectResponse
    {
        $frontend = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');
        $orderNumber = $request->input('value_a', '');

        return redirect()->away("{$frontend}/order-success/{$orderNumber}?payment=cancelled");
    }

    public function sslIpn(Request $request, SslCommerzService $service): JsonResponse
    {
        $result = $service->verifyAndCapture($request->all());

        return response()->json($result, $result['success'] ? 200 : 400);
    }
}
