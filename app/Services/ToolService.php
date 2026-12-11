<?php

namespace App\Services;

use App\Repositories\Interfaces\ToolRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class ToolService
{
    public function __construct(private readonly ToolRepositoryInterface $toolRepository) {}

    public function getAll(int $perPage): LengthAwarePaginator
    {
        return $this->toolRepository->all($perPage);
    }
}
