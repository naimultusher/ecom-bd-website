<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE sms_campaigns MODIFY COLUMN audience ENUM('all', 'signed_up', 'district', 'repeat_buyers', 'selected', 'abandoned') NOT NULL DEFAULT 'all'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE sms_campaigns MODIFY COLUMN audience ENUM('all', 'signed_up', 'district', 'repeat_buyers', 'selected') NOT NULL DEFAULT 'all'");
    }
};
