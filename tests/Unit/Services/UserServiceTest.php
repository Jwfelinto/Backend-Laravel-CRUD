<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Services\UserService;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    private const DATA = [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'plain-text-secret',
    ];

    #[Test]
    public function register_user_saves_a_hashed_password(): void
    {
        $repository = $this->repositoryReturningSavedUser();

        $user = (new UserService($repository))->registerUser(self::DATA);

        $this->assertSame('Jane Doe', $user->name);
        $this->assertSame('jane@example.com', $user->email);
        $this->assertNotSame(self::DATA['password'], $user->password);
        $this->assertTrue(Hash::check(self::DATA['password'], $user->password));
    }

    #[Test]
    public function update_user_fills_the_given_model_with_a_hashed_password(): void
    {
        $existing = new User(['name' => 'Old', 'email' => 'old@example.com', 'password' => 'old-secret']);
        $repository = $this->repositoryReturningSavedUser();

        $user = (new UserService($repository))->updateUser(self::DATA, $existing);

        $this->assertSame($existing, $user);
        $this->assertSame('jane@example.com', $user->email);
        $this->assertTrue(Hash::check(self::DATA['password'], $user->password));
    }

    private function repositoryReturningSavedUser(): UserRepositoryInterface
    {
        return Mockery::mock(UserRepositoryInterface::class, function (MockInterface $mock) {
            $mock->shouldReceive('save')
                ->once()
                ->andReturnUsing(fn (User $user) => $user);
        });
    }
}
