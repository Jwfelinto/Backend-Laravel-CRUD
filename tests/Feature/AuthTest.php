<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct-horse-battery';

    #[Test]
    public function can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);

        $this->postJson(route('login'), ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertStatus(200)
            ->assertJsonStructure(['access_token', 'user' => ['id', 'name', 'email']])
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonMissingPath('user.password');

        $this->assertSame(1, $user->tokens()->count());
    }

    #[Test]
    public function cannot_log_in_with_a_wrong_password(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Invalid credentials.']);

        $this->assertSame(0, $user->tokens()->count());
    }

    #[Test]
    public function cannot_log_in_with_an_unknown_email(): void
    {
        $this->postJson(route('login'), ['email' => 'nobody@example.com', 'password' => self::PASSWORD])
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Invalid credentials.']);
    }

    #[Test]
    public function login_requires_a_valid_email_and_a_password(): void
    {
        $this->postJson(route('login'), ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    #[Test]
    public function logging_in_again_revokes_previous_tokens(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $credentials = ['email' => $user->email, 'password' => self::PASSWORD];

        $first = $this->postJson(route('login'), $credentials)->json('access_token');
        $this->postJson(route('login'), $credentials)->assertStatus(200);

        $this->assertSame(1, $user->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($first)->getJson(route('project.index'))->assertStatus(401);
    }

    #[Test]
    public function logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $token = $this->postJson(route('login'), ['email' => $user->email, 'password' => self::PASSWORD])
            ->json('access_token');

        $this->withToken($token)->postJson(route('logout'))
            ->assertStatus(200)
            ->assertExactJson(['message' => 'Logged out successfully']);

        $this->assertSame(0, $user->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson(route('project.index'))->assertStatus(401);
    }

    #[Test]
    public function protected_routes_reject_requests_without_a_valid_token(): void
    {
        $this->getJson(route('project.index'))
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Unauthenticated.']);

        $this->withToken('1|not-a-real-token')->getJson(route('project.index'))
            ->assertStatus(401);
    }

    #[Test]
    public function login_is_throttled_after_five_attempts_per_email_and_ip(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson(route('login'), ['email' => $user->email, 'password' => 'wrong-password'])
                ->assertStatus(401);
        }

        $this->postJson(route('login'), ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertStatus(429)
            ->assertHeader('Retry-After');

        $this->postJson(route('login'), ['email' => 'someone-else@example.com', 'password' => 'whatever'])
            ->assertStatus(401);

        $this->travel(61)->seconds();

        $this->postJson(route('login'), ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertStatus(200);
    }

    #[Test]
    public function api_requests_are_rate_limited_per_user(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson(route('project.index'))
            ->assertStatus(200)
            ->assertHeader('X-RateLimit-Limit', 60)
            ->assertHeader('X-RateLimit-Remaining', 59);

        for ($request = 2; $request <= 60; $request++) {
            $this->withToken($token)->getJson(route('project.index'))->assertStatus(200);
        }

        $this->withToken($token)->getJson(route('project.index'))->assertStatus(429);

        $other = User::factory()->create()->createToken('test')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson(route('project.index'))->assertStatus(200);
    }

    #[Test]
    public function login_reports_when_the_token_expires(): void
    {
        $this->freezeSecond();
        config(['sanctum.expiration' => 90]);
        $user = User::factory()->create(['password' => self::PASSWORD]);

        $this->postJson(route('login'), ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertStatus(200)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_at', now()->addMinutes(90)->toIso8601String());

        $this->assertEquals(now()->addMinutes(90), $user->tokens()->first()->expires_at);
    }

    #[Test]
    public function tokens_stop_working_once_they_expire(): void
    {
        config(['sanctum.expiration' => 60]);
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $token = $this->postJson(route('login'), ['email' => $user->email, 'password' => self::PASSWORD])
            ->json('access_token');

        $this->travel(59)->minutes();
        $this->withToken($token)->getJson(route('project.index'))->assertStatus(200);

        $this->travel(2)->minutes();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson(route('project.index'))->assertStatus(401);
    }

    #[Test]
    public function tokens_never_expire_when_expiration_is_disabled(): void
    {
        config(['sanctum.expiration' => null]);
        $user = User::factory()->create(['password' => self::PASSWORD]);

        $response = $this->postJson(route('login'), ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertStatus(200)
            ->assertJsonPath('expires_at', null);

        $this->travel(1)->years();
        $this->withToken($response->json('access_token'))->getJson(route('project.index'))->assertStatus(200);
    }
}
