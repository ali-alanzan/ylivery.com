<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Customer\ReportOrderProblemRequest;
use App\Http\Requests\Api\Customer\StoreOrderRequest;
use App\Services\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
    ) {}

    // /**
    //  * List orders for the authenticated customer.
    //  */
    // public function index(Request $request)
    // {
    //     /** @var \App\Models\User $user */
    //     $user = Auth::user();

    //     $status = $request->query('status');

    //     $orders = $this->orderService->getPaginatedOrdersByCustomer($user->id, $status, 20);

    //     return ApiResponse::success($orders, __('Orders retrieved successfully.'));
    // }

    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // 'active' vs 'previous'
        $scope = $request->query('scope', 'all');
        $status = $request->query('status');

        // Update your service to handle the 'scope'
        $orders = $this->orderService->getPaginatedOrdersByCustomer(
            $user->id,
            $status,
            20,
            $scope // Pass this to filter by completed/cancelled
        );

        return ApiResponse::success($orders, __('Orders retrieved successfully.'));
    }

    /**
     * Get daily statistics for the customer.
     */
    public function statistics(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // This calls the method we just moved to the Service
        $stats = $this->getDailyCustomerStats($user->id);

        return ApiResponse::success($stats, __('Statistics retrieved successfully.'));
    }

    public function getDailyCustomerStats(int $userId)
    {
        $today = \Carbon\Carbon::today();

        return [
            'today_earnings' => \App\Models\Order::where('user_id', $userId)
                ->whereDate('created_at', $today)
                ->where('status', 'completed')
                ->sum('order_amount'),
            'completed_orders_count' => \App\Models\Order::where('user_id', $userId)
                ->whereDate('created_at', $today)
                ->where('status', 'completed')
                ->count(),
        ];
    }

    /**
     * Create a new order (restaurant / branch chosen by the app).
     */
    public function store(StoreOrderRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $order = $this->orderService->createCustomerOrder($user, $request->validated());

        return ApiResponse::success($order, __('Order created successfully.'), 201);
    }

    /**
     * Show a single order belonging to the customer.
     */
    public function show(int $orderId)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $order = $this->orderService->getOrderByCustomerAndId($user->id, $orderId);

        if (! $order) {
            return ApiResponse::error(__('Order not found.'), 404);
        }

        return ApiResponse::success($order, __('Order retrieved successfully.'));
    }

    /**
     * Report a problem with an order (customer app).
     */
    public function reportProblem(ReportOrderProblemRequest $request, int $orderId)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $order = $this->orderService->getOrderByCustomerAndId($user->id, $orderId);

        if (! $order) {
            return ApiResponse::error(__('Order not found.'), 404);
        }

        try {
            $report = $this->orderService->createOrderProblemReport(
                $user,
                $order,
                $request->validated()['description'],
            );
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), 403);
        }

        $report->load('user:id,name,phone');

        return ApiResponse::success($report, __('Problem reported successfully.'), 201);
    }

    /**
     * Cancel a pending or accepted order.
     */
    public function cancel(int $orderId)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $order = $this->orderService->getOrderByCustomerAndId($user->id, $orderId);

        if (! $order) {
            return ApiResponse::error(__('Order not found.'), 404);
        }

        try {
            $order = $this->orderService->cancelOrderForCustomer($user, $order);
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), 403);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return ApiResponse::success($order, __('Order cancelled successfully.'));
    }
}
