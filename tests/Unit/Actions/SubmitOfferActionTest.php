<?php

use App\Actions\SubmitOfferAction;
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
    $this->action = app(SubmitOfferAction::class);
});

it('creates a pending offer for an available listing', function () {
    $offer = $this->action->execute($this->buyer, $this->listing, [
        'offered_price' => '25.50',
        'note' => 'Can meet at the library?',
    ]);

    expect($offer)->toBeInstanceOf(Offer::class)
        ->and((int) $offer->buyer_id)->toBe($this->buyer->id)
        ->and((int) $offer->listing_id)->toBe($this->listing->id)
        ->and((float) $offer->offered_price)->toBe(25.5)
        ->and(OfferStatus::resolve($offer->status))->toBe(OfferStatus::Pending);

    $this->assertDatabaseHas('offers', [
        'id' => $offer->id,
        'status' => 'pending',
        'note' => 'Can meet at the library?',
    ]);
});

it('stores a missing or blank note as null', function (?string $note) {
    $offer = $this->action->execute($this->buyer, $this->listing, ['offered_price' => 10, 'note' => $note]);

    expect($offer->note)->toBeNull();
})->with([
    'null' => [null],
    'empty string' => [''],
    'whitespace only' => ['   '],
]);

it('strips html tags from the note', function () {
    $offer = $this->action->execute($this->buyer, $this->listing, [
        'offered_price' => 10,
        'note' => '<script>alert(1)</script><b>Hello</b>',
    ]);

    expect($offer->note)->not->toContain('<script>')
        ->and($offer->note)->not->toContain('<b>')
        ->and($offer->note)->toContain('Hello');
});

it('blocks offers on your own listing', function () {
    expect(fn () => $this->action->execute($this->seller, $this->listing, ['offered_price' => 10]))
        ->toThrow(ValidationException::class, 'own listing');

    $this->assertDatabaseCount('offers', 0);
});

it('blocks offers on a listing that is not available', function (string $state) {
    $listing = Listing::factory()->for($this->seller, 'user')->{$state}()->create();

    expect(fn () => $this->action->execute($this->buyer, $listing, ['offered_price' => 10]))
        ->toThrow(ValidationException::class, 'no longer available');

    $this->assertDatabaseCount('offers', 0);
})->with(['reserved', 'sold']);

it('blocks a second active offer from the same buyer', function (OfferStatus $existing) {
    Offer::factory()->for($this->listing, 'listing')->for($this->buyer, 'buyer')
        ->state(['status' => $existing->value])->create();

    expect(fn () => $this->action->execute($this->buyer, $this->listing, ['offered_price' => 10]))
        ->toThrow(ValidationException::class, 'active offer');

    $this->assertDatabaseCount('offers', 1);
})->with([
    'pending' => [OfferStatus::Pending],
    'accepted' => [OfferStatus::Accepted],
]);

it('lets a buyer offer again after cancelling the earlier offer', function () {
    Offer::factory()->cancelled()->for($this->listing, 'listing')->for($this->buyer, 'buyer')->create();

    $offer = $this->action->execute($this->buyer, $this->listing, ['offered_price' => 12]);

    expect(OfferStatus::resolve($offer->status))->toBe(OfferStatus::Pending);
    $this->assertDatabaseCount('offers', 2);
});

it('allows different buyers to offer on the same listing', function () {
    $other = User::factory()->create();

    $this->action->execute($this->buyer, $this->listing, ['offered_price' => 10]);
    $this->action->execute($other, $this->listing, ['offered_price' => 11]);

    $this->assertDatabaseCount('offers', 2);
});
