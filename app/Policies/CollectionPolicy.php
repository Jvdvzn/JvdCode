<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class CollectionPolicy extends AdminPolicy
{
    public function create(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ProductManager]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ProductManager]);
    }
}
