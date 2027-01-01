<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->boolean('is_blocked')->default(false)->index()->after('password');
            $table->string('blocked_reason')->nullable()->after('is_blocked');
            $table->string('last_ip', 45)->nullable()->after('blocked_reason');
            $table->boolean('is_admin')->default(false)->index()->after('last_ip');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'is_blocked', 'blocked_reason', 'last_ip', 'is_admin']);
        });
    }
};
