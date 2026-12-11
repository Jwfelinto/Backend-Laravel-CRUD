<?php

namespace App\Services;

use App\Exceptions\ClientHasProjectsException;
use App\Models\Client;
use App\Repositories\Interfaces\ClientRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class ClientService
{
    public function __construct(private readonly ClientRepositoryInterface $clientRepository) {}

    public function getAll(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->clientRepository->all($filters, $perPage);
    }

    public function createClient(array $data): Client
    {
        $client = new Client($data);

        return $this->clientRepository->save($client);
    }

    public function updateClient(Client $client, array $data): Client
    {
        $client->fill($data);

        return $this->clientRepository->save($client);
    }

    /**
     * @throws ClientHasProjectsException
     */
    public function deleteClient(Client $client): void
    {
        if ($client->projects()->exists()) {
            throw new ClientHasProjectsException;
        }

        $client->delete();
    }
}
