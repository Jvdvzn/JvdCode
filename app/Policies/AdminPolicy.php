<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Shared role gate for admin policies.
 *
 * The staff middleware already keeps customers out of /admin; these policies
 * decide which staff member may perform which write, so a content editor
 * cannot delete products or an order manager cannot rewrite prices.
 */
abstract class AdminPolicy
{
    /**
     * @param  array<int, UserRole>  $allowed
     */
    protected function allows(User $user, array $allowed): bool
    {
        if (! $user->is_active || $user->role === null) {
            return false;
        }

        // A super administrator implicitly holds every permission.
        return $user->role === UserRole::SuperAdmin || in_array($user->role, $allowed, true);
    }

    /** Everyone on staff may look at the admin listing. */
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function view(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    /** Destructive and configuration actions stay with full administrators. */
    public function delete(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin]);
    }
}
