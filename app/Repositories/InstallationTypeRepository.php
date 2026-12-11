<?php

namespace App\Repositories;

use App\Models\InstallationType;
use App\Repositories\Interfaces\InstallationTypeRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class InstallationTypeRepository implements InstallationTypeRepositoryInterface
{
    public function __construct(private readonly InstallationType $installationType) {}

    public function all(int $perPage): LengthAwarePaginator
    {

        $query = $this->installationType->query();

        return $query->paginate($perPage);
    }
}
