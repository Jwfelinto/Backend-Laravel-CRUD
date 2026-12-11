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
    public function create_user_saves_a_hashed_password(): void
    {
        $repository = $this->repositoryReturningSavedUser();

        $user = (new UserService($repository))->createUser(self::DATA);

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

    #[Test]
    public function the_role_is_only_changed_when_is_admin_is_given(): void
    {
        $service = new UserService($this->repositoryReturningSavedUser(times: 3));

        $this->assertFalse($service->createUser(self::DATA)->is_admin);

        $admin = $service->createUser(self::DATA + ['is_admin' => true]);
        $this->assertTrue($admin->is_admin);

        $this->assertTrue($service->updateUser(self::DATA, $admin)->is_admin);
    }

    private function repositoryReturningSavedUser(int $times = 1): UserRepositoryInterface
    {
        return Mockery::mock(UserRepositoryInterface::class, function (MockInterface $mock) use ($times) {
            $mock->shouldReceive('save')
                ->times($times)
                ->andReturnUsing(fn (User $user) => $user);
        });
    }
}
