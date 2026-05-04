<?php

namespace App\Repositories;

use App\Models\Restaurant;

class RestaurantRepository
{
    protected $model;

    public function __construct(Restaurant $model)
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

    public function update(Restaurant $restaurant, array $data)
    {
        $restaurant->update($data);

        return $restaurant;
    }

    public function delete(Restaurant $restaurant)
    {
        return $restaurant->delete();
    }

    public function findById(int $id): ?Restaurant
    {
        return $this->model->with('branches', 'orders')->find($id);
    }
}
