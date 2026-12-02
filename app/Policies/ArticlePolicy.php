<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Blog authorship: administrators and content editors write and publish;
 * only a full administrator may delete an article.
 */
class ArticlePolicy extends AdminPolicy
{
    public function create(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ContentEditor]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ContentEditor]);
    }

    public function publish(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin, UserRole::ContentEditor]);
    }
}
