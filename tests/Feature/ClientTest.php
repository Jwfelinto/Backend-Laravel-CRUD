<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ClientTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic unit test example.
     */
    #[Test]
    public function can_create_a_client()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $data = [
            'name' => 'João Batista',
            'email' => 'joaobatista@example.com',
            'phone' => '12345678985',
            'cpf_cnpj' => '12345678901',
        ];
        $response = $this->post('/api/clientes', $data);
        $response->assertStatus(201);
        $this->assertDatabaseHas('clients', $data);

    }

    /**
     * @return void
     */
    #[Test]
    public function can_list_clients()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $client = Client::factory()->create();

        $response = $this->get('/api/clientes');
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id' => $client->id,
            'name' => $client->name,
        ]);
    }

    /**
     * @return void
     */
    #[Test]
    public function can_update_a_client()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $client = Client::factory()->create();

        $data = [
            'name' => 'Jane Doe',
            'email' => 'jane.doe@example.com',
            'phone' => '0987654321',
            'cpf_cnpj' => '10987654321',
        ];

        $response = $this->put("/api/clientes/{$client->id}", $data);
        $response->assertStatus(200);
        $this->assertDatabaseHas('clients', $data);
    }

    /**
     * @return void
     */
    #[Test]
    public function can_update_a_client_keeping_its_own_email_and_cpf_cnpj()
    {
        Sanctum::actingAs(User::factory()->create());

        $client = Client::factory()->create();

        $data = [
            'name' => 'Jane Doe',
            'email' => $client->email,
            'phone' => '0987654321',
            'cpf_cnpj' => $client->cpf_cnpj,
        ];

        $this->putJson("/api/clientes/{$client->id}", $data)->assertStatus(200);
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => 'Jane Doe']);
    }

    /**
     * @return void
     */
    #[Test]
    public function cannot_update_a_client_with_email_or_cpf_cnpj_of_another_client()
    {
        Sanctum::actingAs(User::factory()->create());

        $other = Client::factory()->create();
        $client = Client::factory()->create();

        $data = [
            'name' => 'Jane Doe',
            'email' => $other->email,
            'phone' => '0987654321',
            'cpf_cnpj' => $other->cpf_cnpj,
        ];

        $this->putJson("/api/clientes/{$client->id}", $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'cpf_cnpj']);
    }

    /**
     * @return void
     */
    #[Test]
    public function can_delete_a_client()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $client = Client::factory()->create();

        $response = $this->delete("/api/clientes/{$client->id}");
        $response->assertStatus(204);
        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
    }

    /**
     * @return void
     */
    #[Test]
    public function cannot_delete_a_client_that_has_projects()
    {
        Sanctum::actingAs(User::factory()->create());

        $project = Project::factory()->create();

        $this->deleteJson("/api/clientes/{$project->client_id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Client cannot be deleted because it has projects.');

        $this->assertDatabaseHas('clients', ['id' => $project->client_id]);
    }

    /**
     * @return void
     */
    #[Test]
    public function returns_json_not_found_without_accept_header()
    {
        Sanctum::actingAs(User::factory()->create());

        $this->get('/api/clientes/999')
            ->assertStatus(404)
            ->assertHeader('Content-Type', 'application/json');
    }

    #[Test]
    public function cannot_create_a_client_without_required_fields(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/clientes', [])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Validation error')
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'cpf_cnpj']);

        $this->assertDatabaseCount('clients', 0);
    }

    #[Test]
    public function cannot_create_a_client_with_invalid_or_duplicate_data(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $existing = Client::factory()->create();

        $this->postJson('/api/clientes', [
            'name' => str_repeat('a', 256),
            'email' => $existing->email,
            'phone' => str_repeat('9', 21),
            'cpf_cnpj' => $existing->cpf_cnpj,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'cpf_cnpj']);

        $this->postJson('/api/clientes', [
            'name' => 'Jane Doe',
            'email' => 'not-an-email',
            'phone' => '0987654321',
            'cpf_cnpj' => '10987654321',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('clients', 1);
    }
}
