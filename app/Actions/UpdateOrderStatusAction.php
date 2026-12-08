<?php

namespace App\Actions;

use App\Enums\ListingStatus;
use App\Enums\OfferStatus;
use App\Models\Listing;
use App\Models\Offer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves an offer through pending -> accepted -> completed (or cancelled) and keeps
 * the listing status in step. WHO may do this is decided by OfferPolicy::changeStatus();
 * this class only enforces WHAT is allowed.
 */
class UpdateOrderStatusAction
{
    /** @throws ValidationException when the transition is not allowed. */
    public function execute(Offer $offer, OfferStatus $next): Offer
    {
        return DB::transaction(function () use ($offer, $next): Offer {
            $offer = Offer::query()->lockForUpdate()->findOrFail($offer->getKey());
            $listing = Listing::query()->lockForUpdate()->findOrFail($offer->listing_id);

            $current = OfferStatus::resolve($offer->status);

            if (! $current->canTransitionTo($next)) {
                $this->fail("An order that is {$current->value} cannot be changed to {$next->value}.");
            }

            if ($next === OfferStatus::Accepted
                && ListingStatus::resolve($listing->status) !== ListingStatus::Available) {
                $this->fail('This listing is no longer available.');
            }

            $offer->update(['status' => $next->value]);

            switch ($next) {
                case OfferStatus::Accepted:
                    $listing->update(['status' => ListingStatus::Reserved->value]);
                    break;

                case OfferStatus::Completed:
                    $listing->update(['status' => ListingStatus::Sold->value]);

                    // The item is gone: close every other offer still waiting on it.
                    Offer::query()
                        ->where('listing_id', $listing->getKey())
                        ->whereKeyNot($offer->getKey())
                        ->where('status', OfferStatus::Pending->value)
                        ->update(['status' => OfferStatus::Cancelled->value]);
                    break;

                case OfferStatus::Cancelled:
                    // Cancelling an accepted order frees the reserved item again.
                    if ($current === OfferStatus::Accepted) {
                        $listing->update(['status' => ListingStatus::Available->value]);
                    }
                    break;

                case OfferStatus::Pending:
                    break;
            }

            return $offer->refresh();
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }
}
