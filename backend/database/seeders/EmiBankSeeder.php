<?php

namespace Database\Seeders;

use App\Models\EmiBank;
use App\Models\EmiPlan;
use App\Models\IntegrationSetting;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class EmiBankSeeder extends Seeder
{
    public function run(): void
    {
        $banks = [
            [
                'name' => 'City Bank',
                'min_amount' => 5000,
                'plans' => [
                    ['months' => 3, 'interest_rate' => 0.00],
                    ['months' => 6, 'interest_rate' => 0.00],
                    ['months' => 9, 'interest_rate' => 4.50],
                    ['months' => 12, 'interest_rate' => 6.00],
                    ['months' => 18, 'interest_rate' => 9.00],
                    ['months' => 24, 'interest_rate' => 12.00],
                    ['months' => 36, 'interest_rate' => 17.50],
                ],
            ],
            [
                'name' => 'BRAC Bank',
                'min_amount' => 5000,
                'plans' => [
                    ['months' => 3, 'interest_rate' => 0.00],
                    ['months' => 6, 'interest_rate' => 0.00],
                    ['months' => 9, 'interest_rate' => 4.00],
                    ['months' => 12, 'interest_rate' => 5.50],
                    ['months' => 18, 'interest_rate' => 8.50],
                    ['months' => 24, 'interest_rate' => 11.50],
                    ['months' => 36, 'interest_rate' => 16.50],
                ],
            ],
            [
                'name' => 'Eastern Bank (EBL)',
                'min_amount' => 5000,
                'plans' => [
                    ['months' => 3, 'interest_rate' => 0.00],
                    ['months' => 6, 'interest_rate' => 0.00],
                    ['months' => 9, 'interest_rate' => 4.25],
                    ['months' => 12, 'interest_rate' => 5.75],
                    ['months' => 18, 'interest_rate' => 8.75],
                    ['months' => 24, 'interest_rate' => 11.75],
                    ['months' => 36, 'interest_rate' => 17.00],
                ],
            ],
            [
                'name' => 'Standard Chartered',
                'min_amount' => 10000,
                'plans' => [
                    ['months' => 3, 'interest_rate' => 0.00],
                    ['months' => 6, 'interest_rate' => 3.00],
                    ['months' => 9, 'interest_rate' => 4.50],
                    ['months' => 12, 'interest_rate' => 6.00],
                    ['months' => 18, 'interest_rate' => 9.50],
                    ['months' => 24, 'interest_rate' => 12.50],
                ],
            ],
            [
                'name' => 'Dutch-Bangla Bank',
                'min_amount' => 5000,
                'plans' => [
                    ['months' => 3, 'interest_rate' => 0.00],
                    ['months' => 6, 'interest_rate' => 0.00],
                    ['months' => 9, 'interest_rate' => 4.50],
                    ['months' => 12, 'interest_rate' => 6.00],
                    ['months' => 18, 'interest_rate' => 9.00],
                    ['months' => 24, 'interest_rate' => 12.00],
                ],
            ],
            [
                'name' => 'LankaBangla Finance',
                'min_amount' => 5000,
                'plans' => [
                    ['months' => 3, 'interest_rate' => 0.00],
                    ['months' => 6, 'interest_rate' => 3.50],
                    ['months' => 9, 'interest_rate' => 5.00],
                    ['months' => 12, 'interest_rate' => 6.50],
                    ['months' => 18, 'interest_rate' => 9.50],
                    ['months' => 24, 'interest_rate' => 13.00],
                    ['months' => 36, 'interest_rate' => 18.00],
                ],
            ],
            [
                'name' => 'Prime Bank',
                'min_amount' => 5000,
                'plans' => [
                    ['months' => 3, 'interest_rate' => 0.00],
                    ['months' => 6, 'interest_rate' => 0.00],
                    ['months' => 9, 'interest_rate' => 4.50],
                    ['months' => 12, 'interest_rate' => 6.25],
                    ['months' => 18, 'interest_rate' => 9.25],
                    ['months' => 24, 'interest_rate' => 12.25],
                ],
            ],
            [
                'name' => 'Mutual Trust Bank',
                'min_amount' => 5000,
                'plans' => [
                    ['months' => 3, 'interest_rate' => 0.00],
                    ['months' => 6, 'interest_rate' => 3.00],
                    ['months' => 9, 'interest_rate' => 4.50],
                    ['months' => 12, 'interest_rate' => 6.00],
                    ['months' => 18, 'interest_rate' => 9.00],
                    ['months' => 24, 'interest_rate' => 12.00],
                ],
            ],
        ];

        foreach ($banks as $idx => $b) {
            $bank = EmiBank::updateOrCreate(
                ['name' => $b['name']],
                [
                    'min_amount' => $b['min_amount'],
                    'is_active' => true,
                    'sort_order' => $idx + 1,
                ]
            );

            foreach ($b['plans'] as $plan) {
                EmiPlan::updateOrCreate(
                    ['emi_bank_id' => $bank->id, 'months' => $plan['months']],
                    ['interest_rate' => $plan['interest_rate'], 'is_active' => true]
                );
            }
        }

        // Configurable Bangla Shop Visit Notice stored cleanly in integration_settings
        IntegrationSetting::updateOrCreate(
            ['key' => 'emi_settings'],
            [
                'group' => 'store',
                'label' => 'EMI Shop Visit Notice',
                'is_enabled' => true,
                'is_default' => true,
                'mode' => 'live',
                'public_config' => [
                    'notice_bn' => 'EMI-তে পণ্য নিতে সরাসরি আমাদের শপে এসে যোগাযোগ করুন।',
                ],
                'sort_order' => 4,
            ]
        );

        // Enable EMI on demo flagship products (price >= 30,000 BDT) so feature is immediately testable
        Product::whereRaw('COALESCE(NULLIF(sale_price, 0), regular_price) >= 30000')
            ->update(['is_emi_available' => true]);

        Cache::forget('emi_banks_public');
    }
}
