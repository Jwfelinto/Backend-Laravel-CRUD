<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Only admins can list every account.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->is_admin;
    }

    /**
     * Admins can see any account; everyone can see their own.
     */
    public function view(User $actor, User $user): bool
    {
        return $actor->is_admin || $actor->is($user);
    }

    /**
     * Accounts are created by admins only (there is no public sign-up).
     */
    public function create(User $actor): bool
    {
        return $actor->is_admin;
    }

    /**
     * Admins can edit any account; everyone can edit their own profile.
     */
    public function update(User $actor, User $user): bool
    {
        return $actor->is_admin || $actor->is($user);
    }

    /**
     * Admins can delete other accounts, but not their own, so an
     * admin cannot lock themselves (and possibly everyone) out.
     */
    public function delete(User $actor, User $user): bool
    {
        return $actor->is_admin && ! $actor->is($user);
    }

    /**
     * Granting or revoking the admin role follows the same rule as
     * deletion: admins only, and never on their own account.
     */
    public function changeRole(User $actor, User $user): bool
    {
        return $actor->is_admin && ! $actor->is($user);
    }
}
