<?php

namespace App\Repositories;

use App\Models\Order;

class OrderRepository
{
    protected Order $model;

    public function __construct(Order $model)
    {
        $this->model = $model;
    }

    public function all()
    {
        return $this->model
            ->with(['client', 'restaurant', 'restaurantBranch', 'delivery'])
            ->get();
    }

    public function paginate(int $perPage = 15)
    {
        return $this->paginateByStatus(null, $perPage);
    }

    public function create(array $data): Order
    {
        return $this->model->create($data);
    }

    public function update(Order $order, array $data): Order
    {
        $order->update($data);

        return $order;
    }

    public function delete(Order $order): bool
    {
        return (bool) $order->delete();
    }

    public function findById(int $id): ?Order
    {
        return $this->model
            ->with(['client', 'restaurant', 'restaurantBranch', 'delivery', 'problemReports.user'])
            ->find($id);
    }

    public function pending()
    {
        return $this->model
            ->pending()
            ->with(['client', 'restaurant', 'restaurantBranch', 'delivery'])
            ->get();
    }

    public function accepted()
    {
        return $this->model
            ->accepted()
            ->with(['client', 'restaurant', 'restaurantBranch', 'delivery'])
            ->get();
    }

    public function rejected()
    {
        return $this->model
            ->rejected()
            ->with(['client', 'restaurant', 'restaurantBranch', 'delivery'])
            ->get();
    }

    public function paginateByStatus(array $filters = [], int $perPage = 15)
    {
        return $this->model
            ->when($filters['status'] ?? null, function ($query, $value) {
                return $query->where('status', $value);
            })
            ->when($filters['restaurant_id'] ?? null, function ($query, $value) {
                return $query->where('restaurant_id', $value);
            })
            ->when($filters['restaurant_branch_id'] ?? null, function ($query, $value) {
                return $query->where('restaurant_branch_id', $value);
            })
            ->when($filters['delivery_id'] ?? null, function ($query, $value) {
                return $query->where('delivery_id', $value);
            })
            ->when($filters['date_from'] ?? null, function ($query, $value) {
                return $query->whereDate('created_at', '>=', $value);
            })
            ->when($filters['date_to'] ?? null, function ($query, $value) {
                return $query->whereDate('created_at', '<=', $value);
            })
            ->when($filters['time_from'] ?? null, function ($query, $value) {
                return $query->whereTime('created_at', '>=', $value);
            })
            ->when($filters['time_to'] ?? null, function ($query, $value) {
                return $query->whereTime('created_at', '<=', $value);
            })
            ->with(['client', 'restaurant', 'restaurantBranch', 'delivery'])
            ->latest()
            ->paginate($perPage);
    }

    public function allByFilters(array $filters = [])
    {
        return $this->model
            ->when($filters['status'] ?? null, function ($query, $value) {
                return $query->where('status', $value);
            })
            ->when($filters['restaurant_id'] ?? null, function ($query, $value) {
                return $query->where('restaurant_id', $value);
            })
            ->when($filters['restaurant_branch_id'] ?? null, function ($query, $value) {
                return $query->where('restaurant_branch_id', $value);
            })
            ->when($filters['delivery_id'] ?? null, function ($query, $value) {
                return $query->where('delivery_id', $value);
            })
            ->when($filters['date_from'] ?? null, function ($query, $value) {
                return $query->whereDate('created_at', '>=', $value);
            })
            ->when($filters['date_to'] ?? null, function ($query, $value) {
                return $query->whereDate('created_at', '<=', $value);
            })
            ->when($filters['time_from'] ?? null, function ($query, $value) {
                return $query->whereTime('created_at', '>=', $value);
            })
            ->when($filters['time_to'] ?? null, function ($query, $value) {
                return $query->whereTime('created_at', '<=', $value);
            })
            ->with(['client', 'restaurant', 'restaurantBranch', 'delivery'])
            ->latest()
            ->get();
    }

    public function paginateByRestaurant(int $restaurantId, array $filters = [], int $perPage = 15)
    {
        return $this->model
            ->where('restaurant_id', $restaurantId)
            ->when($filters['status'] ?? null, function ($query, $value) {
                return $query->where('status', $value);
            })
            ->when($filters['restaurant_branch_id'] ?? null, function ($query, $value) {
                return $query->where('restaurant_branch_id', $value);
            })
            ->when($filters['delivery_id'] ?? null, function ($query, $value) {
                return $query->where('delivery_id', $value);
            })
            ->when($filters['date_from'] ?? null, function ($query, $value) {
                return $query->whereDate('created_at', '>=', $value);
            })
            ->when($filters['date_to'] ?? null, function ($query, $value) {
                return $query->whereDate('created_at', '<=', $value);
            })
            ->when($filters['time_from'] ?? null, function ($query, $value) {
                return $query->whereTime('created_at', '>=', $value);
            })
            ->when($filters['time_to'] ?? null, function ($query, $value) {
                return $query->whereTime('created_at', '<=', $value);
            })
            ->with(['client', 'restaurant', 'restaurantBranch', 'delivery'])
            ->latest()
            ->paginate($perPage);
    }

    public function findByRestaurantAndId(int $restaurantId, int $id): ?Order
    {
        return $this->model
            ->where('restaurant_id', $restaurantId)
            ->with(['client', 'restaurant', 'restaurantBranch', 'delivery', 'problemReports.user'])
            ->find($id);
    }

    public function paginateByBranch(int $branchId, ?string $status = null, int $perPage = 15)
    {
        return $this->model
            ->where('restaurant_branch_id', $branchId)
            ->when($status, function ($query, $value) {
                return $query->where('status', $value);
            })
            ->with(['client', 'restaurant', 'restaurantBranch', 'delivery'])
            ->latest()
            ->paginate($perPage);
    }

    public function findByBranchAndId(int $branchId, int $id): ?Order
    {
        return $this->model
            ->where('restaurant_branch_id', $branchId)
            ->with(['client', 'restaurant', 'restaurantBranch', 'delivery', 'problemReports.user'])
            ->find($id);
    }

    /**
     * @param  array{status?: string|null, scope?: string|null, type?: string|null}  $options
     */
    public function paginateByDelivery(int $deliveryId, array $options = [], int $perPage = 15)
    {
        $status = $options['status'] ?? null;
        $scope = $options['scope'] ?? null;
        $type = $options['type'] ?? null;

        if ($type === 'prev') {
            $scope = 'previous';
        }

        $strictDeliveryOnly = ($type === 'upcoming' || $scope === 'upcoming');

        $query = $this->model->newQuery()->with(['client', 'restaurant', 'restaurantBranch']);

        if ($scope === 'previous') {
            $query->where('delivery_id', $deliveryId)
                ->where(function ($w): void {
                    $w->where(function ($q): void {
                        $q->where('payment_type', 'online')
                            ->where('status', 'delivered');
                    })->orWhere(function ($q): void {
                        $q->where('payment_type', 'cash')
                            ->whereIn('status', ['accepted', 'delivered']);
                    });
                });

            if ($status !== null && $status !== '') {
                $query->where('status', $status);
            }
        } elseif ($strictDeliveryOnly) {
            $query->where('delivery_id', $deliveryId);

            if ($status !== null && $status !== '') {
                $query->where('status', $status);
            }
        } elseif ($status === 'pending') {
            $query->where(function ($q) use ($deliveryId): void {
                $q->where('delivery_id', $deliveryId)
                    ->orWhere(function ($q2): void {
                        $q2->whereNull('delivery_id')->where('status', 'pending');
                    });
            })->where('status', 'pending');
        } elseif ($status !== null && $status !== '') {
            $query->where('delivery_id', $deliveryId)->where('status', $status);
        } else {
            $query->where(function ($q) use ($deliveryId): void {
                $q->where('delivery_id', $deliveryId)
                    ->orWhere(function ($q2): void {
                        $q2->whereNull('delivery_id')->where('status', 'pending');
                    });
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function findAccessibleOrderForDelivery(int $deliveryId, int $id): ?Order
    {
        return $this->model
            ->where('id', $id)
            ->where(function ($q) use ($deliveryId): void {
                $q->where('delivery_id', $deliveryId)
                    ->orWhere(function ($q2): void {
                        $q2->whereNull('delivery_id')->where('status', 'pending');
                    });
            })
            ->with(['client', 'restaurant', 'restaurantBranch'])
            ->first();
    }

    public function paginateByDeliveryWithFilters(int $deliveryId, array $filters = [], int $perPage = 15)
    {
        return $this->model
            ->where('delivery_id', $deliveryId)
            ->when($filters['status'] ?? null, function ($query, $value) {
                return $query->where('status', $value);
            })
            ->when($filters['restaurant_id'] ?? null, function ($query, $value) {
                return $query->where('restaurant_id', $value);
            })
            ->when($filters['restaurant_branch_id'] ?? null, function ($query, $value) {
                return $query->where('restaurant_branch_id', $value);
            })
            ->when($filters['date_from'] ?? null, function ($query, $value) {
                return $query->whereDate('created_at', '>=', $value);
            })
            ->when($filters['date_to'] ?? null, function ($query, $value) {
                return $query->whereDate('created_at', '<=', $value);
            })
            ->when($filters['time_from'] ?? null, function ($query, $value) {
                return $query->whereTime('created_at', '>=', $value);
            })
            ->when($filters['time_to'] ?? null, function ($query, $value) {
                return $query->whereTime('created_at', '<=', $value);
            })
            ->with(['client', 'restaurant', 'restaurantBranch'])
            ->latest()
            ->paginate($perPage);
    }

    public function findByDeliveryAndId(int $deliveryId, int $id): ?Order
    {
        return $this->model
            ->where('delivery_id', $deliveryId)
            ->with(['client', 'restaurant', 'restaurantBranch'])
            ->find($id);
    }

    public function paginateByCustomerUser(int $userId, ?string $status = null, int $perPage = 15)
    {
        return $this->model
            ->where('user_id', $userId)
            ->when($status, function ($query, $value) {
                return $query->where('status', $value);
            })
            ->with(['restaurant', 'restaurantBranch', 'delivery'])
            ->latest()
            ->paginate($perPage);
    }

    public function findByCustomerUserAndId(int $userId, int $id): ?Order
    {
        return $this->model
            ->where('user_id', $userId)
            ->with(['restaurant', 'restaurantBranch', 'delivery', 'problemReports.user'])
            ->find($id);
    }
}
