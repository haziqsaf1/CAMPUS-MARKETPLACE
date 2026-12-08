<?php

use App\Models\Listing;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get('/dashboard');
    $response->assertRedirect('/login');
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get('/dashboard');
    $response->assertOk()
        ->assertSee(route('listings.index'))
        ->assertSee(route('listings.create'))
        ->assertSee(route('orders.index'))
        ->assertSee('No items listed yet');
});

test('the dashboard shows only the signed-in users items and an accurate active listing count', function () {
    $user = User::factory()->create();

    $availableListing = Listing::factory()->for($user, 'user')->create([
        'title' => 'My available item',
        'status' => 'available',
    ]);
    $soldListing = Listing::factory()->for($user, 'user')->sold()->create([
        'title' => 'My sold item',
    ]);
    Listing::factory()->create([
        'title' => 'Another students item',
    ]);

    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('My available item')
        ->assertSee('My sold item')
        ->assertDontSee('Another students item')
        ->assertSee(route('listings.destroy', $availableListing))
        ->assertSee(route('listings.destroy', $soldListing))
        ->assertViewHas('activeListings', 1);
});

test('verified users can open the listing form', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $this->actingAs($user);

    $this->get(route('listings.create'))
        ->assertOk()
        ->assertSee('Post a new listing')
        ->assertSee('Publish listing');
});
