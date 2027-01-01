<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // e.g., ai_chatbot, sslcommerz, cod, partial_cod, steadfast, pathao...
            $table->string('group')->index(); // store, payment, courier, ai, whatsapp, sms, voice, marketing
            $table->string('label');
            $table->boolean('is_enabled')->default(false)->index();
            $table->boolean('is_default')->default(false);
            $table->enum('mode', ['sandbox', 'live'])->default('sandbox');
            $table->longText('credentials')->nullable(); // Laravel encrypted:array cast (API keys, secrets, passwords)
            $table->json('public_config')->nullable(); // Safe frontend config (never secrets!)
            $table->json('settings')->nullable(); // Internal non-secret options (templates, rules, rate limits)
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('sms_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // order_placed, order_confirmed, order_shipped, order_delivered, promo_*
            $table->string('name');
            $table->enum('category', ['transactional', 'marketing'])->default('transactional')->index();
            $table->text('body'); // Supports {customer_name}, {order_number}, {tracking_code}, {due_amount}
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sms_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('provider')->nullable();
            $table->enum('audience', ['all', 'district', 'repeat_buyers'])->default('all');
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->text('message');
            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->enum('status', ['draft', 'queued', 'sending', 'completed', 'failed'])->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('sms_campaign_id')->nullable()->constrained('sms_campaigns')->nullOnDelete();
            $table->string('provider')->index();
            $table->string('phone', 20)->index();
            $table->text('message');
            $table->enum('status', ['pending', 'sent', 'failed'])->default('pending')->index();
            $table->text('provider_response')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('recipient_phone', 20)->index();
            $table->text('message_body');
            $table->string('provider_message_id')->nullable();
            $table->enum('status', ['pending', 'sent', 'failed'])->default('pending')->index();
            $table->text('provider_response')->nullable();
            $table->timestamps();
        });

        Schema::create('voice_call_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('phone', 20)->index();
            $table->string('provider')->nullable();
            $table->string('call_sid')->nullable()->index();
            $table->string('dtmf_digit', 10)->nullable();
            $table->enum('status', ['queued', 'initiated', 'answered', 'confirmed', 'cancelled', 'no_answer', 'failed'])->default('queued')->index();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('recording_url')->nullable();
            $table->json('webhook_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_call_logs');
        Schema::dropIfExists('whatsapp_logs');
        Schema::dropIfExists('sms_logs');
        Schema::dropIfExists('sms_campaigns');
        Schema::dropIfExists('sms_templates');
        Schema::dropIfExists('integration_settings');
    }
};
