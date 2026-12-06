<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Scan;
use App\Models\User;

final class ScanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Scan $scan): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [Role::Admin, Role::Auditor], true);
    }

    public function cancel(User $user, Scan $scan): bool
    {
        return $this->create($user) && in_array($scan->status, ['queued', 'running'], true);
    }
}
