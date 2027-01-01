<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\IncompleteOrderResource\Pages;
use App\Models\IncompleteOrder;
use App\Models\Order;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class IncompleteOrderResource extends Resource
{
    protected static ?string $model = IncompleteOrder::class;
    protected static ?string $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationGroup = 'Orders & Fulfillment';
    protected static ?string $navigationLabel = 'Incomplete Orders';
    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_incomplete_orders'));
    }

    public static function getNavigationBadge(): ?string
    {
        $c = IncompleteOrder::where('status', 'abandoned')->count();

        return $c > 0 ? (string) $c : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('customer_phone')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('customer_name')->searchable(),
                Tables\Columns\TextColumn::make('estimated_total')->formatStateUsing(fn ($state) => '৳' . number_format((float) $state)),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state) => match ($state) {
                        'converted' => 'success',
                        'contacted' => 'info',
                        'dismissed' => 'gray',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('updated_at')->since(),
            ])
            ->actions([
                Tables\Actions\Action::make('convert')
                    ->label('Convert to Order')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (IncompleteOrder $r) => $r->status !== 'converted')
                    ->action(function (IncompleteOrder $record) {
                        $order = Order::create([
                            'order_number' => Order::generateOrderNumber(),
                            'customer_name' => $record->customer_name ?: 'Guest Customer',
                            'customer_phone' => $record->customer_phone,
                            'district_id' => $record->district_id,
                            'thana_id' => $record->thana_id,
                            'district_name' => $record->district?->name,
                            'thana_name' => $record->thana?->name,
                            'shipping_address' => $record->shipping_address ?: 'Pending confirmation',
                            'status' => OrderStatus::Pending,
                            'source' => 'manual',
                            'payment_method' => PaymentMethod::Cod,
                            'payment_status' => PaymentStatus::Unpaid,
                            'subtotal' => $record->estimated_total,
                            'delivery_charge' => 0,
                            'total_amount' => $record->estimated_total,
                            'due_amount' => $record->estimated_total,
                        ]);

                        $record->update(['status' => 'converted', 'converted_order_id' => $order->id]);
                        Notification::make()->title("Converted to Order #{$order->order_number}")->success()->send();
                    }),
                Tables\Actions\Action::make('call')
                    ->label('Call')
                    ->icon('heroicon-o-phone')
                    ->url(fn (IncompleteOrder $r) => "tel:{$r->customer_phone}"),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListIncompleteOrders::route('/')];
    }
}
