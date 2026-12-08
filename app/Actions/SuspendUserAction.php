<?php

namespace App\Actions;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Single responsibility: suspend or restore one user account.
 * Authorization is the caller's job (AdminPolicy::suspend); the action keeps
 * its own invariants so it is safe even if called from somewhere else.
 */
class SuspendUserAction
{
    public function execute(User $admin, User $target, ?string $reason = null): User
    {
        $this->guard($admin, $target);

        if ($target->isSuspended()) {
            throw new DomainException('This account is already suspended.');
        }

        return DB::transaction(function () use ($target, $reason) {
            $target->forceFill([
                'is_suspended' => true,
                'suspended_at' => now(),
                'suspension_reason' => $reason !== null && trim($reason) !== ''
                    ? Str::limit(trim(strip_tags($reason)), 255, '')
                    : null,
            ])->save();

            // Kick the user out immediately when sessions are stored in the DB.
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $target->id)
                    ->delete();
            }

            return $target->refresh();
        });
    }

    public function restore(User $admin, User $target): User
    {
        $this->guard($admin, $target);

        if (! $target->isSuspended()) {
            throw new DomainException('This account is not suspended.');
        }

        $target->forceFill([
            'is_suspended' => false,
            'suspended_at' => null,
            'suspension_reason' => null,
        ])->save();

        return $target->refresh();
    }

    private function guard(User $admin, User $target): void
    {
        if (! $admin->isAdmin()) {
            throw new DomainException('Only administrators can change account status.');
        }

        if ($admin->is($target)) {
            throw new DomainException('You cannot suspend your own account.');
        }

        if ($target->isAdmin()) {
            throw new DomainException('Administrator accounts cannot be suspended.');
        }
    }
}
