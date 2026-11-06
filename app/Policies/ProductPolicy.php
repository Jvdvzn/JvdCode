<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class ProductPolicy extends AdminPolicy
{
    public function create(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ProductManager]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ProductManager]);
    }

    /** Stock corrections are a product-manager duty. */
    public function adjustStock(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ProductManager]);
    }

    public function viewCost(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ProductManager]);
    }
}
