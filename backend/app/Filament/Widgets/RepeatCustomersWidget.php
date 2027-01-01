<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RepeatCustomersWidget extends BaseWidget
{
    protected static ?int $sort = 4;
    protected int|string|array $columnSpan = 'full';
    protected static ?string $heading = 'Repeat Customers (2+ Orders)';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Order::query()
                    ->select([
                        DB::raw('MIN(id) as id'),
                        'customer_phone',
                        DB::raw('MAX(customer_name) as customer_name'),
                        DB::raw('MAX(district_name) as district_name'),
                        DB::raw('COUNT(*) as orders_count'),
                        DB::raw("SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_count"),
                        DB::raw("SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count"),
                        DB::raw("SUM(CASE WHEN status NOT IN ('cancelled', 'returned') THEN total_amount ELSE 0 END) as total_spent"),
                        DB::raw('MAX(created_at) as last_order_at'),
                    ])
                    ->whereNotNull('customer_phone')
                    ->groupBy('customer_phone')
                    ->havingRaw('COUNT(*) >= 2')
            )
            ->defaultSort('orders_count', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('customer_name')->label('Customer')->weight('bold')->searchable(query: fn (Builder $query, string $search) => $query->havingRaw('MAX(customer_name) LIKE ?', ["%{$search}%"])),
                Tables\Columns\TextColumn::make('customer_phone')->label('Phone')->copyable(),
                Tables\Columns\TextColumn::make('district_name')->label('District')->placeholder('—'),
                Tables\Columns\TextColumn::make('orders_count')->label('Total Orders')->badge()->color('primary'),
                Tables\Columns\TextColumn::make('delivered_count')->label('Delivered')->badge()->color('success'),
                Tables\Columns\TextColumn::make('cancelled_count')->label('Cancelled')->badge()->color('danger'),
                Tables\Columns\TextColumn::make('total_spent')->label('Total Spent')->formatStateUsing(fn ($state) => '৳' . number_format((float) $state))->weight('bold'),
                Tables\Columns\TextColumn::make('last_order_at')->label('Last Order')->dateTime('d M Y, h:i A'),
            ])
            ->emptyStateHeading('No repeat customers yet')
            ->emptyStateDescription('Once a customer places 2 or more orders with the same phone number, they will automatically appear here.')
            ->paginated([5, 10]);
    }
}
