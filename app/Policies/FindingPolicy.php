<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Finding;
use App\Models\User;

final class FindingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Finding $finding): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [Role::Admin, Role::Auditor], true);
    }

    public function update(User $user, Finding $finding): bool
    {
        return $this->create($user) || ($user->role === Role::Engineer && $finding->assignee_id === $user->id);
    }

    public function comment(User $user, Finding $finding): bool
    {
        return $this->update($user, $finding);
    }
}
