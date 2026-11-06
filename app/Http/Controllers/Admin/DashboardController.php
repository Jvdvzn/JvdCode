<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every figure here is aggregated from the database — nothing is mocked.
 * Revenue counts only money that actually settled (payment_status = paid) so
 * the headline number never includes abandoned or cancelled orders.
 */
class DashboardController extends Controller
{
    private const TREND_DAYS = 30;

    public function __invoke(): View
    {
        $since = now()->subDays(self::TREND_DAYS)->startOfDay();
        $previousSince = now()->subDays(self::TREND_DAYS * 2)->startOfDay();

        $current = $this->windowTotals($since);
        $previous = $this->windowTotals($previousSince, $since);

        return view('admin.dashboard', [
            'revenue' => $current['revenue'],
            'revenueChange' => $this->percentChange($previous['revenue'], $current['revenue']),
            'orderCount' => $current['orders'],
            'orderChange' => $this->percentChange($previous['orders'], $current['orders']),
            'averageOrderValue' => $current['orders'] > 0
                ? (int) round($current['revenue'] / $current['orders'])
                : 0,
            'aovChange' => $this->percentChange(
                $previous['orders'] > 0 ? (int) round($previous['revenue'] / $previous['orders']) : 0,
                $current['orders'] > 0 ? (int) round($current['revenue'] / $current['orders']) : 0,
            ),
            'customerCount' => User::query()->where('role', 'customer')->count(),
            'newCustomers' => User::query()->where('role', 'customer')->where('created_at', '>=', $since)->count(),

            'revenueTrend' => $this->revenueTrend($since),
            'statusBreakdown' => $this->statusBreakdown(),
            'topProducts' => $this->topProducts(),
            'recentOrders' => Order::query()->withCount('items')->latest()->limit(8)->get(),
            'lowStock' => $this->lowStock(),
            'pendingReviews' => ProductReview::query()->where('status', 'pending')->count(),
            'unpaidOrders' => Order::query()
                ->where('status', OrderStatus::Pending)
                ->where('payment_status', '!=', PaymentStatus::Paid)
                ->count(),
        ]);
    }

    /**
     * @return array{revenue: int, orders: int}
     */
    private function windowTotals(Carbon $from, ?Carbon $to = null): array
    {
        $query = Order::query()
            ->where('payment_status', PaymentStatus::Paid)
            ->where('created_at', '>=', $from);

        if ($to !== null) {
            $query->where('created_at', '<', $to);
        }

        $row = $query->selectRaw('COALESCE(SUM(grand_total), 0) AS revenue, COUNT(*) AS orders')->first();

        return [
            'revenue' => (int) ($row->revenue ?? 0),
            'orders' => (int) ($row->orders ?? 0),
        ];
    }

    /** Percentage change, guarding against a zero baseline. */
    private function percentChange(int $previous, int $current): ?float
    {
        if ($previous === 0) {
            return $current === 0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * Daily settled revenue for the trend chart.
     *
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    private function revenueTrend(Carbon $since): array
    {
        $rows = Order::query()
            ->where('payment_status', PaymentStatus::Paid)
            ->where('created_at', '>=', $since)
            ->selectRaw('DATE(created_at) AS day, SUM(grand_total) AS total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $labels = [];
        $values = [];

        for ($offset = 0; $offset < self::TREND_DAYS; $offset++) {
            $day = $since->copy()->addDays($offset);
            $key = $day->toDateString();

            $labels[] = $day->format('m/d');
            $values[] = (int) ($rows[$key] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /** @return array<string, array{label: string, count: int}> */
    private function statusBreakdown(): array
    {
        $counts = Order::query()
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $breakdown = [];

        foreach (OrderStatus::cases() as $status) {
            $breakdown[$status->value] = [
                'label' => $status->label(),
                'count' => (int) ($counts[$status->value] ?? 0),
            ];
        }

        return $breakdown;
    }

    /** @return Collection<int, array{name: string, units: int, revenue: int}> */
    private function topProducts()
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.payment_status', PaymentStatus::Paid->value)
            ->where('orders.created_at', '>=', now()->subDays(90))
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->selectRaw('order_items.product_name AS name, SUM(order_items.quantity) AS units, SUM(order_items.line_total) AS revenue')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => (string) $row->name,
                'units' => (int) $row->units,
                'revenue' => (int) $row->revenue,
            ]);
    }

    /** @return Collection<int, Product> */
    private function lowStock()
    {
        return Product::query()
            ->active()
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->orderBy('stock')
            ->limit(6)
            ->get();
    }
}
