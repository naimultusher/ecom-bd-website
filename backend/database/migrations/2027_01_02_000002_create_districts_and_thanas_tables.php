<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('bn_name')->nullable();
            $table->string('division')->index();
            $table->enum('zone', ['inside_dhaka', 'sub_dhaka', 'outside_dhaka'])->default('outside_dhaka')->index();
            $table->decimal('delivery_charge', 10, 2)->default(130.00);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('thanas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained('districts')->cascadeOnDelete();
            $table->string('name');
            $table->string('bn_name')->nullable();
            $table->decimal('delivery_charge_override', 10, 2)->nullable();
            $table->enum('zone_override', ['inside_dhaka', 'sub_dhaka', 'outside_dhaka'])->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['district_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thanas');
        Schema::dropIfExists('districts');
    }
};
