<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class KpiStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $validOrders = fn () => Order::whereNotIn('status', ['cancelled', 'returned']);

        $todayOrders = Order::whereDate('created_at', today())->count();
        $todaySales = (float) $validOrders()->whereDate('created_at', today())->sum('total_amount');

        $monthOrders = Order::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();
        $monthSales = (float) $validOrders()->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('total_amount');

        $yearOrders = Order::whereYear('created_at', now()->year)->count();
        $yearSales = (float) $validOrders()->whereYear('created_at', now()->year)->sum('total_amount');

        $uniqueCustomers = (int) Order::whereNotNull('customer_phone')->distinct('customer_phone')->count('customer_phone');
        $repeatCustomers = (int) DB::table('orders')
            ->select('customer_phone')
            ->whereNull('deleted_at')
            ->whereNotNull('customer_phone')
            ->groupBy('customer_phone')
            ->havingRaw('COUNT(*) >= 2')
            ->get()
            ->count();
        $repeatRate = $uniqueCustomers > 0 ? round(($repeatCustomers / $uniqueCustomers) * 100) : 0;

        return [
            Stat::make('Daily Sales (Today)', '৳' . number_format($todaySales))
                ->description("{$todayOrders} orders placed today")
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('primary'),
            Stat::make('Monthly Sales (' . now()->format('M') . ')', '৳' . number_format($monthSales))
                ->description("{$monthOrders} orders this month")
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('success'),
            Stat::make('Yearly Sales (' . now()->year . ')', '৳' . number_format($yearSales))
                ->description("{$yearOrders} orders this year")
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('info'),
            Stat::make('Repeat Customers', $repeatCustomers)
                ->description("{$repeatRate}% of {$uniqueCustomers} unique buyers")
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('warning'),
        ];
    }
}
