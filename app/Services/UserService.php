<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Interfaces\UserRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class UserService
{
    private UserRepositoryInterface $userRepository;

    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function getAll(?array $data): LengthAwarePaginator
    {
        return $this->userRepository->all($data);
    }

    public function createUser(array $data): User
    {
        return $this->userRepository->save(
            $this->fillUser(new User, $data)
        );
    }

    public function updateUser(array $data, User $user): User
    {
        return $this->userRepository->save(
            $this->fillUser($user, $data)
        );
    }

    public function deleteUser(User $user): void
    {
        $user->delete();
    }

    private function fillUser(User $user, array $data): User
    {
        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        // is_admin is not mass-assignable; the request only lets it through
        // when the caller is allowed to change the role.
        if (array_key_exists('is_admin', $data)) {
            $user->forceFill(['is_admin' => (bool) $data['is_admin']]);
        }

        return $user;
    }
}
