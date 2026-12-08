<?php

use App\Livewire\Orders\Index;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->student = User::factory()->create(['name' => 'Hairi Student']);
    $this->otherStudent = User::factory()->create(['name' => 'Haziq Student']);
    $this->category = Category::factory()->create();

    $this->listingBoughtFromOther = Listing::factory()
        ->for($this->otherStudent, 'user')
        ->for($this->category, 'category')
        ->create(['title' => 'Casio Calculator FX-570']);

    $this->myOwnListing = Listing::factory()
        ->for($this->student, 'user')
        ->for($this->category, 'category')
        ->create(['title' => 'Foldable Hostel Desk']);

    $this->myPurchaseOffer = Offer::factory()->create([
        'listing_id' => $this->listingBoughtFromOther->id,
        'buyer_id' => $this->student->id,
        'offered_price' => 30.00,
        'status' => 'pending',
    ]);

    $this->incomingSellerOffer = Offer::factory()->create([
        'listing_id' => $this->myOwnListing->id,
        'buyer_id' => $this->otherStudent->id,
        'offered_price' => 45.00,
        'status' => 'accepted',
    ]);
});

it('shows buyer offers on the buying tab and incoming offers on the selling tab', function () {
    Livewire::actingAs($this->student)
        ->test(Index::class)
        ->assertSet('tab', 'buying')
        ->assertSee('Casio Calculator FX-570')
        ->assertDontSee('Foldable Hostel Desk')
        ->call('switchTab', 'selling')
        ->assertSet('tab', 'selling')
        ->assertSee('Foldable Hostel Desk')
        ->assertDontSee('Casio Calculator FX-570');
});

it('filters orders by status', function () {
    Livewire::actingAs($this->student)
        ->test(Index::class)
        ->set('status', 'completed')
        ->assertDontSee('Casio Calculator FX-570')
        ->set('status', 'pending')
        ->assertSee('Casio Calculator FX-570');
});

it('renders the orders page for a verified user', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->get(route('orders.index'))
        ->assertOk()
        ->assertSee('My Orders');
});
