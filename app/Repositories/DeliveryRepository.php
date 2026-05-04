<?php

namespace App\Repositories;

use App\Models\Delivery;

class DeliveryRepository
{
    protected Delivery $model;

    public function __construct(Delivery $model)
    {
        $this->model = $model;
    }

    public function all()
    {
        return $this->model->all();
    }

    public function paginate(int $perPage = 15)
    {
        return $this->model->paginate($perPage);
    }

    public function create(array $data): Delivery
    {
        return $this->model->create($data);
    }

    public function update(Delivery $delivery, array $data): Delivery
    {
        $delivery->update($data);

        return $delivery;
    }

    public function delete(Delivery $delivery): bool
    {
        return (bool) $delivery->delete();
    }

    public function findById(int $id): ?Delivery
    {
        return $this->model->with('user', 'orders')->find($id);
    }

    public function findByUserId(int $userId): ?Delivery
    {
        return $this->model->where('user_id', $userId)->first();
    }

    public function findByUserIdWithActiveOrdersCount(int $userId): ?Delivery
    {
        return $this->model
            ->where('user_id', $userId)
            ->withCount(['orders as active_orders_count' => function ($query): void {
                $query->whereIn('status', ['pending', 'accepted']);
            }])
            ->first();
    }

    public function active()
    {
        return $this->model->active()->get();
    }

    public function online()
    {
        return $this->model->online()->get();
    }
}
