<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class ProductReviewPolicy extends AdminPolicy
{
    /** Moderation is a content duty; the customer who wrote it cannot approve it. */
    public function update(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ContentEditor]);
    }
}
