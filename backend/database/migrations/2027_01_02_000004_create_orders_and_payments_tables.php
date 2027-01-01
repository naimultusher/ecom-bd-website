<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone', 20)->index();
            $table->string('customer_email')->nullable();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('thana_id')->nullable()->constrained('thanas')->nullOnDelete();
            $table->string('district_name')->nullable();
            $table->string('thana_name')->nullable();
            $table->string('delivery_zone')->default('outside_dhaka');
            $table->text('shipping_address');
            $table->text('order_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->enum('status', [
                'pending',
                'confirmed',
                'processing',
                'shipped',
                'delivered',
                'cancelled',
                'returned',
            ])->default('pending')->index();
            $table->enum('source', ['web', 'whatsapp', 'facebook', 'phone', 'manual'])->default('web');
            $table->enum('payment_method', ['cod', 'partial_cod', 'sslcommerz', 'bkash', 'nagad'])->default('cod');
            $table->enum('payment_status', ['unpaid', 'partial_paid', 'paid', 'failed', 'cancelled', 'refunded'])->default('unpaid')->index();
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->string('coupon_code')->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('delivery_charge', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0.00);
            $table->decimal('due_amount', 12, 2)->default(0.00);
            $table->decimal('total_weight_kg', 8, 3)->default(0.500);
            // Courier fields
            $table->string('courier_provider')->nullable()->index();
            $table->string('courier_consignment_id')->nullable()->index();
            $table->string('courier_tracking_code')->nullable()->index();
            $table->string('courier_status')->nullable();
            $table->timestamp('courier_sent_at')->nullable();
            // Fraud & metadata
            $table->string('customer_ip', 45)->nullable()->index();
            $table->text('user_agent')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name');
            $table->string('product_slug')->nullable();
            $table->string('variant_title')->nullable();
            $table->string('sku')->nullable();
            $table->string('thumbnail')->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });

        Schema::create('coupon_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained('coupons')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('customer_phone', 20)->index();
            $table->decimal('discount_amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('transaction_id')->unique();
            $table->enum('gateway', ['cod', 'partial_cod', 'sslcommerz', 'bkash', 'nagad', 'manual'])->index();
            $table->string('val_id')->nullable()->index();
            $table->string('bank_tran_id')->nullable();
            $table->string('currency', 10)->default('BDT');
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['pending', 'paid', 'failed', 'cancelled', 'refunded'])->default('pending')->index();
            $table->json('gateway_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('incomplete_orders', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->index();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 20)->index();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('thana_id')->nullable()->constrained('thanas')->nullOnDelete();
            $table->text('shipping_address')->nullable();
            $table->json('cart_items');
            $table->decimal('estimated_total', 12, 2)->default(0.00);
            $table->string('coupon_code')->nullable();
            $table->string('customer_ip', 45)->nullable();
            $table->enum('status', ['abandoned', 'contacted', 'converted', 'dismissed'])->default('abandoned')->index();
            $table->foreignId('converted_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->text('follow_up_note')->nullable();
            $table->timestamps();

            $table->unique(['session_id', 'customer_phone']);
        });

        Schema::create('blocked_contacts', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['phone', 'ip']);
            $table->string('value', 64);
            $table->string('reason')->nullable();
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['type', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_contacts');
        Schema::dropIfExists('incomplete_orders');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('coupon_usages');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
