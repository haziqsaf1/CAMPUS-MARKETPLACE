<?php

namespace App\Actions;

use App\Enums\ListingStatus;
use App\Enums\OfferStatus;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitOfferAction
{
    /**
     * Create a pending offer from $buyer on $listing.
     *
     * @param  array{offered_price: int|float|string, note?: ?string}  $data  Already validated via StoreOfferRequest::offerRules().
     *
     * @throws ValidationException when a business rule blocks the offer.
     */
    public function execute(User $buyer, Listing $listing, array $data): Offer
    {
        return DB::transaction(function () use ($buyer, $listing, $data): Offer {
            // Lock the row so a double click or two simultaneous buyers cannot race past the checks below.
            $listing = Listing::query()->lockForUpdate()->findOrFail($listing->getKey());

            if ((int) $listing->user_id === (int) $buyer->getKey()) {
                $this->fail('You cannot make an offer on your own listing.');
            }

            if (ListingStatus::resolve($listing->status) !== ListingStatus::Available) {
                $this->fail('This listing is no longer available.');
            }

            $alreadyOffered = Offer::query()
                ->where('listing_id', $listing->getKey())
                ->where('buyer_id', $buyer->getKey())
                ->whereIn('status', [OfferStatus::Pending->value, OfferStatus::Accepted->value])
                ->exists();

            if ($alreadyOffered) {
                $this->fail('You already have an active offer on this listing.');
            }

            return Offer::create([
                'listing_id' => $listing->getKey(),
                'buyer_id' => $buyer->getKey(),
                'offered_price' => $data['offered_price'],
                'note' => $this->cleanNote($data['note'] ?? null),
                'status' => OfferStatus::Pending->value,
            ]);
        });
    }

    /** Defence in depth: validation already trims, but the action must stay safe if called elsewhere. */
    private function cleanNote(?string $note): ?string
    {
        if ($note === null) {
            return null;
        }

        $note = trim(strip_tags($note));

        return $note === '' ? null : $note;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['offered_price' => $message]);
    }
}
