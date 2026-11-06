<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class CouponPolicy extends AdminPolicy
{
    public function create(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin]);
    }
}
