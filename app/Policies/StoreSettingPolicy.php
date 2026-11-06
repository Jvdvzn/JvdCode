<?php

namespace App\Policies;

use App\Models\User;

class StoreSettingPolicy extends AdminPolicy
{
    /** Store-wide settings, including shipping fees: administrators only. */
    public function update(User $user): bool
    {
        return parent::delete($user);
    }
}
