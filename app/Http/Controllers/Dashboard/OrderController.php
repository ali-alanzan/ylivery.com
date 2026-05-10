<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Order\StoreRequest;
use App\Http\Requests\Dashboard\Order\UpdateRequest;
use App\Models\Client;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $status = $request->query('status');
        $perPage = 15;

        $filters = [
            'status' => $status,
            'restaurant_id' => $request->query('restaurant_id'),
            'restaurant_branch_id' => $request->query('restaurant_branch_id'),
            'delivery_id' => $request->query('delivery_id'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'time_from' => $request->query('time_from'),
            'time_to' => $request->query('time_to'),
        ];

        $orders = $this->orderService->getPaginatedOrders($filters, $perPage);

        $restaurants = Restaurant::all();
        $branches = RestaurantBranch::all();
        $deliveries = Delivery::with('user')->get();

        $statusCounts = [
            'all' => \App\Models\Order::count(),
            'pending' => \App\Models\Order::where('status', 'pending')->count(),
            'accepted' => \App\Models\Order::where('status', 'accepted')->count(),
            'delivered' => \App\Models\Order::where('status', 'delivered')->count(),
            'rejected' => \App\Models\Order::where('status', 'rejected')->count(),
            'cancelled' => \App\Models\Order::where('status', 'cancelled')->count(),
        ];

        return view('dashboard.orders.index', compact('orders', 'status', 'statusCounts', 'restaurants', 'branches', 'deliveries'));
    }

    /**
     * Export filtered orders as CSV (Excel compatible) for admin.
     */
    public function export(Request $request)
    {
        $filters = [
            'status' => $request->query('status'),
            'restaurant_id' => $request->query('restaurant_id'),
            'restaurant_branch_id' => $request->query('restaurant_branch_id'),
            'delivery_id' => $request->query('delivery_id'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'time_from' => $request->query('time_from'),
            'time_to' => $request->query('time_to'),
        ];

        $orders = $this->orderService->getAllOrdersForExport($filters);

        return $this->streamOrdersExport($orders, 'orders_admin_');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $clients = Client::with('addresses')->get();
        $restaurants = Restaurant::all();
        $branches = RestaurantBranch::all();
        $deliveries = Delivery::all();

        return view('dashboard.orders.create', compact('clients', 'restaurants', 'branches', 'deliveries'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRequest $request)
    {
        $this->orderService->createOrder($request->validated());

        return redirect()
            ->route('admin.orders.index')
            ->with('success', __('Order created successfully'));
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id)
    {
        $order = $this->orderService->getOrderById($id);

        abort_if(! $order, 404);

        return view('dashboard.orders.show', compact('order'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id)
    {
        $order = $this->orderService->getOrderById($id);

        abort_if(! $order, 404);

        $restaurants = Restaurant::all();
        $branches = RestaurantBranch::all();
        $deliveries = Delivery::all();

        return view('dashboard.orders.edit', compact('order', 'restaurants', 'branches', 'deliveries'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRequest $request, Order $order)
    {
        $this->orderService->updateOrder($order, $request->validated());

        return redirect()
            ->route('admin.orders.index')
            ->with('success', __('Order updated successfully'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        $this->orderService->deleteOrder($order);

        return redirect()
            ->route('admin.orders.index')
            ->with('success', __('Order deleted successfully'));
    }

    /**
     * Restaurant Manager Methods
     */

    /**
     * Display a listing of orders for restaurant manager.
     */
    public function restaurantIndex(Request $request)
    {
        $user = auth()->user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $status = $request->query('status');
        $perPage = 15;

        $filters = [
            'status' => $status,
        ];

        $orders = $this->orderService->getPaginatedOrdersByRestaurant($restaurantId, $filters, $perPage);

        $statusCounts = [
            'all' => Order::where('restaurant_id', $restaurantId)->count(),
            'pending' => Order::where('restaurant_id', $restaurantId)->where('status', 'pending')->count(),
            'accepted' => Order::where('restaurant_id', $restaurantId)->where('status', 'accepted')->count(),
            'delivered' => Order::where('restaurant_id', $restaurantId)->where('status', 'delivered')->count(),
            'rejected' => Order::where('restaurant_id', $restaurantId)->where('status', 'rejected')->count(),
            'cancelled' => Order::where('restaurant_id', $restaurantId)->where('status', 'cancelled')->count(),
        ];

        return view('dashboard.orders.index', compact('orders', 'status', 'statusCounts'));
    }

    /**
     * Export restaurant manager orders as CSV.
     */
    public function restaurantExport(Request $request)
    {
        $user = auth()->user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $filters = [
            'status' => $request->query('status'),
            'restaurant_id' => $restaurantId,
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'time_from' => $request->query('time_from'),
            'time_to' => $request->query('time_to'),
        ];

        $orders = $this->orderService->getAllOrdersForExport($filters);

        return $this->streamOrdersExport($orders, 'orders_restaurant_');
    }

    /**
     * Show the form for creating a new order for restaurant manager.
     */
    public function restaurantCreate()
    {
        $user = auth()->user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $restaurant = Restaurant::with('branches')->findOrFail($restaurantId);
        $clients = Client::with('addresses')->get();
        $branches = $restaurant->branches;
        $deliveries = Delivery::all();

        return view('dashboard.orders.create', compact('clients', 'restaurant', 'branches', 'deliveries'));
    }

    /**
     * Store a newly created order for restaurant manager.
     */
    public function restaurantStore(StoreRequest $request)
    {
        $user = auth()->user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $data = $request->validated();
        $data['restaurant_id'] = $restaurantId; // Force restaurant_id from authenticated user

        $this->orderService->createOrder($data);

        return redirect()
            ->route('restaurant.orders.index')
            ->with('success', __('Order created successfully'));
    }

    /**
     * Display the specified order for restaurant manager.
     */
    public function restaurantShow(int $id)
    {
        $user = auth()->user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $order = $this->orderService->getOrderByRestaurantAndId($restaurantId, $id);

        abort_if(! $order, 404);

        return view('dashboard.orders.show', compact('order'));
    }

    /**
     * Show the form for editing the specified order for restaurant manager.
     */
    public function restaurantEdit(int $id)
    {
        $user = auth()->user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $order = $this->orderService->getOrderByRestaurantAndId($restaurantId, $id);

        abort_if(! $order, 404);

        $restaurant = Restaurant::with('branches')->findOrFail($restaurantId);
        $branches = $restaurant->branches;
        $deliveries = Delivery::all();

        return view('dashboard.orders.edit', compact('order', 'restaurant', 'branches', 'deliveries'));
    }

    /**
     * Update the specified order for restaurant manager.
     */
    public function restaurantUpdate(UpdateRequest $request, int $id)
    {
        $user = auth()->user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $order = $this->orderService->getOrderByRestaurantAndId($restaurantId, $id);

        abort_if(! $order, 404);

        $data = $request->validated();
        $data['restaurant_id'] = $restaurantId; // Force restaurant_id from authenticated user

        $this->orderService->updateOrder($order, $data);

        return redirect()
            ->route('restaurant.orders.index')
            ->with('success', __('Order updated successfully'));
    }

    /**
     * Remove the specified order for restaurant manager.
     */
    public function restaurantDestroy(int $id)
    {
        $user = auth()->user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403, 'Restaurant not assigned.');

        $order = $this->orderService->getOrderByRestaurantAndId($restaurantId, $id);

        abort_if(! $order, 404);

        $this->orderService->deleteOrder($order);

        return redirect()
            ->route('restaurant.orders.index')
            ->with('success', __('Order deleted successfully'));
    }

    /**
     * Branch Employee Methods
     */

    /**
     * Display a listing of orders for branch employee.
     */
    public function branchIndex(Request $request)
    {
        $user = auth()->user();
        $branchId = $user->restaurant_branch_id;

        abort_if(! $branchId, 403, 'Branch not assigned.');

        $status = $request->query('status');
        $perPage = 15;

        $orders = $this->orderService->getPaginatedOrdersByBranch($branchId, $status, $perPage);

        $statusCounts = [
            'all' => Order::where('restaurant_branch_id', $branchId)->count(),
            'pending' => Order::where('restaurant_branch_id', $branchId)->where('status', 'pending')->count(),
            'accepted' => Order::where('restaurant_branch_id', $branchId)->where('status', 'accepted')->count(),
            'delivered' => Order::where('restaurant_branch_id', $branchId)->where('status', 'delivered')->count(),
            'rejected' => Order::where('restaurant_branch_id', $branchId)->where('status', 'rejected')->count(),
            'cancelled' => Order::where('restaurant_branch_id', $branchId)->where('status', 'cancelled')->count(),
        ];

        return view('dashboard.orders.index', compact('orders', 'status', 'statusCounts'));
    }

    /**
     * Export branch employee orders as CSV.
     */
    public function branchExport(Request $request)
    {
        $user = auth()->user();
        $branchId = $user->restaurant_branch_id;

        abort_if(! $branchId, 403, 'Branch not assigned.');

        $filters = [
            'status' => $request->query('status'),
            'restaurant_branch_id' => $branchId,
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'time_from' => $request->query('time_from'),
            'time_to' => $request->query('time_to'),
        ];

        $orders = $this->orderService->getAllOrdersForExport($filters);

        return $this->streamOrdersExport($orders, 'orders_branch_');
    }

    /**
     * Show the form for creating a new order for branch employee.
     */
    public function branchCreate()
    {
        $user = auth()->user();
        $branchId = $user->restaurant_branch_id;

        abort_if(! $branchId, 403, 'Branch not assigned.');

        $branch = RestaurantBranch::with('restaurant')->findOrFail($branchId);
        $clients = Client::with('addresses')->get();
        $restaurant = $branch->restaurant;
        $branches = collect([$branch]); // Only show the employee's branch
        $deliveries = Delivery::all();

        return view('dashboard.orders.create', compact('clients', 'restaurant', 'branches', 'deliveries'));
    }

    /**
     * Store a newly created order for branch employee.
     */
    public function branchStore(StoreRequest $request)
    {
        exit;
        $user = auth()->user();
        $branchId = $user->restaurant_branch_id;

        abort_if(! $branchId, 403, 'Branch not assigned.');

        $branch = RestaurantBranch::findOrFail($branchId);
        $data = $request->validated();
        $data['restaurant_id'] = $branch->restaurant_id; // Force restaurant_id from branch
        $data['restaurant_branch_id'] = $branchId; // Force branch_id from authenticated user

        $this->orderService->createOrder($data);

        return redirect()
            ->route('branch.orders.index')
            ->with('success', __('Order created successfully'));
    }

    /**
     * Display the specified order for branch employee.
     */
    public function branchShow(int $id)
    {
        $user = auth()->user();
        $branchId = $user->restaurant_branch_id;

        abort_if(! $branchId, 403, 'Branch not assigned.');

        $order = $this->orderService->getOrderByBranchAndId($branchId, $id);

        abort_if(! $order, 404);

        return view('dashboard.orders.show', compact('order'));
    }

    /**
     * Show the form for editing the specified order for branch employee.
     */
    public function branchEdit(int $id)
    {
        $user = auth()->user();
        $branchId = $user->restaurant_branch_id;

        abort_if(! $branchId, 403, 'Branch not assigned.');

        $order = $this->orderService->getOrderByBranchAndId($branchId, $id);

        abort_if(! $order, 404);

        $branch = RestaurantBranch::with('restaurant')->findOrFail($branchId);
        $restaurant = $branch->restaurant;
        $branches = collect([$branch]); // Only show the employee's branch
        $deliveries = Delivery::all();

        return view('dashboard.orders.edit', compact('order', 'restaurant', 'branches', 'deliveries'));
    }

    /**
     * Update the specified order for branch employee.
     */
    public function branchUpdate(UpdateRequest $request, int $id)
    {
        $user = auth()->user();
        $branchId = $user->restaurant_branch_id;

        abort_if(! $branchId, 403, 'Branch not assigned.');

        $order = $this->orderService->getOrderByBranchAndId($branchId, $id);

        abort_if(! $order, 404);

        $branch = RestaurantBranch::findOrFail($branchId);
        $data = $request->validated();
        $data['restaurant_id'] = $branch->restaurant_id; // Force restaurant_id from branch
        $data['restaurant_branch_id'] = $branchId; // Force branch_id from authenticated user

        $this->orderService->updateOrder($order, $data);

        return redirect()
            ->route('branch.orders.index')
            ->with('success', __('Order updated successfully'));
    }

    /**
     * Remove the specified order for branch employee.
     */
    public function branchDestroy(int $id)
    {
        $user = auth()->user();
        $branchId = $user->restaurant_branch_id;

        abort_if(! $branchId, 403, 'Branch not assigned.');

        $order = $this->orderService->getOrderByBranchAndId($branchId, $id);

        abort_if(! $order, 404);

        $this->orderService->deleteOrder($order);

        return redirect()
            ->route('branch.orders.index')
            ->with('success', __('Order deleted successfully'));
    }

    /**
     * Stream orders collection as CSV response.
     *
     * @param  \Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection  $orders
     */
    protected function streamOrdersExport($orders, string $prefix = 'orders_')
    {
        $fileName = $prefix.now()->format('Y-m-d_H-i-s').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ];

        $callback = static function () use ($orders): void {
            $handle = fopen('php://output', 'w');

            // Header
            fputcsv($handle, [
                'ID',
                'Client Name',
                'Client Phone',
                'Restaurant',
                'Branch',
                'Delivery Driver',
                'Status',
                'Payment Method',
                'Total',
                'Total Distance (km)',
                'Created At',
            ]);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->id,
                    $order->client?->name,
                    $order->client?->phone,
                    $order->restaurant?->name,
                    $order->restaurantBranch?->name,
                    $order->delivery?->user?->name,
                    $order->status,
                    $order->payment_method,
                    $order->total,
                    $order->total_distance,
                    optional($order->created_at)->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
