<?php

namespace App\Policies;

use App\Models\User;

/**
 * Admin-only abilities. Registered against the User model in
 * AppServiceProvider::boot():
 *
 *     Gate::policy(User::class, AdminPolicy::class);
 *
 * Usage:
 *     $this->authorize('viewDashboard', User::class);
 *     $this->authorize('manageCategories', User::class);
 *     $this->authorize('suspend', $targetUser);
 */
class AdminPolicy
{
    public function viewDashboard(User $user): bool
    {
        return $user->isAdmin() && ! $user->isSuspended();
    }

    public function manageCategories(User $user): bool
    {
        return $user->isAdmin() && ! $user->isSuspended();
    }

    /** Suspend or restore $target. Admins cannot act on themselves or other admins. */
    public function suspend(User $admin, User $target): bool
    {
        return $admin->isAdmin()
            && ! $admin->isSuspended()
            && ! $admin->is($target)
            && ! $target->isAdmin();
    }
}
