<?php

namespace App\Services;

use App\Models\Project;
use App\Repositories\Interfaces\ProjectRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class ProjectService
{
    public function __construct(private readonly ProjectRepositoryInterface $projectRepository) {}

    public function getProjects(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->projectRepository->all($filters, $perPage);
    }

    public function createProject(array $data): Project
    {
        $project = new Project($data);

        return $this->projectRepository->save(
            $project,
            $this->formatTools($data['tools'])
        );
    }

    public function updateProject(array $data, Project $project): Project
    {
        $project->fill($data);

        return $this->projectRepository->save(
            $project,
            $this->formatTools($data['tools'])
        );
    }

    public function deleteProject(Project $project): void
    {
        // project_tools rows go with it (ON DELETE CASCADE).
        $project->delete();
    }

    private function formatTools(array $tools): array
    {
        return collect($tools)
            ->mapWithKeys(fn ($tool) => [
                $tool['id'] => [
                    'quantity' => $tool['quantity'],
                ],
            ])
            ->toArray();
    }
}
