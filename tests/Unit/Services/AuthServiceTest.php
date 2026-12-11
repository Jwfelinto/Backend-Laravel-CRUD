<?php

namespace Tests\Unit\Services;

use App\Exceptions\InvalidCredentialsException;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct-horse-battery';

    #[Test]
    public function login_issues_a_single_token_with_the_configured_expiry(): void
    {
        $this->freezeSecond();
        config(['sanctum.expiration' => 30]);
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $user->createToken('old');

        $token = (new AuthService)->login($user->email, self::PASSWORD);

        $this->assertTrue($token->accessToken->tokenable->is($user));
        $this->assertEquals(now()->addMinutes(30), $token->accessToken->expires_at);
        $this->assertSame(1, $user->tokens()->count());
    }

    #[Test]
    public function login_rejects_a_wrong_password_or_unknown_email(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);

        foreach ([[$user->email, 'wrong-password'], ['nobody@example.com', self::PASSWORD]] as [$email, $password]) {
            try {
                (new AuthService)->login($email, $password);
                $this->fail('Expected InvalidCredentialsException.');
            } catch (InvalidCredentialsException $e) {
                $this->assertSame('Invalid credentials.', $e->getMessage());
            }
        }

        $this->assertSame(0, $user->tokens()->count());
    }

    #[Test]
    public function logout_revokes_only_the_current_token(): void
    {
        $user = User::factory()->create();
        $user->createToken('other-device');
        $current = $user->createToken('this-device')->accessToken;
        $user->withAccessToken($current);

        (new AuthService)->logout($user);

        $this->assertModelMissing($current);
        $this->assertSame(1, $user->tokens()->count());
    }

    #[Test]
    public function logout_ignores_transient_tokens(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        (new AuthService)->logout($user);

        $this->assertSame(0, $user->tokens()->count());
    }
}
