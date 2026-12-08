<?php

use App\Models\ItemImage;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('allows an owner to delete a listing and its photos', function () {
    Storage::fake('public');

    $owner = User::factory()->create();
    $listing = Listing::factory()->for($owner, 'user')->create();
    $otherListing = Listing::factory()->for($owner, 'user')->create();
    $imagePath = "listings/{$listing->id}/photo.jpg";
    Storage::disk('public')->put($imagePath, 'image contents');
    $image = ItemImage::factory()->for($listing, 'listing')->create(['image_path' => $imagePath]);

    $this->actingAs($owner)
        ->delete(route('listings.destroy', $listing))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', 'Listing deleted.');

    $this->assertDatabaseMissing('listings', ['id' => $listing->id]);
    $this->assertDatabaseHas('listings', ['id' => $otherListing->id]);
    $this->assertDatabaseMissing('item_images', ['id' => $image->id]);
    Storage::disk('public')->assertMissing($imagePath);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Listing deleted.');
});

it('prevents another student from deleting a listing', function () {
    $owner = User::factory()->create();
    $otherStudent = User::factory()->create();
    $listing = Listing::factory()->for($owner, 'user')->create();

    $this->actingAs($otherStudent)
        ->delete(route('listings.destroy', $listing))
        ->assertForbidden();

    $this->assertDatabaseHas('listings', ['id' => $listing->id]);
});

it('redirects guests who try to delete a listing to login', function () {
    $listing = Listing::factory()->create();

    $this->delete(route('listings.destroy', $listing))
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('listings', ['id' => $listing->id]);
});
