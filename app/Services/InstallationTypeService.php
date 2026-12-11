<?php

namespace App\Services;

use App\Repositories\Interfaces\InstallationTypeRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class InstallationTypeService
{
    public function __construct(private readonly InstallationTypeRepositoryInterface $installationRepository) {}

    public function getAll(int $perPage): LengthAwarePaginator
    {
        return $this->installationRepository->all($perPage);
    }
}
