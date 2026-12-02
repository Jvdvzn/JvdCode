<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * The assistant holds an API key, so only administrators manage it.
 * Content editors may open the console and run a test message.
 */
class AssistantSettingPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ContentEditor]);
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin]);
    }
}
