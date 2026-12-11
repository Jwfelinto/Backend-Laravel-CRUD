<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Interfaces\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class UserRepository implements UserRepositoryInterface
{
    public function __construct(private readonly User $users) {}

    public function all(array $filters, int $perPage): LengthAwarePaginator
    {

        $query = $this->users->query();

        $this->applyFilters($query, $filters);

        return $query->orderBy('name')->paginate($perPage);
    }

    public function save(User $user): User
    {
        $user->save();

        return $user;
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        $this->filterName($query, $filters);
        $this->filterEmail($query, $filters);
    }

    private function filterName(Builder $query, array $filters): void
    {
        $query->when($filters['name'] ?? null, function (Builder $query, $name) {
            $query->where('name', 'like', '%'.$name.'%');
        });
    }

    private function filterEmail(Builder $query, array $filters): void
    {
        $query->when($filters['email'] ?? null, function (Builder $query, $email) {
            $query->where('email', 'like', '%'.$email.'%');
        });
    }
}
