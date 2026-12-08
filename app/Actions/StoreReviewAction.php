<?php

namespace App\Actions;

use App\Models\Offer;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Single responsibility: persist a buyer's review of a completed order.
 * Business rules live here (not in the controller or Blade view).
 */
class StoreReviewAction
{
    /**
     * @param  array{rating: int|string, comment?: string|null}  $data  already validated
     */
    public function execute(User $reviewer, Offer $offer, array $data): Review
    {
        return DB::transaction(function () use ($reviewer, $offer, $data) {
            $offer->loadMissing('listing');

            if ($offer->buyer_id !== $reviewer->id) {
                throw ValidationException::withMessages([
                    'offer' => 'Only the buyer of this order can leave a review.',
                ]);
            }

            if ($offer->status !== Offer::STATUS_COMPLETED) {
                throw ValidationException::withMessages([
                    'offer' => 'You can only review completed orders.',
                ]);
            }

            if ($offer->review()->exists()) {
                throw ValidationException::withMessages([
                    'offer' => 'This order has already been reviewed.',
                ]);
            }

            $comment = isset($data['comment']) ? trim(strip_tags((string) $data['comment'])) : null;

            return Review::create([
                'offer_id' => $offer->id,
                'reviewer_id' => $reviewer->id,
                'seller_id' => $offer->listing->user_id,
                'rating' => (int) $data['rating'],
                'comment' => $comment === '' ? null : $comment,
            ]);
        });
    }
}
