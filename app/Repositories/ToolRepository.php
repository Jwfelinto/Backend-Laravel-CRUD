<?php

namespace App\Repositories;

use App\Models\Tool;
use App\Repositories\Interfaces\ToolRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class ToolRepository implements ToolRepositoryInterface
{
    public function __construct(private readonly Tool $tools) {}

    public function all(int $perPage): LengthAwarePaginator
    {

        $query = $this->tools->query();

        return $query->paginate($perPage);
    }
}
