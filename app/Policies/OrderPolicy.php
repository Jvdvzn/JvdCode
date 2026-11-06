<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class OrderPolicy extends AdminPolicy
{
    public function update(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::OrderManager]);
    }

    /**
     * A refund needs the same authority as an update: it moves money, but the
     * gateway call is never implicit in a status change.
     */
    public function refund(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::OrderManager]);
    }

    public function delete(User $user): bool
    {
        return false;
    }
}
