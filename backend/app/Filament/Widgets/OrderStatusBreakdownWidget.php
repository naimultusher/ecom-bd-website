<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderStatusBreakdownWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $deliveredCount = Order::where('status', OrderStatus::Delivered)->count();
        $deliveredTotal = (float) Order::where('status', OrderStatus::Delivered)->sum('total_amount');

        $processingCount = Order::whereIn('status', [
            OrderStatus::Pending,
            OrderStatus::Confirmed,
            OrderStatus::Processing,
        ])->count();
        $pendingOnly = Order::where('status', OrderStatus::Pending)->count();

        $shippedCount = Order::where('status', OrderStatus::Shipped)->count();
        $codDue = (float) Order::where('status', OrderStatus::Shipped)->sum('due_amount');

        $cancelledCount = Order::where('status', OrderStatus::Cancelled)->count();
        $returnedCount = Order::where('status', OrderStatus::Returned)->count();

        return [
            Stat::make('Delivered Orders', $deliveredCount)
                ->description('Completed value: ৳' . number_format($deliveredTotal))
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),
            Stat::make('Processing Orders', $processingCount)
                ->description("Includes {$pendingOnly} pending confirmation")
                ->descriptionIcon('heroicon-m-cog-6-tooth')
                ->color('warning'),
            Stat::make('Shipped / In Transit', $shippedCount)
                ->description('COD on delivery: ৳' . number_format($codDue))
                ->descriptionIcon('heroicon-m-truck')
                ->color('info'),
            Stat::make('Cancelled / Returned', "{$cancelledCount} / {$returnedCount}")
                ->description(($cancelledCount + $returnedCount) . ' total non-fulfilled')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger'),
        ];
    }
}
