<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\InstallationType;
use App\Models\Location;
use App\Models\Project;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    #[Test]
    public function can_create_a_project(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $client = Client::factory()->create();
        $location = Location::factory()->create();
        $installationType = InstallationType::factory()->create();
        $tool = Tool::factory()->create();

        $data = [
            'client_id' => $client->id,
            'location_id' => $location->id,
            'installation_type_id' => $installationType->id,
            'tools' => [
                [
                    'id' => $tool->id,
                    'quantity' => 3,
                ],
            ],
        ];

        $response = $this->post('/api/projetos', $data);
        $response->assertStatus(201);

        $this->assertDatabaseHas('projects', [
            'client_id' => $data['client_id'],
            'location_id' => $data['location_id'],
            'installation_type_id' => $data['installation_type_id'],
        ]);

        $this->assertDatabaseHas('project_tools', [
            'project_id' => Project::latest()->first()->id,
            'tool_id' => $tool->id,
            'quantity' => 3,
        ]);
    }

    #[Test]
    public function can_show_a_project(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->withTools()->create();

        $response = $this->get("/api/projetos/{$project->id}");
        $response->assertStatus(200);

    }

    #[Test]
    public function can_update_a_project(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->create();
        $tool = Tool::factory()->create();

        $data = [
            'client_id' => $project->client_id,
            'location_id' => $project->location_id,
            'installation_type_id' => $project->installation_type_id,
            'tools' => [
                [
                    'id' => $tool->id,
                    'quantity' => 6,
                ],
            ],
        ];

        $response = $this->put("/api/projetos/{$project->id}", $data);
        $response->assertStatus(200);

        $this->assertDatabaseHas('projects', [
            'client_id' => $data['client_id'],
            'location_id' => $data['location_id'],
            'installation_type_id' => $data['installation_type_id'],
        ]);

        $this->assertDatabaseHas('project_tools', [
            'project_id' => $project->id,
            'tool_id' => $tool->id,
            'quantity' => 6,
        ]);
    }

    #[Test]
    public function can_delete_a_project(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->create();
        $project->tools()->attach(Tool::factory()->create(), ['quantity' => 3]);

        $response = $this->delete("/api/projetos/{$project->id}");

        $response->assertNoContent();
        $this->assertDatabaseMissing('project_tools', ['project_id' => $project->id]);
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    #[Test]
    public function can_filter_projects_by_client_location_and_installation_type(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $expected = Project::factory()->create();
        Project::factory()->create();

        $filters = [
            'client' => $expected->client_id,
            'location' => $expected->location_id,
            'installation_type' => $expected->installation_type_id,
        ];

        foreach ($filters as $filter => $value) {
            $this->getJson("/api/projetos?{$filter}={$value}")
                ->assertStatus(200)
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $expected->id);
        }
    }

    #[Test]
    public function can_filter_projects_by_creation_date(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $expected = Project::factory()->create(['created_at' => '2024-09-10 10:00:00']);
        Project::factory()->create(['created_at' => '2024-09-20 10:00:00']);

        $this->getJson('/api/projetos?date=2024-09-10')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $expected->id);
    }

    #[Test]
    public function project_has_a_client(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
        ]);

        $project = $project->load('client');

        $this->assertNotNull($project->client);
        $this->assertEquals($client->id, $project->client_id);
        $this->assertEquals($client->name, $project->client->name);
    }

    #[Test]
    public function project_has_a_location(): void
    {
        $location = Location::factory()->create();
        $project = Project::factory()->create([
            'location_id' => $location->id,
        ]);

        $project = $project->load('location');

        $this->assertNotNull($project->location);
        $this->assertEquals($location->id, $project->location_id);
        $this->assertEquals($location->name, $project->location->name);
    }

    #[Test]
    public function project_has_an_installation_type(): void
    {
        $installationType = InstallationType::factory()->create();
        $project = Project::factory()->create([
            'installation_type_id' => $installationType->id,
        ]);

        $project = $project->load('installationType');

        $this->assertNotNull($project->installationType);
        $this->assertEquals($installationType->id, $project->installation_type_id);
        $this->assertEquals($installationType->name, $project->installationType->name);
    }

    #[Test]
    public function cannot_create_a_project_without_required_fields(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/projetos', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['client_id', 'location_id', 'installation_type_id', 'tools']);

        $this->assertDatabaseCount('projects', 0);
    }

    #[Test]
    public function cannot_create_a_project_referencing_records_that_do_not_exist(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/projetos', [
            'client_id' => 999,
            'location_id' => 999,
            'installation_type_id' => 999,
            'tools' => [['id' => 999, 'quantity' => 1]],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['client_id', 'location_id', 'installation_type_id', 'tools.0.id']);

        $this->assertDatabaseCount('projects', 0);
    }

    #[Test]
    public function cannot_create_a_project_with_invalid_tool_quantities(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $project = Project::factory()->make();
        $tool = Tool::factory()->create();

        $this->postJson('/api/projetos', [
            'client_id' => $project->client_id,
            'location_id' => $project->location_id,
            'installation_type_id' => $project->installation_type_id,
            'tools' => [
                ['id' => $tool->id, 'quantity' => 0],
                ['id' => $tool->id],
            ],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['tools.0.quantity', 'tools.1.quantity']);

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('project_tools', 0);
    }
}
