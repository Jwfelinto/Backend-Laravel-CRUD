<?php

namespace Tests\Unit\Services;

use App\Models\Project;
use App\Repositories\Interfaces\ProjectRepositoryInterface;
use App\Services\ProjectService;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProjectServiceTest extends TestCase
{
    private const DATA = [
        'client_id' => 1,
        'location_id' => 2,
        'installation_type_id' => 3,
        'tools' => [
            ['id' => 7, 'quantity' => 4],
            ['id' => 9, 'quantity' => 1],
        ],
    ];

    private const EXPECTED_TOOLS = [
        7 => ['quantity' => 4],
        9 => ['quantity' => 1],
    ];

    #[Test]
    public function create_project_fills_the_model_and_keys_tools_by_id(): void
    {
        $repository = Mockery::mock(ProjectRepositoryInterface::class, function (MockInterface $mock) {
            $mock->shouldReceive('save')
                ->once()
                ->withArgs(fn (Project $project, array $tools) => $project->client_id === 1
                    && $project->location_id === 2
                    && $project->installation_type_id === 3
                    && $tools === self::EXPECTED_TOOLS)
                ->andReturnUsing(fn (Project $project) => $project);
        });

        $project = (new ProjectService($repository))->createProject(self::DATA);

        $this->assertFalse($project->exists);
        $this->assertSame(1, $project->client_id);
    }

    #[Test]
    public function update_project_fills_the_given_model_and_keys_tools_by_id(): void
    {
        $existing = new Project(['client_id' => 99, 'location_id' => 99, 'installation_type_id' => 99]);

        $repository = Mockery::mock(ProjectRepositoryInterface::class, function (MockInterface $mock) use ($existing) {
            $mock->shouldReceive('save')
                ->once()
                ->withArgs(fn (Project $project, array $tools) => $project === $existing
                    && $tools === self::EXPECTED_TOOLS)
                ->andReturnUsing(fn (Project $project) => $project);
        });

        $project = (new ProjectService($repository))->updateProject(self::DATA, $existing);

        $this->assertSame(1, $project->client_id);
        $this->assertSame(2, $project->location_id);
        $this->assertSame(3, $project->installation_type_id);
    }
}
