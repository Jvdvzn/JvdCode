<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * SEO metadata is marketing content: administrators and content editors may
 * change it, everyone else on staff may only read the report.
 */
class SeoEntryPolicy extends AdminPolicy
{
    public function create(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ContentEditor]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ContentEditor]);
    }
}
