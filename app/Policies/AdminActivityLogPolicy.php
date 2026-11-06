<?php

namespace App\Policies;

use App\Models\User;

class AdminActivityLogPolicy extends AdminPolicy
{
    /** The audit trail is read-only by design. */
    public function update(User $user): bool
    {
        return false;
    }

    public function delete(User $user): bool
    {
        return false;
    }
}
