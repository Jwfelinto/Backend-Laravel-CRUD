<?php

namespace App\Services;

use App\Exceptions\InvalidCredentialsException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    /**
     * Issue a new token for the user, revoking the ones issued before.
     *
     * @throws InvalidCredentialsException
     */
    public function login(string $email, string $password): NewAccessToken
    {
        $user = User::whereEmail($email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new InvalidCredentialsException;
        }

        $user->tokens()->delete();

        $minutes = config('sanctum.expiration');

        return $user->createToken('auth', ['*'], $minutes ? now()->addMinutes($minutes) : null);
    }

    /**
     * Revoke the token used for the current request.
     */
    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }
}
