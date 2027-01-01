<?php

namespace Database\Seeders;

use App\Models\SmsTemplate;
use Illuminate\Database\Seeder;

class SmsTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'key' => 'order_placed',
                'name' => 'Order Placed Confirmation',
                'category' => 'transactional',
                'body' => 'Dear {customer_name}, thank you for shopping at TechHaat BD! Your order #{order_number} is received. Total due: Tk {due_amount}. Track: techhaatbd.com/order-tracking',
                'is_active' => true,
            ],
            [
                'key' => 'order_confirmed',
                'name' => 'Order Confirmed',
                'category' => 'transactional',
                'body' => 'Dear {customer_name}, your TechHaat BD order #{order_number} has been CONFIRMED and is being prepared for dispatch. Thank you!',
                'is_active' => true,
            ],
            [
                'key' => 'order_shipped',
                'name' => 'Order Shipped with Tracking Code',
                'category' => 'transactional',
                'body' => 'Great news {customer_name}! Order #{order_number} is shipped via {courier_name}. Tracking code: {tracking_code}. Payable on delivery: Tk {due_amount}.',
                'is_active' => true,
            ],
            [
                'key' => 'order_delivered',
                'name' => 'Order Delivered',
                'category' => 'transactional',
                'body' => 'Dear {customer_name}, your order #{order_number} has been delivered. Enjoy your purchase! For support call 09678-001122.',
                'is_active' => true,
            ],
            [
                'key' => 'flash_sale_promo',
                'name' => 'Happy Hour Flash Sale Promo',
                'category' => 'marketing',
                'body' => 'TechHaat BD Happy Hour! Up to 35% OFF on smartphones, earbuds & accessories for the next 6 hours. Shop now: techhaatbd.com',
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            SmsTemplate::updateOrCreate(['key' => $template['key']], $template);
        }
    }
}
