<?php

use App\Actions\UpdateOrderStatusAction;
use App\Enums\OfferStatus;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->seller = User::factory()->create();
    $this->buyer = User::factory()->create();
    $this->listing = Listing::factory()->for($this->seller, 'user')->available()->create();
    $this->action = app(UpdateOrderStatusAction::class);
});

function makeOffer(Listing $listing, User $buyer, string $status = 'pending'): Offer
{
    return Offer::factory()->for($listing, 'listing')->for($buyer, 'buyer')
        ->state(['status' => $status])->create();
}

it('accepts a pending offer and reserves the listing', function () {
    $offer = makeOffer($this->listing, $this->buyer);

    $updated = $this->action->execute($offer, OfferStatus::Accepted);

    expect(OfferStatus::resolve($updated->status))->toBe(OfferStatus::Accepted);
    $this->assertDatabaseHas('offers', ['id' => $offer->id, 'status' => 'accepted']);
    $this->assertDatabaseHas('listings', ['id' => $this->listing->id, 'status' => 'reserved']);
});

it('completes an accepted offer, marks the listing sold and cancels other pending offers', function () {
    $winner = makeOffer($this->listing, $this->buyer, 'accepted');
    $this->listing->update(['status' => 'reserved']);
    $waiting = makeOffer($this->listing, User::factory()->create(), 'pending');
    $alreadyCancelled = makeOffer($this->listing, User::factory()->create(), 'cancelled');

    $this->action->execute($winner, OfferStatus::Completed);

    $this->assertDatabaseHas('offers', ['id' => $winner->id, 'status' => 'completed']);
    $this->assertDatabaseHas('offers', ['id' => $waiting->id, 'status' => 'cancelled']);
    $this->assertDatabaseHas('offers', ['id' => $alreadyCancelled->id, 'status' => 'cancelled']);
    $this->assertDatabaseHas('listings', ['id' => $this->listing->id, 'status' => 'sold']);
});

it('cancelling a pending offer leaves the listing available', function () {
    $offer = makeOffer($this->listing, $this->buyer, 'pending');

    $this->action->execute($offer, OfferStatus::Cancelled);

    $this->assertDatabaseHas('offers', ['id' => $offer->id, 'status' => 'cancelled']);
    $this->assertDatabaseHas('listings', ['id' => $this->listing->id, 'status' => 'available']);
});

it('cancelling an accepted offer frees the listing again', function () {
    $offer = makeOffer($this->listing, $this->buyer, 'accepted');
    $this->listing->update(['status' => 'reserved']);

    $this->action->execute($offer, OfferStatus::Cancelled);

    $this->assertDatabaseHas('offers', ['id' => $offer->id, 'status' => 'cancelled']);
    $this->assertDatabaseHas('listings', ['id' => $this->listing->id, 'status' => 'available']);
});

it('rejects transitions the workflow does not allow', function (OfferStatus $from, OfferStatus $to) {
    $offer = makeOffer($this->listing, $this->buyer, $from->value);

    expect(fn () => $this->action->execute($offer, $to))->toThrow(ValidationException::class);

    $this->assertDatabaseHas('offers', ['id' => $offer->id, 'status' => $from->value]);
})->with([
    'pending to completed (must be accepted first)' => [OfferStatus::Pending, OfferStatus::Completed],
    'pending to pending' => [OfferStatus::Pending, OfferStatus::Pending],
    'accepted back to pending' => [OfferStatus::Accepted, OfferStatus::Pending],
    'completed to cancelled' => [OfferStatus::Completed, OfferStatus::Cancelled],
    'completed to accepted' => [OfferStatus::Completed, OfferStatus::Accepted],
    'cancelled to accepted' => [OfferStatus::Cancelled, OfferStatus::Accepted],
    'cancelled to pending' => [OfferStatus::Cancelled, OfferStatus::Pending],
]);

it('refuses to accept an offer when the listing is no longer available', function () {
    $this->listing->update(['status' => 'reserved']);
    $offer = makeOffer($this->listing, $this->buyer, 'pending');

    expect(fn () => $this->action->execute($offer, OfferStatus::Accepted))
        ->toThrow(ValidationException::class, 'no longer available');

    $this->assertDatabaseHas('offers', ['id' => $offer->id, 'status' => 'pending']);
});

it('only lets one of two competing offers be accepted', function () {
    $first = makeOffer($this->listing, $this->buyer, 'pending');
    $second = makeOffer($this->listing, User::factory()->create(), 'pending');

    $this->action->execute($first, OfferStatus::Accepted);

    expect(fn () => $this->action->execute($second, OfferStatus::Accepted))
        ->toThrow(ValidationException::class);

    $this->assertDatabaseHas('offers', ['id' => $second->id, 'status' => 'pending']);
});

it('defines the transition table on the enum', function () {
    expect(OfferStatus::Pending->allowedTransitions())->toBe([OfferStatus::Accepted, OfferStatus::Cancelled])
        ->and(OfferStatus::Accepted->allowedTransitions())->toBe([OfferStatus::Completed, OfferStatus::Cancelled])
        ->and(OfferStatus::Completed->allowedTransitions())->toBe([])
        ->and(OfferStatus::Cancelled->allowedTransitions())->toBe([])
        ->and(OfferStatus::Pending->isActive())->toBeTrue()
        ->and(OfferStatus::Completed->isActive())->toBeFalse();
});
