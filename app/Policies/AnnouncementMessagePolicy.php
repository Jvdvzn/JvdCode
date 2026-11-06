<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class AnnouncementMessagePolicy extends AdminPolicy
{
    public function update(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ContentEditor]);
    }
}
