<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar')->nullable()->after('phone');
            $table->foreignId('district_id')->nullable()->after('avatar')->constrained('districts')->nullOnDelete();
            $table->foreignId('thana_id')->nullable()->after('district_id')->constrained('thanas')->nullOnDelete();
            $table->text('address')->nullable()->after('thana_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('district_id');
            $table->dropConstrainedForeignId('thana_id');
            $table->dropColumn(['avatar', 'address']);
        });
    }
};
