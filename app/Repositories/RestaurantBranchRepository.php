<?php

namespace App\Repositories;

use App\Models\RestaurantBranch;

class RestaurantBranchRepository
{
    protected $model;

    public function __construct(RestaurantBranch $model)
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

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update(RestaurantBranch $restaurantBranch, array $data)
    {
        $restaurantBranch->update($data);

        return $restaurantBranch;
    }

    public function delete(RestaurantBranch $restaurantBranch)
    {
        return $restaurantBranch->delete();
    }

    public function findById(int $id): ?RestaurantBranch
    {
        return $this->model->with('restaurant', 'orders')->find($id);
    }
}
