<?php

namespace Tests\Unit\Policies;

use App\Models\User;
use App\Policies\UserPolicy;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    private UserPolicy $policy;

    private User $admin;

    private User $member;

    private User $otherMember;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new UserPolicy;
        $this->admin = $this->user(id: 1, isAdmin: true);
        $this->member = $this->user(id: 2, isAdmin: false);
        $this->otherMember = $this->user(id: 3, isAdmin: false);
    }

    #[Test]
    public function only_admins_can_list_and_create_users(): void
    {
        $this->assertTrue($this->policy->viewAny($this->admin));
        $this->assertTrue($this->policy->create($this->admin));

        $this->assertFalse($this->policy->viewAny($this->member));
        $this->assertFalse($this->policy->create($this->member));
    }

    #[Test]
    public function users_can_view_and_update_themselves_and_admins_anyone(): void
    {
        foreach (['view', 'update'] as $ability) {
            $this->assertTrue($this->policy->{$ability}($this->member, $this->member), $ability);
            $this->assertFalse($this->policy->{$ability}($this->member, $this->otherMember), $ability);
            $this->assertFalse($this->policy->{$ability}($this->member, $this->admin), $ability);
            $this->assertTrue($this->policy->{$ability}($this->admin, $this->member), $ability);
            $this->assertTrue($this->policy->{$ability}($this->admin, $this->admin), $ability);
        }
    }

    #[Test]
    public function only_admins_can_delete_or_change_the_role_of_other_users(): void
    {
        foreach (['delete', 'changeRole'] as $ability) {
            $this->assertTrue($this->policy->{$ability}($this->admin, $this->member), $ability);
            $this->assertFalse($this->policy->{$ability}($this->admin, $this->admin), $ability);
            $this->assertFalse($this->policy->{$ability}($this->member, $this->member), $ability);
            $this->assertFalse($this->policy->{$ability}($this->member, $this->otherMember), $ability);
            $this->assertFalse($this->policy->{$ability}($this->member, $this->admin), $ability);
        }
    }

    private function user(int $id, bool $isAdmin): User
    {
        $user = new User;
        $user->forceFill(['id' => $id, 'is_admin' => $isAdmin]);
        $user->exists = true;

        return $user;
    }
}
