<?php

namespace App\Repositories;

use App\Models\Location;
use App\Repositories\Concerns\ResolvesPerPage;
use App\Repositories\Interfaces\LocationRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class LocationRepository implements LocationRepositoryInterface
{
    use ResolvesPerPage;

    private Location $locations;

    public function __construct(Location $locations)
    {
        $this->locations = $locations;
    }

    public function all(): LengthAwarePaginator
    {

        $query = $this->locations->query();

        return $query->paginate($this->perPage(request('pagination')));
    }
}
