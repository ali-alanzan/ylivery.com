<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderProblemReport;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Show the dashboard based on user role.
     */
    public function index()
    {
        $user = Auth::user();
        $today = Carbon::today();

        // Admin Dashboard
        if ($user->role === 'admin') {
            $totalUsers = User::count();
            $totalOrders = Order::count();
            $totalRevenue = Order::sum('order_amount');
            $activeDeliveries = Delivery::where('is_active', true)->count();
            $todayOrders = Order::whereDate('created_at', $today)->count();
            $todayRevenue = Order::whereDate('created_at', $today)->sum('order_amount');
            $totalRestaurants = Restaurant::count();
            $totalClients = Client::count();
            $recentOrders = Order::with(['client', 'restaurant', 'delivery.user'])
                ->latest()
                ->limit(5)
                ->get();

            $recentOrderProblemReports = OrderProblemReport::query()
                ->with(['order.restaurant', 'order.restaurantBranch', 'user'])
                ->latest()
                ->limit(10)
                ->get();

            return view('dashboard.index', compact(
                'user',
                'totalUsers',
                'totalOrders',
                'totalRevenue',
                'activeDeliveries',
                'todayOrders',
                'todayRevenue',
                'totalRestaurants',
                'totalClients',
                'recentOrders',
                'recentOrderProblemReports'
            ));
        }

        // Restaurant Manager Dashboard
        if ($user->role === 'restaurant_manager' && $user->restaurant_id) {
            $restaurant = Restaurant::with('branches')->findOrFail($user->restaurant_id);

            $totalOrders = Order::where('restaurant_id', $restaurant->id)->count();
            $totalRevenue = Order::where('restaurant_id', $restaurant->id)->sum('order_amount');
            $todayOrders = Order::where('restaurant_id', $restaurant->id)
                ->whereDate('created_at', $today)
                ->count();
            $todayRevenue = Order::where('restaurant_id', $restaurant->id)
                ->whereDate('created_at', $today)
                ->sum('order_amount');

            $totalBranches = $restaurant->branches()->count();
            $activeBranches = $restaurant->branches()->where('is_active', true)->count();
            $totalBranchEmployees = User::where('role', 'branch_employee')
                ->whereHas('branch', function ($query) use ($restaurant) {
                    $query->where('restaurant_id', $restaurant->id);
                })
                ->count();

            $recentOrders = Order::where('restaurant_id', $restaurant->id)
                ->with(['client', 'restaurant', 'restaurantBranch', 'delivery.user'])
                ->latest()
                ->limit(5)
                ->get();

            $recentOrderProblemReports = OrderProblemReport::query()
                ->whereHas('order', function ($query) use ($restaurant): void {
                    $query->where('restaurant_id', $restaurant->id);
                })
                ->with(['order.restaurantBranch', 'user'])
                ->latest()
                ->limit(10)
                ->get();

            return view('dashboard.restaurant.index', compact(
                'user',
                'restaurant',
                'totalOrders',
                'totalRevenue',
                'todayOrders',
                'todayRevenue',
                'totalBranches',
                'activeBranches',
                'totalBranchEmployees',
                'recentOrders',
                'recentOrderProblemReports'
            ));
        }

        // Branch Employee Dashboard (placeholder for now)
        if ($user->role === 'branch_employee' && $user->restaurant_branch_id) {
            $branch = RestaurantBranch::with('restaurant')->findOrFail($user->restaurant_branch_id);

            $totalOrders = Order::where('restaurant_branch_id', $branch->id)->count();
            $todayOrders = Order::where('restaurant_branch_id', $branch->id)
                ->whereDate('created_at', $today)
                ->count();

            $recentOrders = Order::where('restaurant_branch_id', $branch->id)
                ->with(['client', 'restaurant', 'restaurantBranch', 'delivery.user'])
                ->latest()
                ->limit(5)
                ->get();

            $recentOrderProblemReports = OrderProblemReport::query()
                ->whereHas('order', function ($query) use ($branch): void {
                    $query->where('restaurant_branch_id', $branch->id);
                })
                ->with(['order', 'user'])
                ->latest()
                ->limit(10)
                ->get();

            return view('dashboard.branch.index', compact(
                'user',
                'branch',
                'totalOrders',
                'todayOrders',
                'recentOrders',
                'recentOrderProblemReports'
            ));
        }

        abort(403, 'Unauthorized access.');
    }
}
