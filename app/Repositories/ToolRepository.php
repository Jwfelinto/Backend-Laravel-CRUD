<?php

namespace App\Repositories;

use App\Models\Tool;
use App\Repositories\Concerns\ResolvesPerPage;
use App\Repositories\Interfaces\ToolRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class ToolRepository implements ToolRepositoryInterface
{
    use ResolvesPerPage;

    private Tool $tools;

    public function __construct(Tool $tools)
    {
        $this->tools = $tools;
    }

    public function all(): LengthAwarePaginator
    {

        $query = $this->tools->query();

        return $query->paginate($this->perPage(request('pagination')));
    }
}
