<?php

namespace App\Http\Controllers\Api;

use App\Enums\InquiryStatus;
use App\Enums\InquiryType;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => 'required|in:contact,complaint,corporate',
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:24',
            'email' => 'nullable|email|max:150',
            'company_name' => 'nullable|string|max:150',
            'order_number' => 'nullable|string|max:50',
            'subject' => 'nullable|string|max:200',
            'message' => 'required|string|min:10|max:3000',
        ]);

        $phone = PhoneNormalizer::normalize($data['phone']);
        if (! PhoneNormalizer::isValidBdMobile($phone)) {
            return response()->json(['message' => 'Please enter a valid Bangladeshi mobile number (01XXXXXXXXX).'], 422);
        }

        $inquiry = Inquiry::create([
            'type' => InquiryType::from($data['type']),
            'name' => $data['name'],
            'phone' => $phone,
            'email' => $data['email'] ?? null,
            'company_name' => $data['company_name'] ?? null,
            'order_number' => $data['order_number'] ?? null,
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'],
            'status' => InquiryStatus::New,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => 'Thank you! Your submission has been received. Our team will contact you shortly.',
            'id' => $inquiry->id,
        ], 201);
    }
}
