<?php

namespace App\Services;

use App\Repositories\Interfaces\LocationRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class LocationService
{
    public function __construct(private readonly LocationRepositoryInterface $locationRepository) {}

    public function getAll(int $perPage): LengthAwarePaginator
    {
        return $this->locationRepository->all($perPage);
    }
}
