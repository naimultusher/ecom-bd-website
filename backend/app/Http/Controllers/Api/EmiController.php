<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmiBank;
use App\Models\IntegrationSetting;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class EmiController extends Controller
{
    public function index(): JsonResponse
    {
        $payload = Cache::remember('emi_banks_public', now()->addHours(6), function () {
            $banks = EmiBank::where('is_active', true)
                ->with(['plans' => fn ($q) => $q->where('is_active', true)->orderBy('months')])
                ->orderBy('sort_order')
                ->get()
                ->filter(fn (EmiBank $bank) => $bank->plans->isNotEmpty())
                ->values()
                ->map(fn (EmiBank $bank) => [
                    'id' => $bank->id,
                    'name' => $bank->name,
                    'logo' => MediaUrl::resolve($bank->logo),
                    'min_amount' => (float) $bank->min_amount,
                    'plans' => $bank->plans->map(fn ($plan) => [
                        'id' => $plan->id,
                        'months' => (int) $plan->months,
                        'interest_rate' => (float) $plan->interest_rate,
                    ])->values(),
                ]);

            $notice = IntegrationSetting::where('key', 'emi_settings')->first()?->public_config['notice_bn']
                ?? 'EMI-তে পণ্য নিতে সরাসরি আমাদের শপে এসে যোগাযোগ করুন।';

            $helpline = IntegrationSetting::where('key', 'store_info')->first()?->public_config['helpline']
                ?? '09678-001122';

            return [
                'banks' => $banks,
                'notice_bn' => $notice,
                'helpline' => $helpline,
            ];
        });

        return response()->json($payload);
    }
}
