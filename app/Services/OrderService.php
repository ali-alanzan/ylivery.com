<?php

namespace App\Services;

use App\Events\DeliveryOrderCreated;
use App\Events\DeliveryOrderLeftPool;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderProblemReport;
use App\Models\User;
use App\Repositories\OrderRepository;
use App\Support\SafeBroadcast;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OrderService
{
    protected OrderRepository $orderRepository;

    protected NotificationService $notificationService;

    public function __construct(OrderRepository $orderRepository, NotificationService $notificationService)
    {
        $this->orderRepository = $orderRepository;
        $this->notificationService = $notificationService;
    }

    public function getPaginatedOrders(array $filters = [], int $perPage = 15)
    {
        return $this->orderRepository->paginateByStatus($filters, $perPage);
    }

    public function getAllOrdersForExport(array $filters = [])
    {
        return $this->orderRepository->allByFilters($filters);
    }

    public function getPaginatedOrdersByRestaurant(int $restaurantId, array $filters = [], int $perPage = 15)
    {
        return $this->orderRepository->paginateByRestaurant($restaurantId, $filters, $perPage);
    }

    public function getOrderById(int $id): ?Order
    {
        return $this->orderRepository->findById($id);
    }

    public function getOrderByRestaurantAndId(int $restaurantId, int $id): ?Order
    {
        return $this->orderRepository->findByRestaurantAndId($restaurantId, $id);
    }

    public function getPaginatedOrdersByBranch(int $branchId, ?string $status = null, int $perPage = 15)
    {
        return $this->orderRepository->paginateByBranch($branchId, $status, $perPage);
    }

    public function getOrderByBranchAndId(int $branchId, int $id): ?Order
    {
        return $this->orderRepository->findByBranchAndId($branchId, $id);
    }

    /**
     * @param  ?string  $scope  previous|upcoming|null
     * @param  ?string  $type  prev (maps to previous), upcoming (legacy: only assigned orders)
     */
    public function getPaginatedOrdersByDelivery(
        int $deliveryId,
        ?string $status = null,
        int $perPage = 15,
        ?string $scope = null,
        ?string $type = null,
    ) {
        return $this->orderRepository->paginateByDelivery($deliveryId, [
            'status' => $status,
            'scope' => $scope,
            'type' => $type,
        ], $perPage);
    }

    public function getOrderByDeliveryAndId(int $deliveryId, int $id): ?Order
    {
        return $this->orderRepository->findByDeliveryAndId($deliveryId, $id);
    }

    public function getOrderAccessibleToDelivery(int $deliveryId, int $id): ?Order
    {
        return $this->orderRepository->findAccessibleOrderForDelivery($deliveryId, $id);
    }

    public function getPaginatedOrdersByCustomer(int $userId, ?string $status = null, int $perPage = 15, mixed $scope = null)
    {
        return $this->orderRepository->paginateByCustomerUser($userId, $status, $perPage);
    }

    public function getOrderByCustomerAndId(int $userId, int $id): ?Order
    {
        return $this->orderRepository->findByCustomerUserAndId($userId, $id);
    }

    /**
     * Store a problem report from the customer app for one of their orders.
     */
    public function createOrderProblemReport(User $user, Order $order, string $description): OrderProblemReport
    {
        if ((int) $order->user_id !== (int) $user->id) {
            throw new \InvalidArgumentException(__('This order does not belong to you.'));
        }

        return OrderProblemReport::query()->create([
            'order_id' => $order->id,
            'user_id' => $user->id,
            'description' => $description,
        ]);
    }

    /**
     * Create an order from the mobile customer app (linked to the authenticated user).
     */
    public function createCustomerOrder(User $user, array $data): Order
    {
        $payload = [
            'client_phone' => $user->phone ?? '',
            'client_name' => $data['client_name'] ?? $user->name,
            'delivery_address' => $data['delivery_address'] ?? null,
            'delivery_latitude' => $data['delivery_latitude'] ?? null,
            'delivery_longitude' => $data['delivery_longitude'] ?? null,
            'restaurant_id' => $data['restaurant_id'],
            'restaurant_branch_id' => $data['restaurant_branch_id'],
            'delivery_id' => null,
            'status' => 'pending',
            'payment_type' => $data['payment_type'] ?? 'cash',
            'order_amount' => $data['order_amount'] ?? null,
            'user_id' => $user->id,
        ];

        return $this->createOrder($payload);
    }

    /**
     * Cancel an order from the customer app (only pending or accepted).
     */
    public function cancelOrderForCustomer(User $user, Order $order): Order
    {
        if ($order->user_id !== $user->id) {
            throw new \InvalidArgumentException(__('This order does not belong to you.'));
        }

        if (! in_array($order->status, ['pending', 'accepted'], true)) {
            throw new \RuntimeException(__('This order cannot be cancelled.'));
        }

        $wasInPool = $order->isInDeliveryPublicPool();

        $oldStatus = $order->status;
        $order->status = 'cancelled';
        $order->save();

        $freshOrder = $this->orderRepository->findById($order->id) ?? $order;
        $this->notificationService->notifyOrderStatusUpdated($freshOrder, $oldStatus, 'cancelled');

        if ($wasInPool) {
            $this->broadcastOrderLeftDeliveryPool($freshOrder, 'cancelled');
        }

        return $freshOrder;
    }

    public function getPaginatedOrdersByDeliveryWithFilters(int $deliveryId, array $filters = [], int $perPage = 15)
    {
        return $this->orderRepository->paginateByDeliveryWithFilters($deliveryId, $filters, $perPage);
    }

    /**
     * Create an order, optionally creating a new client and address.
     *
     * Admin can either:
     * - select an existing client, or
     * - create a new client by sending client data in the same request.
     */
    public function createOrder(array $data): Order
    {
        $order = DB::transaction(function () use ($data) {
            $orderData = [
                'order_serial_number' => 'ORD-'.str_pad((string) ($data['order_serial_number'] ?? (string) (Order::max('id') + 1)), 8, '0', STR_PAD_LEFT),
                'client_phone' => $data['client_phone'],
                'client_name' => $data['client_name'] ?? null,
                'delivery_address' => $data['delivery_address'] ?? null,
                'delivery_latitude' => $data['delivery_latitude'] ?? null,
                'delivery_longitude' => $data['delivery_longitude'] ?? null,
                'restaurant_id' => $data['restaurant_id'],
                'restaurant_branch_id' => $data['restaurant_branch_id'],
                'delivery_id' => $data['delivery_id'] ?? null,
                'status' => $data['status'] ?? 'pending',
                'payment_type' => $data['payment_type'] ?? 'cash',
                'order_amount' => $data['order_amount'] ?? null,
                'user_id' => $data['user_id'] ?? null,
            ];

            return $this->orderRepository->create($orderData);
        });

        // Notify relevant users about the new order
        $freshOrder = $this->orderRepository->findById($order->id) ?? $order;
        $this->notificationService->notifyNewOrder($freshOrder);
        SafeBroadcast::safeDispatch(new DeliveryOrderCreated($freshOrder));

        return $freshOrder;
    }

    public function updateOrder(Order $order, array $data): Order
    {
        $wasInPool = $order->isInDeliveryPublicPool();

        $oldStatus = $order->status;

        $payload = [
            'client_phone' => $data['client_phone'],
            'client_name' => $data['client_name'] ?? null,
            'delivery_address' => $data['delivery_address'] ?? null,
            'delivery_latitude' => $data['delivery_latitude'] ?? null,
            'delivery_longitude' => $data['delivery_longitude'] ?? null,
            'restaurant_id' => $data['restaurant_id'],
            'restaurant_branch_id' => $data['restaurant_branch_id'],
            'delivery_id' => $data['delivery_id'] ?? null,
            'status' => $data['status'] ?? $order->status,
            'payment_type' => $data['payment_type'] ?? $order->payment_type,
            'order_amount' => $data['order_amount'] ?? $order->order_amount,
        ];

        $updatedOrder = $this->orderRepository->update($order, $payload);

        if ($oldStatus !== $updatedOrder->status) {
            $freshOrder = $this->orderRepository->findById($updatedOrder->id) ?? $updatedOrder;
            $this->notificationService->notifyOrderStatusUpdated($freshOrder, $oldStatus, $updatedOrder->status);
        }

        if ($wasInPool && ! $updatedOrder->isInDeliveryPublicPool()) {
            $freshForBroadcast = $this->orderRepository->findById($updatedOrder->id) ?? $updatedOrder;
            $this->broadcastOrderLeftDeliveryPool($freshForBroadcast, $this->inferDeliveryPoolRemovalReason($freshForBroadcast));

            if ($freshForBroadcast->status === 'pending' && $freshForBroadcast->delivery_id !== null) {
                SafeBroadcast::safeDispatch(new DeliveryOrderCreated($freshForBroadcast));
            }
        }

        return $updatedOrder;
    }

    public function deleteOrder(Order $order): bool
    {
        $wasInPool = $order->isInDeliveryPublicPool();

        if ($wasInPool) {
            $this->broadcastOrderLeftDeliveryPool($order, 'deleted');
        }

        return $this->orderRepository->delete($order);
    }

    /**
     * Update only the status of an order for a delivery driver.
     *
     * @param  bool  $cashPaymentConfirmed  When true (cash orders only), marks full cash received — no amount or proof upload.
     */
    public function updateOrderStatusForDelivery(
        Order $order,
        string $status,
        int $actingDeliveryId,
        bool $cashPaymentConfirmed = false,
    ): Order {
        $wasInPool = $order->isInDeliveryPublicPool();

        $oldStatus = $order->status;

        if (in_array($order->status, ['delivered', 'cancelled'], true)) {
            throw new \RuntimeException(__('This order is already completed and cannot be updated.'));
        }

        if ($cashPaymentConfirmed && $order->payment_type !== 'cash') {
            throw new \RuntimeException(__('Cash payment confirmation is only for cash orders.'));
        }

        if ($cashPaymentConfirmed && ! in_array($status, ['accepted', 'delivered'], true)) {
            throw new \RuntimeException(__('Cash payment can only be confirmed together with an accepted or delivered status.'));
        }

        DB::transaction(function () use ($order, $status, $oldStatus, $actingDeliveryId, $cashPaymentConfirmed): void {
            if ($order->delivery_id !== null && (int) $order->delivery_id !== $actingDeliveryId) {
                throw new \RuntimeException(__('This order is assigned to another driver.'));
            }

            if ($order->delivery_id === null && $order->status === 'pending') {
                if ($status === 'accepted') {
                    $order->delivery_id = $actingDeliveryId;
                } elseif (! in_array($status, ['rejected', 'cancelled'], true)) {
                    throw new \RuntimeException(__('You must accept this order before updating it to this status.'));
                }
            }

            $order->status = $status;

            if ($cashPaymentConfirmed) {
                $order->cash_received_confirmed_at = now();
            }

            $order->save();

            if ($oldStatus !== 'delivered' && $status === 'delivered') {
                $order->refresh();
                $delivery = $order->delivery;

                if ($delivery) {
                    $fee = $delivery->delivery_fee_per_order ?? 0;

                    if ($fee > 0) {
                        $delivery->wallet_balance = ($delivery->wallet_balance ?? 0) + $fee;
                        $delivery->save();
                    }
                }
            }
        });

        $freshOrder = $this->orderRepository->findById($order->id) ?? $order;
        $this->notificationService->notifyOrderStatusUpdated($freshOrder, $oldStatus, $status);

        if ($wasInPool && ! $freshOrder->isInDeliveryPublicPool()) {
            $this->broadcastOrderLeftDeliveryPool($freshOrder, $status);
        }

        return $freshOrder;
    }

    private function broadcastOrderLeftDeliveryPool(Order $order, string $reason): void
    {
        SafeBroadcast::safeDispatch(new DeliveryOrderLeftPool($order, $reason));
    }

    private function inferDeliveryPoolRemovalReason(Order $order): string
    {
        if ($order->status === 'cancelled') {
            return 'cancelled';
        }

        if ($order->delivery_id !== null) {
            return 'assigned';
        }

        return $order->status;
    }

    /**
     * @return array{orders_today_count: int, active_orders_count: int}
     */
    public function getOrderStatisticsForCustomer(int $userId): array
    {
        $today = Carbon::today();

        $baseQuery = Order::query()->where('user_id', $userId);

        return [
            'orders_today_count' => (clone $baseQuery)
                ->whereDate('created_at', $today)
                ->count(),
            'active_orders_count' => (clone $baseQuery)
                ->whereIn('status', ['pending', 'accepted'])
                ->count(),
        ];
    }

    /**
     * @return array{orders_today_count: int, active_orders_count: int, today_earnings: float}
     */
    public function getOrderStatisticsForDelivery(Delivery $delivery): array
    {
        $today = Carbon::today();
        $feePerOrder = (float) ($delivery->delivery_fee_per_order ?? 0);

        $baseQuery = Order::query()->where('delivery_id', $delivery->id);

        $deliveredTodayCount = (clone $baseQuery)
            ->where('status', 'delivered')
            ->whereDate('updated_at', $today)
            ->count();

        return [
            'orders_today_count' => (clone $baseQuery)
                ->whereDate('created_at', $today)
                ->count(),
            'active_orders_count' => (clone $baseQuery)
                ->whereIn('status', ['pending', 'accepted'])
                ->count(),
            'today_earnings' => round($deliveredTodayCount * $feePerOrder, 2),
        ];
    }

    /**
     * Calculate distance between two points in kilometers using the Haversine formula.
     */
    protected function calculateDistanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        // Earth radius in kilometers
        $earthRadius = 6371;

        // Convert degrees to radians
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return round($earthRadius * $angle, 2);
    }
}
