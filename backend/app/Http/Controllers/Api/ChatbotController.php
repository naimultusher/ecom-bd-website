<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AI\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function message(Request $request, ChatbotService $service): JsonResponse
    {
        $data = $request->validate([
            'message' => 'required|string|min:1|max:600',
            'history' => 'nullable|array|max:10',
        ]);

        return response()->json($service->reply($data['message'], $data['history'] ?? []));
    }
}
