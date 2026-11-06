<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Staff account management.
 *
 * Only a super administrator may create or alter staff accounts, and nobody
 * may grant a role above their own — the guard lives on the model so it holds
 * for every entry point, not just this policy.
 */
class UserPolicy extends AdminPolicy
{
    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, ?User $target = null): bool
    {
        if (! $user->isSuperAdmin()) {
            return false;
        }

        // A super admin cannot demote or deactivate themselves out of the panel.
        if ($target !== null && $target->id === $user->id) {
            return false;
        }

        return true;
    }

    public function updateRole(User $user, UserRole $role): bool
    {
        return $user->canAssignRole($role);
    }

    public function delete(User $user, ?User $target = null): bool
    {
        if (! $user->isSuperAdmin()) {
            return false;
        }

        return $target === null || $target->id !== $user->id;
    }
}
