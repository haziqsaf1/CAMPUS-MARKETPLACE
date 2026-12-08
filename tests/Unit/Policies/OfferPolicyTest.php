<?php

use App\Models\Listing;
use App\Models\Offer;
use App\Models\Review;
use App\Models\User;
use App\Policies\OfferPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
 * Haziq owns the full OfferPolicy test suite. These cases cover the
 * review() ability that StoreReviewAction/StoreReviewRequest rely on.
 */
beforeEach(function () {
    $this->policy = new OfferPolicy();
    $this->seller = User::factory()->create(['role' => 'student']);
    $this->buyer = User::factory()->create(['role' => 'student']);
    $this->offer = Offer::factory()->create([
        'listing_id' => Listing::factory()->create(['user_id' => $this->seller->id])->id,
        'buyer_id' => $this->buyer->id,
        'status' => Offer::STATUS_COMPLETED,
    ]);
});

it('allows the buyer to review a completed, unreviewed order', function () {
    expect($this->policy->review($this->buyer, $this->offer))->toBeTrue();
});

it('denies the seller and strangers', function () {
    $stranger = User::factory()->create(['role' => 'student']);

    expect($this->policy->review($this->seller, $this->offer))->toBeFalse()
        ->and($this->policy->review($stranger, $this->offer))->toBeFalse();
});

it('denies review when the order is not completed', function () {
    $this->offer->update(['status' => Offer::STATUS_ACCEPTED]);

    expect($this->policy->review($this->buyer, $this->offer))->toBeFalse();
});

it('denies review once the order has been reviewed', function () {
    Review::query()->create([
        'offer_id' => $this->offer->id,
        'reviewer_id' => $this->buyer->id,
        'seller_id' => $this->seller->id,
        'rating' => 5,
    ]);

    expect($this->policy->review($this->buyer, $this->offer->fresh()))->toBeFalse();
});

it('denies a suspended buyer', function () {
    $this->buyer->forceFill(['is_suspended' => true])->save();

    expect($this->policy->review($this->buyer->fresh(), $this->offer))->toBeFalse();
});
