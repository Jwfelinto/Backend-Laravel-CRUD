<?php

namespace App\Repositories;

use App\Models\Project;
use App\Repositories\Interfaces\ProjectRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProjectRepository implements ProjectRepositoryInterface
{
    public function __construct(private readonly Project $projects) {}

    public function all(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->projects->with(['client', 'location', 'tools', 'installationType']);
        $result = $this->applyFilters($query, $filters);

        return $result->latest()->paginate($perPage);
    }

    public function save(Project $project, array $tools): Project
    {
        // The project row and its tools are one unit: if the sync fails,
        // the insert or update of the project is rolled back too.
        DB::transaction(function () use ($project, $tools) {
            $project->save();
            $project->tools()->sync($tools);
        });

        $project->load('client', 'location', 'installationType', 'tools');

        return $project;
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        $this->filterClient($query, $filters);
        $this->filterLocation($query, $filters);
        $this->filterInstallationsType($query, $filters);
        $this->filterTools($query, $filters);
        $this->filterDate($query, $filters);
        $this->filterBetweenDate($query, $filters);

        return $query;
    }

    private function filterDate(Builder $query, array $filters): void
    {
        $query->when($filters['date'] ?? null, function (Builder $query, $date) {
            $query->whereDate('created_at', $date);
        });
    }

    private function filterBetweenDate(Builder $query, array $filters): void
    {
        $query
            ->when(! empty($filters['start_date']), function (Builder $query) use ($filters) {
                $query->whereDate('created_at', '>=', $filters['start_date']);
            })
            ->when(! empty($filters['end_date']), function (Builder $query) use ($filters) {
                $query->whereDate('created_at', '<=', $filters['end_date']);
            });
    }

    private function filterTools(Builder $query, array $filters): void
    {
        $query->when(! empty($filters['tools']), function (Builder $query) use ($filters) {
            $toolsIds = explode(',', $filters['tools']);

            $query->whereHas('tools', function (Builder $toolsQuery) use ($toolsIds) {
                $toolsQuery->whereIn('tools.id', $toolsIds);
            });
        });
    }

    private function filterLocation(Builder $query, array $filters): void
    {
        $query->when($filters['location'] ?? null, function (Builder $query, $locationId) {
            $query->where('location_id', $locationId);
        });
    }

    private function filterClient(Builder $query, array $filters): void
    {
        $query->when($filters['client'] ?? null, function (Builder $query, $clientId) {
            $query->where('client_id', $clientId);
        });
    }

    private function filterInstallationsType(Builder $query, array $filters): void
    {
        $query->when($filters['installation_type'] ?? null, function (Builder $query, $installationTypeId) {
            $query->where('installation_type_id', $installationTypeId);
        });
    }
}
