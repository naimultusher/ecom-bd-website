<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fraud_checks', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->unique();
            $table->string('provider', 50)->default('local');
            $table->unsignedInteger('total_parcels')->default(0);
            $table->unsignedInteger('success_parcels')->default(0);
            $table->unsignedInteger('cancel_parcels')->default(0);
            $table->decimal('success_rate', 5, 2)->default(100.00);
            $table->enum('risk_level', ['low', 'medium', 'high', 'unknown'])->default('unknown')->index();
            $table->boolean('is_fake')->default(false)->index();
            $table->json('courier_breakdown')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fraud_checks');
    }
};
