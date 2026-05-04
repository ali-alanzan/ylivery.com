<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\Order;
use App\Models\Restaurant;
use Carbon\Carbon;

class ReportService
{
    /**
     * Get report data with filters.
     */
    public function getReportData(array $filters = []): array
    {
        $query = Order::query();

        // Apply date filters
        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        // Apply restaurant filter
        if (! empty($filters['restaurant_id'])) {
            $query->where('restaurant_id', $filters['restaurant_id']);
        }

        // Apply branch filter
        if (! empty($filters['restaurant_branch_id'])) {
            $query->where('restaurant_branch_id', $filters['restaurant_branch_id']);
        }

        // Apply delivery filter
        if (! empty($filters['delivery_id'])) {
            $query->where('delivery_id', $filters['delivery_id']);
        }

        // Apply delivery type filter
        if (! empty($filters['delivery_type'])) {
            $query->whereHas('delivery', function ($q) use ($filters): void {
                $q->where('type', $filters['delivery_type']);
            });
        }

        // Apply status filter
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Determine period
        $period = $filters['period'] ?? 'all'; // all, today, week, month, year

        $today = Carbon::today();
        $startDate = match ($period) {
            'today' => $today,
            'week' => $today->copy()->startOfWeek(),
            'month' => $today->copy()->startOfMonth(),
            'year' => $today->copy()->startOfYear(),
            default => null,
        };

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        // High-level KPIs
        $totalOrders = (clone $query)->count();
        $totalRevenue = (clone $query)->sum('order_amount');

        $todayOrders = Order::whereDate('created_at', $today)->count();
        $todayRevenue = Order::whereDate('created_at', $today)->sum('order_amount');

        // Status counts
        $statusCounts = (clone $query)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // Top restaurants by revenue (global)
        $topRestaurantsQuery = Restaurant::select('restaurants.id', 'restaurants.name')
            ->join('orders', 'orders.restaurant_id', '=', 'restaurants.id');

        if ($startDate) {
            $topRestaurantsQuery->whereDate('orders.created_at', '>=', $startDate);
        }

        $topRestaurants = $topRestaurantsQuery
            ->selectRaw('SUM(orders.order_amount) as revenue, COUNT(orders.id) as orders_count')
            ->groupBy('restaurants.id', 'restaurants.name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        // Top drivers by number of delivered orders
        $topDriversQuery = Delivery::select('deliveries.id', 'deliveries.user_id')
            ->with('user')
            ->join('orders', 'orders.delivery_id', '=', 'deliveries.id');

        if ($startDate) {
            $topDriversQuery->whereDate('orders.created_at', '>=', $startDate);
        }
        if (! empty($filters['delivery_id'])) {
            $topDriversQuery->where('deliveries.id', $filters['delivery_id']);
        }
        if (! empty($filters['delivery_type'])) {
            $topDriversQuery->where('deliveries.type', $filters['delivery_type']);
        }

        $topDrivers = $topDriversQuery
            ->selectRaw('deliveries.id, deliveries.user_id, COUNT(orders.id) as orders_count, SUM(orders.order_amount) as revenue')
            ->groupBy('deliveries.id', 'deliveries.user_id')
            ->orderByDesc('orders_count')
            ->limit(10)
            ->get();

        // Daily revenue chart data (last 30 days)
        $dailyRevenue = (clone $query)
            ->selectRaw('DATE(created_at) as date, SUM(order_amount) as revenue, COUNT(*) as orders_count')
            ->whereDate('created_at', '>=', Carbon::now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => Carbon::parse($item->date)->format('Y-m-d'),
                    'revenue' => (float) $item->revenue,
                    'orders' => (int) $item->orders_count,
                ];
            });

        // Status distribution chart data
        $statusDistribution = (clone $query)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->map(function ($item) {
                return [
                    'status' => $item->status,
                    'count' => (int) $item->count,
                ];
            });

        // Payment type distribution
        $paymentMethodDistribution = (clone $query)
            ->selectRaw('payment_type, COUNT(*) as count, SUM(order_amount) as revenue')
            ->groupBy('payment_type')
            ->get()
            ->map(function ($item) {
                return [
                    'method' => $item->payment_type,
                    'count' => (int) $item->count,
                    'revenue' => (float) $item->revenue,
                ];
            });

        // Aggregated data per restaurant
        $restaurantsSummary = (clone $query)
            ->selectRaw('restaurant_id, COUNT(*) as orders_count, SUM(order_amount) as revenue')
            ->groupBy('restaurant_id')
            ->with('restaurant')
            ->get();

        // Aggregated data per branch (optionally scoped by restaurant)
        $branchesSummaryQuery = (clone $query)
            ->selectRaw('restaurant_branch_id, restaurant_id, COUNT(*) as orders_count, SUM(order_amount) as revenue')
            ->groupBy('restaurant_branch_id', 'restaurant_id')
            ->with('restaurantBranch', 'restaurant');

        if (! empty($filters['restaurant_id'])) {
            $branchesSummaryQuery->where('restaurant_id', $filters['restaurant_id']);
        }

        $branchesSummary = $branchesSummaryQuery->get();

        // Delivery type summary (orders & revenue per driver type)
        $deliveryTypeSummary = Delivery::selectRaw('type, COUNT(DISTINCT deliveries.id) as drivers_count')
            ->join('orders', 'orders.delivery_id', '=', 'deliveries.id')
            ->when($startDate, function ($q) use ($startDate): void {
                $q->whereDate('orders.created_at', '>=', $startDate);
            })
            ->groupBy('type')
            ->get()
            ->map(function ($item) {
                return [
                    'type' => $item->type,
                    'drivers_count' => (int) $item->drivers_count,
                ];
            });

        return [
            'totalOrders' => $totalOrders,
            'totalRevenue' => $totalRevenue,
            'todayOrders' => $todayOrders,
            'todayRevenue' => $todayRevenue,
            'statusCounts' => $statusCounts,
            'topRestaurants' => $topRestaurants,
            'topDrivers' => $topDrivers,
            'dailyRevenue' => $dailyRevenue,
            'statusDistribution' => $statusDistribution,
            'paymentMethodDistribution' => $paymentMethodDistribution,
            'restaurantsSummary' => $restaurantsSummary,
            'branchesSummary' => $branchesSummary,
            'period' => $period,
            'startDate' => $startDate?->format('Y-m-d'),
            'deliveryTypeSummary' => $deliveryTypeSummary,
        ];
    }

    /**
     * Get orders for export with filters.
     */
    public function getOrdersForExport(array $filters = []): \Illuminate\Database\Eloquent\Collection
    {
        $query = Order::with(['client', 'restaurant', 'restaurantBranch', 'delivery.user']);

        // Apply date filters
        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        // Apply restaurant filter
        if (! empty($filters['restaurant_id'])) {
            $query->where('restaurant_id', $filters['restaurant_id']);
        }

        // Apply branch filter
        if (! empty($filters['restaurant_branch_id'])) {
            $query->where('restaurant_branch_id', $filters['restaurant_branch_id']);
        }

        // Apply delivery filter
        if (! empty($filters['delivery_id'])) {
            $query->where('delivery_id', $filters['delivery_id']);
        }

        // Apply delivery type filter
        if (! empty($filters['delivery_type'])) {
            $query->whereHas('delivery', function ($q) use ($filters): void {
                $q->where('type', $filters['delivery_type']);
            });
        }

        // Apply status filter
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Determine period
        $period = $filters['period'] ?? 'all';
        $today = Carbon::today();
        $startDate = match ($period) {
            'today' => $today,
            'week' => $today->copy()->startOfWeek(),
            'month' => $today->copy()->startOfMonth(),
            'year' => $today->copy()->startOfYear(),
            default => null,
        };

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }
}
