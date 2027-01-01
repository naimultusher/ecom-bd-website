<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KpiStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $todayOrders = Order::whereDate('created_at', today())->count();
        $todayRevenue = (float) Order::whereDate('created_at', today())->whereNotIn('status', ['cancelled', 'returned'])->sum('total_amount');
        $monthlyRevenue = (float) Order::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->whereNotIn('status', ['cancelled', 'returned'])->sum('total_amount');
        $pending = Order::where('status', OrderStatus::Pending)->count();
        $delivered = Order::where('status', OrderStatus::Delivered)->count();
        $codDue = (float) Order::whereNotIn('status', ['cancelled', 'returned'])->sum('due_amount');
        $paidTotal = (float) Order::whereNotIn('status', ['cancelled', 'returned'])->sum('paid_amount');
        $lowStock = Product::whereColumn('stock_quantity', '<=', 'low_stock_threshold')->where('is_active', true)->count();
        $unreadInquiries = Inquiry::where('is_read', false)->count();

        return [
            Stat::make("Today's Orders", $todayOrders)
                ->description('Revenue: ৳' . number_format($todayRevenue))
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('primary'),
            Stat::make('Monthly Revenue', '৳' . number_format($monthlyRevenue))
                ->description("Paid: ৳" . number_format($paidTotal) . " • COD Due: ৳" . number_format($codDue))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('Pending / Delivered', "{$pending} / {$delivered}")
                ->description("{$unreadInquiries} unread customer inquiries")
                ->descriptionIcon('heroicon-m-truck')
                ->color('warning'),
            Stat::make('Low Stock Alerts', $lowStock)
                ->description('Active products at/below threshold')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($lowStock > 0 ? 'danger' : 'success'),
        ];
    }
}
