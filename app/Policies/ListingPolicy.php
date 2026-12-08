<?php

namespace App\Policies;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    /** Anyone (even guests) may browse. `?User` lets Gate evaluate guests. */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Listing $listing): bool
    {
        $publiclyVisible = $listing->status === ListingStatus::Available->value
            && ! $listing->seller?->isSuspended();

        if ($publiclyVisible) {
            return true;
        }

        return $user !== null && ($user->isAdmin() || $user->id === $listing->user_id);
    }

    public function create(User $user): bool
    {
        return ! $user->isSuspended();
    }

    public function update(User $user, Listing $listing): bool
    {
        return ! $user->isSuspended()
            && ($user->isAdmin() || $user->id === $listing->user_id);
    }

    public function delete(User $user, Listing $listing): bool
    {
        return $this->update($user, $listing);
    }

    public function restore(User $user, Listing $listing): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Listing $listing): bool
    {
        return $user->isAdmin();
    }
}
