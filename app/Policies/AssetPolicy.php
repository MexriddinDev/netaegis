<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Asset;
use App\Models\User;

final class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Asset $asset): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Asset $asset): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Asset $asset): bool
    {
        return $this->canManage($user);
    }

    private function canManage(User $user): bool
    {
        return in_array($user->role, [Role::Admin, Role::Auditor], true);
    }
}
