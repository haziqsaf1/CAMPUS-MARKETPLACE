<?php

use App\Livewire\Orders\Show;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->seller = User::factory()->create();
    $this->buyer = User::factory()->create();
    $this->stranger = User::factory()->create();

    $this->listing = Listing::factory()->for($this->seller, 'user')->available()->create();
    $this->offer = Offer::factory()->pending()->for($this->listing, 'listing')->for($this->buyer, 'buyer')->create();
});

it('redirects guests to the login page', function () {
    $this->get(route('orders.show', $this->offer))->assertRedirect(route('login'));
});

it('shows the order to its buyer and seller', function (string $who) {
    Livewire::actingAs($this->{$who})
        ->test(Show::class, ['order' => $this->offer])
        ->assertOk()
        ->assertSee($this->listing->title)
        ->assertSee('Pending');
})->with(['buyer', 'seller']);

it('forbids users who are not part of the order', function () {
    Livewire::actingAs($this->stranger)
        ->test(Show::class, ['order' => $this->offer])
        ->assertForbidden();
});

it('shows the seller the accept and cancel buttons', function () {
    Livewire::actingAs($this->seller)
        ->test(Show::class, ['order' => $this->offer])
        ->assertSee('Accept offer')
        ->assertSee('Cancel order')
        ->assertDontSee('Mark as completed');
});

it('shows the buyer only the cancel button', function () {
    Livewire::actingAs($this->buyer)
        ->test(Show::class, ['order' => $this->offer])
        ->assertSee('Cancel order')
        ->assertDontSee('Accept offer');
});

it('shows the review form only to the buyer after the order is completed', function () {
    $this->offer->update(['status' => 'completed']);

    Livewire::actingAs($this->buyer)
        ->test(Show::class, ['order' => $this->offer])
        ->assertSee('Leave a review')
        ->assertSee('Submit review');

    Livewire::actingAs($this->seller)
        ->test(Show::class, ['order' => $this->offer])
        ->assertDontSee('Submit review');
});

it('walks an order through accept and complete as the seller', function () {
    $component = Livewire::actingAs($this->seller)->test(Show::class, ['order' => $this->offer]);

    $component->call('changeStatus', 'accepted')
        ->assertHasNoErrors()
        ->assertSee('Mark as completed')
        ->assertDispatched('notify');

    $this->assertDatabaseHas('offers', ['id' => $this->offer->id, 'status' => 'accepted']);
    $this->assertDatabaseHas('listings', ['id' => $this->listing->id, 'status' => 'reserved']);

    $component->call('changeStatus', 'completed')->assertHasNoErrors();

    $this->assertDatabaseHas('offers', ['id' => $this->offer->id, 'status' => 'completed']);
    $this->assertDatabaseHas('listings', ['id' => $this->listing->id, 'status' => 'sold']);
});

it('lets the buyer cancel their own pending order', function () {
    Livewire::actingAs($this->buyer)
        ->test(Show::class, ['order' => $this->offer])
        ->call('changeStatus', 'cancelled')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('offers', ['id' => $this->offer->id, 'status' => 'cancelled']);
});

it('stops the buyer from accepting their own offer', function () {
    Livewire::actingAs($this->buyer)
        ->test(Show::class, ['order' => $this->offer])
        ->call('changeStatus', 'accepted')
        ->assertForbidden();

    $this->assertDatabaseHas('offers', ['id' => $this->offer->id, 'status' => 'pending']);
});

it('shows a validation error for an impossible transition', function () {
    Livewire::actingAs($this->seller)
        ->test(Show::class, ['order' => $this->offer])
        ->call('changeStatus', 'completed') // pending cannot jump straight to completed
        ->assertHasErrors('status');

    $this->assertDatabaseHas('offers', ['id' => $this->offer->id, 'status' => 'pending']);
});

it('rejects a tampered status value', function () {
    Livewire::actingAs($this->seller)
        ->test(Show::class, ['order' => $this->offer])
        ->call('changeStatus', 'refunded')
        ->assertHasErrors('status');

    $this->assertDatabaseHas('offers', ['id' => $this->offer->id, 'status' => 'pending']);
});

it('escapes html in the buyer note', function () {
    $offer = Offer::factory()->pending()->for($this->listing, 'listing')
        ->for(User::factory()->create(), 'buyer')
        ->state(['note' => '<script>alert("xss")</script>'])->create();

    Livewire::actingAs($this->seller)
        ->test(Show::class, ['order' => $offer])
        ->assertDontSeeHtml('<script>alert("xss")</script>');
});

it('reveals the other party phone number only after acceptance', function () {
    $this->seller->update(['phone_no' => '012-3456789']);

    Livewire::actingAs($this->buyer)
        ->test(Show::class, ['order' => $this->offer])
        ->assertDontSee('012-3456789');

    $this->offer->update(['status' => 'accepted']);

    Livewire::actingAs($this->buyer)
        ->test(Show::class, ['order' => $this->offer->fresh()])
        ->assertSee('012-3456789');
});
