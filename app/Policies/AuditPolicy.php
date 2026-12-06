<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Audit;
use App\Models\User;

final class AuditPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Audit $audit): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [Role::Admin, Role::Auditor], true);
    }

    public function update(User $user, Audit $audit): bool
    {
        return in_array($user->role, [Role::Admin, Role::Auditor], true);
    }
}
