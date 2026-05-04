<?php

namespace App\Services;

use App\Repositories\ClientRepository;

class ClientService
{
    protected ClientRepository $clientRepository;

    public function __construct(ClientRepository $clientRepository)
    {
        $this->clientRepository = $clientRepository;
    }

    public function getPaginatedClients(int $perPage = 15)
    {
        return $this->clientRepository->paginate($perPage);
    }
}
