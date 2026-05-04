<?php

namespace App\Repositories;

use App\Models\Client;

class ClientRepository
{
    protected Client $model;

    public function __construct(Client $model)
    {
        $this->model = $model;
    }

    public function paginate(int $perPage = 15)
    {
        return $this->model
            ->withCount(['addresses', 'orders'])
            ->latest()
            ->paginate($perPage);
    }
}
