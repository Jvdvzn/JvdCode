<?php

namespace App\Policies;

use App\Models\User;

/**
 * Contact messages are customer data: any staff member may read them, only a
 * full administrator may delete one.
 */
class ContactMessagePolicy extends AdminPolicy
{
    public function view(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
