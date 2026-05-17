<?php

namespace App\Http\Controllers\Api\Delivery;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Delivery\UpdateOrderStatusRequest;
use App\Services\DeliveryService;
use App\Services\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected DeliveryService $deliveryService,
    ) {}

    /**
     * List orders assigned to the authenticated delivery driver.
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $delivery = $this->deliveryService->getDeliveryForUser($user->id);

        abort_if(! $delivery, 404);

        $status = $request->query('status');
        $scope = $request->query('scope');
        $type = $request->query('type');

        $orders = $this->orderService->getPaginatedOrdersByDelivery(
            $delivery->id,
            is_string($status) ? $status : null,
            20,
            is_string($scope) ? $scope : null,
            is_string($type) ? $type : null,
        );

        return ApiResponse::success($orders, __('Orders retrieved successfully.'));
    }

    /**
     * Get daily order statistics for the delivery driver.
     */
    public function statistics(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $delivery = $this->deliveryService->getDeliveryForUser($user->id);

        abort_if(! $delivery, 404);

        $stats = $this->orderService->getOrderStatisticsForDelivery($delivery->id);

        return ApiResponse::success($stats, __('Statistics retrieved successfully.'));
    }

    /**
     * Show a single order assigned to the delivery driver.
     */
    public function show(Request $request, int $orderId)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $delivery = $this->deliveryService->getDeliveryForUser($user->id);

        abort_if(! $delivery, 404);

        $order = $this->orderService->getOrderAccessibleToDelivery($delivery->id, $orderId);

        abort_if(! $order, 404);

        return ApiResponse::success($order, __('Order retrieved successfully.'));
    }

    /**
     * Update the status of an order by the assigned delivery driver.
     */
    public function updateStatus(UpdateOrderStatusRequest $request, int $orderId)
    {
        $data = $request->validated();

        /** @var \App\Models\User $user */
        $user = $request->user();

        $delivery = $this->deliveryService->getDeliveryForUser($user->id);

        abort_if(! $delivery, 404);

        $order = $this->orderService->getOrderAccessibleToDelivery($delivery->id, $orderId);

        abort_if(! $order, 404);

        try {
            $order = $this->orderService->updateOrderStatusForDelivery(
                $order,
                $data['status'],
                $delivery->id,
                (bool) ($data['cash_payment_confirmed'] ?? false),
            );
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 422);
        }

        return ApiResponse::success($order, __('Order status updated successfully'));
    }
}
