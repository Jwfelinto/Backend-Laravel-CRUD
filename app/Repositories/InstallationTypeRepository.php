<?php

namespace App\Repositories;

use App\Models\InstallationType;
use App\Repositories\Concerns\ResolvesPerPage;
use App\Repositories\Interfaces\InstallationTypeRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class InstallationTypeRepository implements InstallationTypeRepositoryInterface
{
    use ResolvesPerPage;

    private InstallationType $installationType;

    public function __construct(InstallationType $installationType)
    {
        $this->installationType = $installationType;
    }

    public function all(): LengthAwarePaginator
    {

        $query = $this->installationType->query();

        return $query->paginate($this->perPage(request('pagination')));
    }
}
