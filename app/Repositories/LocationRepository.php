<?php

namespace App\Repositories;

use App\Models\Location;
use App\Repositories\Interfaces\LocationRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class LocationRepository implements LocationRepositoryInterface
{
    public function __construct(private readonly Location $locations) {}

    public function all(int $perPage): LengthAwarePaginator
    {

        $query = $this->locations->query();

        return $query->paginate($perPage);
    }
}
