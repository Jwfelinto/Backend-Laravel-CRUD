<?php

namespace App\Repositories;

use App\Models\Tool;
use App\Repositories\Concerns\ResolvesPerPage;
use App\Repositories\Interfaces\ToolRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class ToolRepository implements ToolRepositoryInterface
{
    use ResolvesPerPage;

    public function __construct(private readonly Tool $tools) {}

    public function all(): LengthAwarePaginator
    {

        $query = $this->tools->query();

        return $query->paginate($this->perPage(request('pagination')));
    }
}
