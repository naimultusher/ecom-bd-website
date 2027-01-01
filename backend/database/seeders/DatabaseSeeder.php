<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            DistrictThanaSeeder::class,
            MandatoryPagesSeeder::class,
            IntegrationSettingsSeeder::class,
            SmsTemplateSeeder::class,
            DemoCatalogAndBlogSeeder::class,
            EmiBankSeeder::class,
        ]);
    }
}
