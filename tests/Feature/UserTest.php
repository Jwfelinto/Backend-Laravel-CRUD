<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function can_create_a_user()
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('@77SolarEnergy'),
        ];

        $response = $this->postJson(route('register'), $userData);

        $response->assertStatus(201)
            ->assertJsonFragment(['name' => 'John Doe', 'email' => 'john@example.com']);

        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);
    }

    #[Test]
    public function can_list_users()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        User::factory()->count(5)->create();

        $response = $this->getJson(route('user.index'));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name'],
                ],
            ]);
    }

    #[Test]
    public function can_filter_users_by_name_and_email()
    {
        Sanctum::actingAs(User::factory()->create(['name' => 'Alice', 'email' => 'alice@example.com']));
        User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com']);

        $this->getJson(route('user.index', ['name' => 'Ali']))
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Alice');

        $this->getJson(route('user.index', ['email' => 'bob@']))
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bob');
    }

    #[Test]
    public function can_show_a_user()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $user = User::factory()->create();

        $response = $this->getJson(route('user.show', $user->id));

        $response->assertStatus(200)
            ->assertJsonFragment(['id' => $user->id, 'name' => $user->name, 'email' => $user->email]);
    }

    #[Test]
    public function can_update_a_user()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $updateData = [
            'name' => 'John Updated',
            'email' => 'johnupdated@example.com',
            'password' => Hash::make('@77SolarEnergy'),
        ];

        $response = $this->putJson(route('user.update', $user->id), $updateData);

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => 'John Updated', 'email' => 'johnupdated@example.com']);

        $this->assertDatabaseHas('users', ['email' => 'johnupdated@example.com']);
    }

    #[Test]
    public function cannot_update_a_user_with_email_of_another_user()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $other = User::factory()->create();

        $this->putJson(route('user.update', $user->id), [
            'name' => 'John Updated',
            'email' => $other->email,
            'password' => '@77SolarEnergy',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    #[Test]
    public function can_update_a_user_keeping_its_own_email()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson(route('user.update', $user->id), [
            'name' => 'John Updated',
            'email' => $user->email,
            'password' => '@77SolarEnergy',
        ])->assertStatus(200);
    }

    #[Test]
    public function can_delete_a_user()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->deleteJson(route('user.destroy', $user->id));

        $response->assertStatus(204);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    #[Test]
    public function can_authenticate_with_sanctum()
    {
        $user = User::factory()->create([
            'email' => 'jane@example.com',
            'password' => Hash::make('password123'),
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/projetos');

        $response->assertStatus(200);
    }

    #[Test]
    public function cannot_register_without_required_fields(): void
    {
        $this->postJson(route('register'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    #[Test]
    public function cannot_register_with_a_taken_email_or_a_short_password(): void
    {
        $existing = User::factory()->create();

        $this->postJson(route('register'), [
            'name' => 'John Doe',
            'email' => $existing->email,
            'password' => 'short',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 1);
    }

    #[Test]
    public function registration_never_returns_the_password(): void
    {
        $this->postJson(route('register'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'a-long-enough-password',
        ])
            ->assertStatus(201)
            ->assertJsonMissingPath('data.password');
    }
}
