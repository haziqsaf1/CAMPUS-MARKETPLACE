<?php

namespace App\Policies;

use App\Enums\ListingStatus;
use App\Enums\OfferStatus;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;

class OfferPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // the Orders/Index query scopes rows to the user
    }

    /** Only the two parties of the deal, or an admin. */
    public function view(User $user, Offer $offer): bool
    {
        return $user->isAdmin()
            || $user->id === $offer->buyer_id
            || $user->id === $offer->listing->user_id;
    }

    /**
     * Gate::authorize('create', [Offer::class, $listing])
     * Cannot offer on your own listing or on a listing that is not available.
     */
    public function create(User $user, Listing $listing): bool
    {
        return ! $user->isSuspended()
            && $listing->status === ListingStatus::Available->value
            && $user->id !== $listing->user_id;
    }

    /** Seller drives the workflow (accept / complete). */
    public function update(User $user, Offer $offer): bool
    {
        return ! $user->isSuspended()
            && $user->id === $offer->listing->user_id;
    }

    /** Seller changes the order workflow; either party may cancel it. */
    public function changeStatus(User $user, Offer $offer, OfferStatus $next): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($next === OfferStatus::Cancelled) {
            return $user->id === $offer->buyer_id
                || $user->id === $offer->listing->user_id;
        }

        return $user->id === $offer->listing->user_id;
    }

    /** Buyer or seller may cancel while the order is still open. */
    public function cancel(User $user, Offer $offer): bool
    {
        $open = in_array($offer->status, [Offer::STATUS_PENDING, Offer::STATUS_ACCEPTED], true);

        return $open
            && ($user->id === $offer->buyer_id || $user->id === $offer->listing->user_id);
    }

    public function delete(User $user, Offer $offer): bool
    {
        return $user->isAdmin();
    }

    /** Only the buyer, only once the order is completed, only once. */
    public function review(User $user, Offer $offer): bool
    {
        return ! $user->isSuspended()
            && $user->id === $offer->buyer_id
            && $offer->status === Offer::STATUS_COMPLETED
            && $offer->review()->doesntExist();
    }
}
