<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_emi_available')->default(false)->index()->after('is_pre_order');
        });

        Schema::create('emi_banks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->decimal('min_amount', 10, 2)->default(5000.00);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('emi_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emi_bank_id')->constrained('emi_banks')->cascadeOnDelete();
            $table->unsignedSmallInteger('months');
            $table->decimal('interest_rate', 5, 2)->default(0.00);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['emi_bank_id', 'months']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emi_plans');
        Schema::dropIfExists('emi_banks');
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('is_emi_available');
        });
    }
};
