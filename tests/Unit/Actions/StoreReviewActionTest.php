<?php

use App\Actions\StoreReviewAction;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->action = new StoreReviewAction();
    $this->seller = User::factory()->create(['role' => 'student']);
    $this->buyer = User::factory()->create(['role' => 'student']);
    $this->listing = Listing::factory()->create(['user_id' => $this->seller->id]);
    $this->offer = Offer::factory()->create([
        'listing_id' => $this->listing->id,
        'buyer_id' => $this->buyer->id,
        'status' => Offer::STATUS_COMPLETED,
    ]);
});

it('creates a review linked to the offer, buyer and the listing seller', function () {
    $review = $this->action->execute($this->buyer, $this->offer, ['rating' => '4', 'comment' => 'Good']);

    expect($review)->toBeInstanceOf(Review::class)
        ->and($review->rating)->toBe(4)
        ->and($review->reviewer_id)->toBe($this->buyer->id)
        ->and($review->seller_id)->toBe($this->seller->id)
        ->and($review->offer_id)->toBe($this->offer->id);
});

it('stores an empty comment as null', function () {
    $review = $this->action->execute($this->buyer, $this->offer, ['rating' => 5, 'comment' => '   ']);

    expect($review->comment)->toBeNull();
});

it('rejects a reviewer who is not the buyer', function () {
    $this->action->execute($this->seller, $this->offer, ['rating' => 5]);
})->throws(ValidationException::class);

it('rejects reviews on orders that are not completed', function (string $status) {
    $this->offer->update(['status' => $status]);

    $this->action->execute($this->buyer, $this->offer, ['rating' => 5]);
})->throws(ValidationException::class)->with([
    Offer::STATUS_PENDING,
    Offer::STATUS_ACCEPTED,
    Offer::STATUS_CANCELLED,
]);

it('rejects a duplicate review', function () {
    $this->action->execute($this->buyer, $this->offer, ['rating' => 5]);

    $this->action->execute($this->buyer, $this->offer->fresh(), ['rating' => 3]);
})->throws(ValidationException::class);
