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
    public function admin_can_create_a_user()
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('@77SolarEnergy'),
        ];

        $response = $this->postJson(route('user.store'), $userData);

        $response->assertStatus(201)
            ->assertJsonFragment(['name' => 'John Doe', 'email' => 'john@example.com']);

        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);
    }

    #[Test]
    public function admin_can_list_users()
    {
        $user = User::factory()->admin()->create();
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
        Sanctum::actingAs(User::factory()->admin()->create(['name' => 'Alice', 'email' => 'alice@example.com']));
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
    public function admin_can_show_any_user()
    {
        $user = User::factory()->admin()->create();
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
    public function admin_can_delete_another_user()
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $user = User::factory()->create();

        $response = $this->deleteJson(route('user.destroy', $user->id));

        $response->assertNoContent();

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
    public function cannot_create_a_user_without_required_fields(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('user.store'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 1);
    }

    #[Test]
    public function cannot_create_a_user_with_a_taken_email_or_a_short_password(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $existing = User::factory()->create();

        $this->postJson(route('user.store'), [
            'name' => 'John Doe',
            'email' => $existing->email,
            'password' => 'short',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 2);
    }

    #[Test]
    public function creating_a_user_never_returns_the_password(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('user.store'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'a-long-enough-password',
        ])
            ->assertStatus(201)
            ->assertJsonMissingPath('data.password');
    }

    #[Test]
    public function regular_users_cannot_create_users(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson(route('user.store'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'a-long-enough-password',
        ])->assertStatus(403);

        $this->assertDatabaseMissing('users', ['email' => 'john@example.com']);
    }

    #[Test]
    public function public_sign_up_is_no_longer_available(): void
    {
        $payload = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'a-long-enough-password',
        ];

        $this->postJson('/api/cadastro', $payload)->assertStatus(404);
        $this->postJson(route('user.store'), $payload)->assertStatus(401);

        $this->assertDatabaseCount('users', 0);
    }

    #[Test]
    public function regular_users_cannot_list_users(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson(route('user.index'))->assertStatus(403);
    }

    #[Test]
    public function regular_users_can_only_view_their_own_account(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson(route('user.show', $user->id))->assertStatus(200);
        $this->getJson(route('user.show', $other->id))->assertStatus(403);
    }

    #[Test]
    public function regular_users_cannot_update_other_accounts(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $other = User::factory()->create(['name' => 'Original']);

        $this->putJson(route('user.update', $other->id), [
            'name' => 'Hijacked',
            'email' => 'hijacked@example.com',
            'password' => 'a-long-enough-password',
        ])->assertStatus(403);

        $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => 'Original']);
    }

    #[Test]
    public function admin_can_update_another_user(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $other = User::factory()->create();

        $this->putJson(route('user.update', $other->id), [
            'name' => 'Renamed',
            'email' => $other->email,
            'password' => 'a-long-enough-password',
        ])->assertStatus(200);

        $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => 'Renamed']);
    }

    #[Test]
    public function regular_users_cannot_delete_any_account(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        $this->deleteJson(route('user.destroy', $other->id))->assertStatus(403);
        $this->deleteJson(route('user.destroy', $user->id))->assertStatus(403);

        $this->assertDatabaseCount('users', 2);
    }

    #[Test]
    public function admins_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->deleteJson(route('user.destroy', $admin->id))->assertStatus(403);

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    #[Test]
    public function new_users_are_regular_users_unless_an_admin_says_otherwise(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('user.store'), [
            'name' => 'Member',
            'email' => 'member@example.com',
            'password' => 'a-long-enough-password',
        ])->assertStatus(201)->assertJsonPath('data.is_admin', false);

        $this->postJson(route('user.store'), [
            'name' => 'Second Admin',
            'email' => 'admin2@example.com',
            'password' => 'a-long-enough-password',
            'is_admin' => true,
        ])->assertStatus(201)->assertJsonPath('data.is_admin', true);

        $this->assertDatabaseHas('users', ['email' => 'member@example.com', 'is_admin' => false]);
        $this->assertDatabaseHas('users', ['email' => 'admin2@example.com', 'is_admin' => true]);
    }

    #[Test]
    public function admin_can_promote_and_demote_other_users(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $member = User::factory()->create();

        $payload = ['name' => $member->name, 'email' => $member->email, 'password' => 'a-long-enough-password'];

        $this->putJson(route('user.update', $member->id), $payload + ['is_admin' => true])
            ->assertStatus(200)
            ->assertJsonPath('data.is_admin', true);
        $this->assertTrue($member->fresh()->is_admin);

        $this->putJson(route('user.update', $member->id), $payload + ['is_admin' => false])
            ->assertStatus(200)
            ->assertJsonPath('data.is_admin', false);
        $this->assertFalse($member->fresh()->is_admin);
    }

    #[Test]
    public function users_cannot_change_their_own_role(): void
    {
        $member = User::factory()->create();
        Sanctum::actingAs($member);

        $this->putJson(route('user.update', $member->id), [
            'name' => $member->name,
            'email' => $member->email,
            'password' => 'a-long-enough-password',
            'is_admin' => true,
        ])->assertStatus(422)->assertJsonValidationErrors(['is_admin']);
        $this->assertFalse($member->fresh()->is_admin);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->putJson(route('user.update', $admin->id), [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => 'a-long-enough-password',
            'is_admin' => false,
        ])->assertStatus(422)->assertJsonValidationErrors(['is_admin']);
        $this->assertTrue($admin->fresh()->is_admin);
    }

    #[Test]
    public function updating_a_profile_without_is_admin_keeps_the_current_role(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->putJson(route('user.update', $admin->id), [
            'name' => 'Renamed Admin',
            'email' => $admin->email,
            'password' => 'a-long-enough-password',
        ])->assertStatus(200)->assertJsonPath('data.is_admin', true);
    }

    #[Test]
    public function deleting_a_user_revokes_their_tokens(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $user = User::factory()->create();
        $user->createToken('phone');
        $user->createToken('laptop');

        $this->deleteJson(route('user.destroy', $user->id))->assertNoContent();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
        ]);
    }
}
