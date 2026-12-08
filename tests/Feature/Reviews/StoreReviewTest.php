<?php

use App\Models\Listing;
use App\Models\Offer;
use App\Models\Review;
use App\Models\User;

/** Builds a seller, a buyer and an offer in the given status. */
function reviewScenario(string $status = Offer::STATUS_COMPLETED): array
{
    $seller = User::factory()->create(['role' => 'student']);
    $buyer = User::factory()->create(['role' => 'student']);
    $listing = Listing::factory()->create(['user_id' => $seller->id]);
    $offer = Offer::factory()->create([
        'listing_id' => $listing->id,
        'buyer_id' => $buyer->id,
        'status' => $status,
    ]);

    return [$seller, $buyer, $offer];
}

it('lets the buyer review a completed order', function () {
    [$seller, $buyer, $offer] = reviewScenario();

    $this->actingAs($buyer)
        ->post(route('offers.review', $offer), ['rating' => 5, 'comment' => 'Smooth deal!'])
        ->assertRedirect()
        ->assertSessionHas('status');

    $this->assertDatabaseHas('reviews', [
        'offer_id' => $offer->id,
        'reviewer_id' => $buyer->id,
        'seller_id' => $seller->id,
        'rating' => 5,
        'comment' => 'Smooth deal!',
    ]);
});

it('validates the review payload', function (array $payload, string $field) {
    [, $buyer, $offer] = reviewScenario();

    $this->actingAs($buyer)
        ->post(route('offers.review', $offer), $payload)
        ->assertSessionHasErrors($field);

    expect(Review::count())->toBe(0);
})->with([
    'missing rating' => [['comment' => 'ok'], 'rating'],
    'rating too high' => [['rating' => 6], 'rating'],
    'rating too low' => [['rating' => 0], 'rating'],
    'rating not a number' => [['rating' => 'great'], 'rating'],
    'comment too long' => [['rating' => 4, 'comment' => str_repeat('a', 1001)], 'comment'],
]);

it('strips HTML from the review comment (XSS sanitisation)', function () {
    [, $buyer, $offer] = reviewScenario();

    $this->actingAs($buyer)
        ->post(route('offers.review', $offer), [
            'rating' => 4,
            'comment' => '<script>alert(1)</script>Great seller',
        ])
        ->assertSessionHasNoErrors();

    $comment = Review::firstOrFail()->comment;
    expect($comment)->not->toContain('<script>')->toContain('Great seller');
});

it('forbids reviewing an order that is not completed', function () {
    [, $buyer, $offer] = reviewScenario(Offer::STATUS_PENDING);

    $this->actingAs($buyer)
        ->post(route('offers.review', $offer), ['rating' => 5])
        ->assertForbidden();
});

it('forbids anyone except the buyer from reviewing', function () {
    [$seller, , $offer] = reviewScenario();
    $stranger = User::factory()->create(['role' => 'student']);

    $this->actingAs($seller)->post(route('offers.review', $offer), ['rating' => 5])->assertForbidden();
    $this->actingAs($stranger)->post(route('offers.review', $offer), ['rating' => 5])->assertForbidden();
});

it('forbids a second review of the same order', function () {
    [, $buyer, $offer] = reviewScenario();

    $this->actingAs($buyer)->post(route('offers.review', $offer), ['rating' => 5])->assertRedirect();
    $this->actingAs($buyer)->post(route('offers.review', $offer), ['rating' => 1])->assertForbidden();

    expect(Review::count())->toBe(1);
});

it('redirects guests to the login page', function () {
    [, , $offer] = reviewScenario();

    $this->post(route('offers.review', $offer), ['rating' => 5])->assertRedirect(route('login'));
});
