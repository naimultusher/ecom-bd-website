<?php

namespace Database\Seeders;

use App\Models\IntegrationSetting;
use Illuminate\Database\Seeder;

class IntegrationSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // Store Info (public)
            [
                'key' => 'store_info',
                'group' => 'store',
                'label' => 'Store General Information',
                'is_enabled' => true,
                'is_default' => true,
                'mode' => 'live',
                'public_config' => [
                    'store_name' => 'TechHaat BD',
                    'tagline' => 'Authentic Tech & Gadgets in Bangladesh',
                    'currency' => 'BDT',
                    'currency_symbol' => '৳',
                    'helpline' => '09678-001122',
                    'whatsapp_number' => '8801700000100',
                    'messenger_url' => 'https://m.me/techhaatbd',
                    'email' => 'support@techhaatbd.com',
                    'address' => 'House 12, Road 8, Dhanmondi, Dhaka-1209, Bangladesh',
                    'facebook_url' => 'https://facebook.com/techhaatbd',
                    'youtube_url' => 'https://youtube.com/@techhaatbd',
                    'instagram_url' => 'https://instagram.com/techhaatbd',
                    'tiktok_url' => 'https://tiktok.com/@techhaatbd',
                ],
                'settings' => [
                    'default_inside_dhaka_charge' => 70,
                    'default_sub_dhaka_charge' => 100,
                    'default_outside_dhaka_charge' => 130,
                ],
                'sort_order' => 1,
            ],

            // Payment Gateways
            [
                'key' => 'cod',
                'group' => 'payment',
                'label' => 'Cash on Delivery (COD)',
                'is_enabled' => true,
                'is_default' => true,
                'mode' => 'live',
                'public_config' => [
                    'title' => 'Cash on Delivery (COD)',
                    'description' => 'Pay cash to the delivery hero when you receive your parcel.',
                ],
                'sort_order' => 10,
            ],
            [
                'key' => 'partial_cod',
                'group' => 'payment',
                'label' => 'Partial COD (Delivery Advance)',
                'is_enabled' => true,
                'is_default' => false,
                'mode' => 'live',
                'public_config' => [
                    'title' => 'Partial COD',
                    'description' => 'Pay delivery charge advance online and remaining balance in cash on delivery.',
                    'advance_rule' => 'delivery_charge', // delivery_charge | fixed | percentage
                    'advance_amount' => 130,
                ],
                'settings' => [
                    'advance_gateway' => 'sslcommerz',
                ],
                'sort_order' => 11,
            ],
            [
                'key' => 'sslcommerz',
                'group' => 'payment',
                'label' => 'SSLCommerz Payment Gateway',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'sandbox',
                'credentials' => [
                    'store_id' => '',
                    'store_password' => '',
                ],
                'public_config' => [
                    'title' => 'SSLCommerz (Card / bKash / Nagad / Bank)',
                    'description' => 'Pay securely online via debit/credit card, MFS, or internet banking.',
                    'currency' => 'BDT',
                ],
                'settings' => [
                    'success_url' => '/api/payments/sslcommerz/success',
                    'fail_url' => '/api/payments/sslcommerz/fail',
                    'cancel_url' => '/api/payments/sslcommerz/cancel',
                    'ipn_url' => '/api/payments/sslcommerz/ipn',
                ],
                'sort_order' => 12,
            ],
            [
                'key' => 'bkash',
                'group' => 'payment',
                'label' => 'bKash Payment Gateway',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'sandbox',
                'credentials' => [
                    'app_key' => '',
                    'app_secret' => '',
                    'username' => '',
                    'password' => '',
                ],
                'public_config' => [
                    'title' => 'bKash',
                    'description' => 'Pay instantly with your bKash account.',
                ],
                'sort_order' => 13,
            ],
            [
                'key' => 'nagad',
                'group' => 'payment',
                'label' => 'Nagad Payment Gateway',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'sandbox',
                'credentials' => [
                    'merchant_id' => '',
                    'public_key' => '',
                    'private_key' => '',
                ],
                'public_config' => [
                    'title' => 'Nagad',
                    'description' => 'Pay quickly using your Nagad mobile wallet.',
                ],
                'sort_order' => 14,
            ],

            // Multi-Courier Hub (All 6 BD Couriers)
            [
                'key' => 'steadfast',
                'group' => 'courier',
                'label' => 'Steadfast Courier',
                'is_enabled' => true,
                'is_default' => true,
                'mode' => 'sandbox',
                'credentials' => ['api_key' => '', 'secret_key' => ''],
                'settings' => ['base_url' => 'https://portal.packzy.com/api/v1'],
                'sort_order' => 20,
            ],
            [
                'key' => 'pathao',
                'group' => 'courier',
                'label' => 'Pathao Courier',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'sandbox',
                'credentials' => ['client_id' => '', 'client_secret' => '', 'username' => '', 'password' => '', 'store_id' => ''],
                'settings' => ['sandbox_url' => 'https://courier-api-sandbox.pathao.com', 'live_url' => 'https://api-hermes.pathao.com'],
                'sort_order' => 21,
            ],
            [
                'key' => 'redx',
                'group' => 'courier',
                'label' => 'RedX',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'sandbox',
                'credentials' => ['api_token' => ''],
                'settings' => ['sandbox_url' => 'https://sandbox.redx.com.bd/v1.0.0-beta', 'live_url' => 'https://openapi.redx.com.bd/v1.0.0-beta'],
                'sort_order' => 22,
            ],
            [
                'key' => 'paperfly',
                'group' => 'courier',
                'label' => 'Paperfly',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'sandbox',
                'credentials' => ['username' => '', 'password' => '', 'api_key' => ''],
                'settings' => ['base_url' => 'https://api.paperfly.com.bd'],
                'sort_order' => 23,
            ],
            [
                'key' => 'ecourier',
                'group' => 'courier',
                'label' => 'eCourier',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'sandbox',
                'credentials' => ['user_id' => '', 'api_key' => '', 'api_secret' => ''],
                'settings' => ['sandbox_url' => 'https://staging.ecourier.com.bd/api', 'live_url' => 'https://backoffice.ecourier.com.bd/api'],
                'sort_order' => 24,
            ],
            [
                'key' => 'carrybee',
                'group' => 'courier',
                'label' => 'Carrybee',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'sandbox',
                'credentials' => ['client_id' => '', 'client_secret' => '', 'client_context' => '', 'store_id' => ''],
                'settings' => ['base_url' => 'https://developers.carrybee.com'],
                'sort_order' => 25,
            ],

            // AI Shopping Assistant Chatbot
            [
                'key' => 'ai_chatbot',
                'group' => 'ai',
                'label' => 'AI Shopping Assistant Chatbot',
                'is_enabled' => true,
                'is_default' => true,
                'mode' => 'live',
                'credentials' => ['api_key' => ''],
                'public_config' => [
                    'bot_name' => 'TechHaat AI',
                    'welcome_message' => 'Assalamu Alaikum! 👋 Ask me in Bangla, Banglish, or English to find the best in-stock gadget for your budget.',
                    'accent_color' => '#F97316',
                    'position' => 'bottom-right',
                ],
                'settings' => [
                    'provider' => 'gemini', // gemini | openai
                    'model' => 'gemini-2.0-flash',
                    'rate_limit_per_minute' => 15,
                    'system_prompt' => 'You are TechHaat AI, a friendly Bangladeshi e-commerce shopping assistant. Reply concisely in the customer\'s language (Bangla, Banglish, or English). Recommend only verified in-stock products provided in the catalog context with exact BDT (৳) prices and links.',
                ],
                'sort_order' => 30,
            ],

            // Automated AI Voice Call Confirmation
            [
                'key' => 'ai_voice_call',
                'group' => 'voice',
                'label' => 'Automated Bangla AI Voice Call',
                'is_enabled' => false,
                'is_default' => true,
                'mode' => 'sandbox',
                'credentials' => ['api_key' => '', 'api_secret' => ''],
                'settings' => [
                    'provider' => 'custom_webhook',
                    'endpoint_url' => '',
                    'caller_id' => '',
                    'language' => 'bn-BD',
                    'prompt_template' => 'আসসালামু আলাইকুম {customer_name}, টেকহাট বিডি থেকে বলছি। আপনার অর্ডার নম্বর {order_number}, মোট বিল {total_amount} টাকা। অর্ডারটি কনফার্ম করতে ১ চাপুন, বাতিল করতে ২ চাপুন।',
                ],
                'sort_order' => 31,
            ],

            // Admin WhatsApp Cloud API Alert
            [
                'key' => 'whatsapp_cloud',
                'group' => 'whatsapp',
                'label' => 'Meta WhatsApp Cloud API (Admin Order Alert)',
                'is_enabled' => false,
                'is_default' => true,
                'mode' => 'live',
                'credentials' => ['access_token' => '', 'phone_number_id' => ''],
                'settings' => [
                    'admin_recipient_phone' => '8801700000100',
                    'graph_version' => 'v21.0',
                    'notify_on_new_order' => true,
                ],
                'sort_order' => 32,
            ],

            // Bangladeshi SMS Gateway Hub (5 providers)
            [
                'key' => 'ssl_wireless',
                'group' => 'sms',
                'label' => 'SSL Wireless SMS',
                'is_enabled' => false,
                'is_default' => true,
                'mode' => 'live',
                'credentials' => ['api_token' => '', 'sid' => ''],
                'settings' => ['base_url' => 'https://smsplus.sslwireless.com/api/v3/send-sms'],
                'sort_order' => 40,
            ],
            [
                'key' => 'bulksmsbd',
                'group' => 'sms',
                'label' => 'BulkSMSBD',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'live',
                'credentials' => ['api_key' => '', 'sender_id' => ''],
                'settings' => ['base_url' => 'http://bulksmsbd.net/api/smsapi'],
                'sort_order' => 41,
            ],
            [
                'key' => 'mimsms',
                'group' => 'sms',
                'label' => 'MimSMS',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'live',
                'credentials' => ['username' => '', 'api_key' => '', 'sender_name' => ''],
                'settings' => ['base_url' => 'https://api.mimsms.com/api/SmsSending/SMS'],
                'sort_order' => 42,
            ],
            [
                'key' => 'alpha_sms',
                'group' => 'sms',
                'label' => 'Alpha SMS',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'live',
                'credentials' => ['api_key' => '', 'sender_id' => ''],
                'settings' => ['base_url' => 'https://api.sms.net.bd/sendsms'],
                'sort_order' => 43,
            ],
            [
                'key' => 'greenweb',
                'group' => 'sms',
                'label' => 'GreenWeb SMS',
                'is_enabled' => false,
                'is_default' => false,
                'mode' => 'live',
                'credentials' => ['token' => ''],
                'settings' => ['base_url' => 'http://api.greenweb.com.bd/api.php'],
                'sort_order' => 44,
            ],

            // Phone OTP Verification (via active BD SMS gateway)
            [
                'key' => 'phone_otp',
                'group' => 'sms',
                'label' => '4-Digit Phone OTP Verification (Checkout & Sign-Up)',
                'is_enabled' => true,
                'is_default' => false,
                'mode' => 'live',
                'public_config' => [
                    'require_on_checkout' => true,
                    'require_on_signup' => true,
                    'otp_length' => 4,
                    'resend_seconds' => 60,
                    'expiry_minutes' => 5,
                ],
                'settings' => [
                    'max_attempts' => 5,
                    'message_template' => 'Your TechHaat BD verification code is {otp}. Valid for {minutes} minutes. Do not share this code.',
                ],
                'sort_order' => 45,
            ],

            // Marketing: Meta Pixel & Conversion API
            [
                'key' => 'meta_pixel',
                'group' => 'marketing',
                'label' => 'Meta Pixel & Conversion API (CAPI)',
                'is_enabled' => false,
                'is_default' => true,
                'mode' => 'live',
                'credentials' => ['capi_access_token' => ''],
                'public_config' => ['pixel_id' => ''],
                'settings' => ['test_event_code' => ''],
                'sort_order' => 50,
            ],
        ];

        foreach ($items as $item) {
            IntegrationSetting::updateOrCreate(
                ['key' => $item['key']],
                $item
            );
        }
    }
}
