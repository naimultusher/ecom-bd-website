<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SalesReportChartWidget extends ChartWidget
{
    protected static ?int $sort = 3;
    protected int|string|array $columnSpan = 'full';
    protected static ?string $heading = 'Sales Report (Daily / Monthly / Yearly)';
    protected static ?string $maxHeight = '290px';

    public ?string $filter = 'daily';

    protected function getFilters(): ?array
    {
        return [
            'daily' => 'Daily (Last 14 Days)',
            'monthly' => 'Monthly (' . now()->year . ')',
            'yearly' => 'Yearly (Last 5 Years)',
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $labels = [];
        $revenues = [];
        $counts = [];

        $baseQuery = fn () => Order::whereNotIn('status', ['cancelled', 'returned']);

        if ($this->filter === 'yearly') {
            for ($y = now()->year - 4; $y <= now()->year; $y++) {
                $labels[] = (string) $y;
                $revenues[] = round((float) $baseQuery()->whereYear('created_at', $y)->sum('total_amount'), 2);
                $counts[] = Order::whereYear('created_at', $y)->count();
            }
        } elseif ($this->filter === 'monthly') {
            for ($m = 1; $m <= 12; $m++) {
                $labels[] = Carbon::createFromDate(now()->year, $m, 1)->format('M');
                $revenues[] = round((float) $baseQuery()->whereYear('created_at', now()->year)->whereMonth('created_at', $m)->sum('total_amount'), 2);
                $counts[] = Order::whereYear('created_at', now()->year)->whereMonth('created_at', $m)->count();
            }
        } else {
            for ($d = 13; $d >= 0; $d--) {
                $date = now()->subDays($d);
                $labels[] = $date->format('d M');
                $revenues[] = round((float) $baseQuery()->whereDate('created_at', $date->toDateString())->sum('total_amount'), 2);
                $counts[] = Order::whereDate('created_at', $date->toDateString())->count();
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Sales Revenue (৳ BDT)',
                    'data' => $revenues,
                    'backgroundColor' => '#F97316',
                    'borderColor' => '#EA580C',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
