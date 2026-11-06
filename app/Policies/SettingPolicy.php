<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Store settings, roles and the audit log: administrators only.
 */
class SettingPolicy extends AdminPolicy
{
    public function update(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin]);
    }

    public function delete(User $user): bool
    {
        return false;
    }
}
