<?php

namespace App\Repositories;

use App\Models\User;

class UserRepository
{
    protected $model;

    public function __construct(User $model)
    {
        $this->model = $model;
    }

    public function allByRole(string $role)
    {
        return $this->model->where('role', $role)->get();
    }

    public function paginateByRole(string $role, int $perPage = 15)
    {
        return $this->model->where('role', $role)->paginate($perPage);
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update(User $user, array $data)
    {
        $user->update($data);

        return $user;
    }

    public function delete(User $user)
    {
        return $user->delete();
    }

    public function findByPhone(string $phone): ?User
    {
        return $this->model->where('phone', $phone)->first();
    }

    public function findByEmail(string $email): ?User
    {
        return $this->model->where('email', $email)->first();
    }

    public function paginateByRestaurantAndRole(int $restaurantId, string $role, int $perPage = 15)
    {
        return $this->model
            ->where('role', $role)
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->paginate($perPage);
    }

    public function findByRestaurantAndId(int $restaurantId, int $id): ?User
    {
        return $this->model
            ->where('role', 'branch_employee')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->find($id);
    }
}
