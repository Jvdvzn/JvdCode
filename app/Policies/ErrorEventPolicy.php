<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Technical errors can reveal paths, queries and credentials, so the
 * monitoring section is limited to full administrators — product managers,
 * order managers and content editors cannot open it even though they are
 * staff.
 */
class ErrorEventPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin]);
    }

    /** CSV export contains the same technical detail as the detail page. */
    public function export(User $user): bool
    {
        return $this->allows($user, [UserRole::Admin]);
    }
}
