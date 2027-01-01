<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'manage_orders',
            'manage_incomplete_orders',
            'transfer_courier',
            'print_invoices',
            'manage_products',
            'manage_inventory',
            'manage_reviews_qa',
            'manage_customers',
            'manage_blocked_contacts',
            'manage_blog',
            'manage_pages',
            'manage_banners_sales',
            'manage_inquiries',
            'manage_marketing_sms',
            'manage_payments',
            'view_reports',
            'manage_integrations',
            'manage_delivery_zones',
            'manage_roles_users',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions($permissions);

        $orderManager = Role::firstOrCreate(['name' => 'Order Manager', 'guard_name' => 'web']);
        $orderManager->syncPermissions([
            'manage_orders',
            'manage_incomplete_orders',
            'transfer_courier',
            'print_invoices',
            'manage_customers',
            'manage_blocked_contacts',
            'manage_inquiries',
            'manage_payments',
            'view_reports',
        ]);

        $warehouse = Role::firstOrCreate(['name' => 'Warehouse Staff', 'guard_name' => 'web']);
        $warehouse->syncPermissions([
            'manage_orders',
            'transfer_courier',
            'print_invoices',
            'manage_inventory',
        ]);

        $contentSeo = Role::firstOrCreate(['name' => 'Content/SEO Writer', 'guard_name' => 'web']);
        $contentSeo->syncPermissions([
            'manage_products',
            'manage_reviews_qa',
            'manage_blog',
            'manage_pages',
            'manage_banners_sales',
        ]);

        $admin = User::updateOrCreate(
            ['email' => 'admin@techhaatbd.com'],
            [
                'name' => 'Super Admin',
                'phone' => '01700000001',
                'password' => Hash::make('Admin@123456'),
                'is_admin' => true,
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['Super Admin']);

        $customer = User::updateOrCreate(
            ['email' => 'customer@techhaatbd.com'],
            [
                'name' => 'Rahim Uddin',
                'phone' => '01711223344',
                'password' => Hash::make('Customer@123'),
                'is_admin' => false,
                'email_verified_at' => now(),
            ]
        );
        $customer->save();
    }
}
