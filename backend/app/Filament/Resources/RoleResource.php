<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RoleResource\Pages;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;
    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static ?string $navigationGroup = 'Payments & Settings';
    protected static ?string $navigationLabel = 'Roles & Permissions';
    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_roles_users'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Employee Role Details')->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Role Name')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->placeholder('e.g., Support Agent, Packer, Marketing Lead'),
                Forms\Components\Hidden::make('guard_name')->default('web'),
            ]),

            Forms\Components\Section::make('Manual Access Permissions')
                ->description('Check exactly what employees with this role are allowed to see and manage in the Admin Panel.')
                ->schema([
                    Forms\Components\CheckboxList::make('permissions')
                        ->relationship('permissions', 'name')
                        ->getOptionLabelFromRecordUsing(fn ($record) => match ($record->name) {
                            'manage_orders' => 'Orders — View, Edit & Status Updates',
                            'manage_incomplete_orders' => 'Incomplete / Abandoned Orders',
                            'transfer_courier' => 'Transfer Orders to Courier APIs',
                            'print_invoices' => 'Print Invoices, 80mm POS & Labels',
                            'manage_products' => 'Products, Categories, Brands & Attributes',
                            'manage_inventory' => 'Inventory / Stock Management',
                            'manage_reviews_qa' => 'Product Reviews & Q&A Moderation',
                            'manage_customers' => 'Customers Directory & Signed-Up Accounts',
                            'manage_blocked_contacts' => 'Phone & IP Fraud Blocklist',
                            'manage_blog' => 'Blog Posts & Categories',
                            'manage_pages' => 'Dynamic CMS Pages',
                            'manage_banners_sales' => 'Homepage Banners, Flash Deals & Coupons',
                            'manage_inquiries' => 'Customer Inquiries Inbox',
                            'manage_marketing_sms' => 'SMS Marketing Campaigns & Logs',
                            'manage_payments' => 'Payments & Transactions',
                            'view_reports' => 'Reports & Dashboard KPIs',
                            'manage_integrations' => 'Integration Hub (AI, Payments, Couriers, WA, SMS)',
                            'manage_delivery_zones' => 'Delivery Zones (64 Districts & Thanas)',
                            'manage_roles_users' => 'Staff Accounts, Roles & Permissions',
                            default => ucwords(str_replace('_', ' ', $record->name)),
                        })
                        ->bulkToggleable()
                        ->columns(2)
                        ->searchable(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('permissions_count')->counts('permissions')->label('Permissions')->badge()->color('primary'),
                Tables\Columns\TextColumn::make('users_count')->counts('users')->label('Employees')->badge()->color('info'),
                Tables\Columns\TextColumn::make('updated_at')->since()->label('Updated'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->visible(fn (Role $record) => $record->name !== 'Super Admin'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }
}
