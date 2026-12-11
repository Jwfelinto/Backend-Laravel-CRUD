<?php

namespace Tests\Feature\Repositories;

use App\Models\Client;
use App\Models\InstallationType;
use App\Models\Location;
use App\Models\Project;
use App\Models\Tool;
use App\Repositories\ProjectRepository;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProjectRepositoryTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_project_is_not_saved_when_its_tools_cannot_be_attached(): void
    {
        $project = $this->newProject();
        $missingToolId = 999_999;

        try {
            app(ProjectRepository::class)->save($project, [$missingToolId => ['quantity' => 1]]);
            $this->fail('Expected the tool foreign key to be violated.');
        } catch (QueryException) {
            // expected
        }

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('project_tools', 0);
    }

    #[Test]
    public function an_update_is_rolled_back_when_its_tools_cannot_be_attached(): void
    {
        $tool = Tool::factory()->create();
        $project = app(ProjectRepository::class)->save($this->newProject(), [$tool->id => ['quantity' => 2]]);
        $originalClient = $project->client_id;

        $project->client_id = Client::factory()->create()->id;

        try {
            app(ProjectRepository::class)->save($project, [999_999 => ['quantity' => 1]]);
            $this->fail('Expected the tool foreign key to be violated.');
        } catch (QueryException) {
            // expected
        }

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'client_id' => $originalClient]);
        $this->assertDatabaseHas('project_tools', ['project_id' => $project->id, 'tool_id' => $tool->id, 'quantity' => 2]);
    }

    private function newProject(): Project
    {
        return new Project([
            'client_id' => Client::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'installation_type_id' => InstallationType::factory()->create()->id,
        ]);
    }
}
