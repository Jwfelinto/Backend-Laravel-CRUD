<?php

namespace App\Repositories;

use App\Models\Location;
use App\Repositories\Concerns\ResolvesPerPage;
use App\Repositories\Interfaces\LocationRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class LocationRepository implements LocationRepositoryInterface
{
    use ResolvesPerPage;

    public function __construct(private readonly Location $locations) {}

    public function all(): LengthAwarePaginator
    {

        $query = $this->locations->query();

        return $query->paginate($this->perPage(request('pagination')));
    }
}
