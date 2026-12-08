<?php

use App\Livewire\Listings\Index;
use App\Livewire\Listings\Show;
use App\Models\Category;
use App\Models\ItemImage;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seller = User::factory()->create(['name' => 'Adam Seller', 'role' => 'student']);
    $this->buyer = User::factory()->create(['name' => 'Hairi Buyer', 'role' => 'student']);

    $this->booksCategory = Category::factory()->create(['name' => 'Books & Notes', 'slug' => 'books-notes']);
    $this->techCategory = Category::factory()->create(['name' => 'Electronics', 'slug' => 'electronics']);

    $this->bookListing = Listing::factory()
        ->for($this->seller, 'user')
        ->for($this->booksCategory, 'category')
        ->create([
            'title' => 'Advance Web Programming Guide',
            'description' => 'Laravel 11 & Livewire textbook for SPG 0553.',
            'price' => 35.00,
            'condition' => 'good',
            'status' => 'available',
        ]);

    $this->mouseListing = Listing::factory()
        ->for($this->seller, 'user')
        ->for($this->techCategory, 'category')
        ->create([
            'title' => 'Logitech Wireless Mouse M330',
            'description' => 'Silent click mouse for hostel studying.',
            'price' => 28.00,
            'condition' => 'like_new',
            'status' => 'available',
        ]);
});

it('renders the public marketplace index with available listings', function () {
    $this->get(route('listings.index'))
        ->assertOk()
        ->assertSee('Advance Web Programming Guide')
        ->assertSee('Logitech Wireless Mouse M330');
});

it('renders stored listing photos using the current request URL', function () {
    Storage::fake('public');

    $imagePath = 'listings/'.$this->bookListing->id.'/cover.jpg';
    Storage::disk('public')->put($imagePath, 'image contents');
    ItemImage::query()->create([
        'listing_id' => $this->bookListing->id,
        'image_path' => $imagePath,
    ]);

    $this->get('http://marketplace.test/listings')
        ->assertOk()
        ->assertSee('src="http://marketplace.test/storage/'.$imagePath.'"', false);
});

it('filters listings by search keyword on the index component', function () {
    Livewire::test(Index::class)
        ->set('search', 'Logitech')
        ->assertSee('Logitech Wireless Mouse M330')
        ->assertDontSee('Advance Web Programming Guide');
});

it('filters listings by category and condition on the index component', function () {
    Livewire::test(Index::class)
        ->set('category', (string) $this->booksCategory->id)
        ->assertSee('Advance Web Programming Guide')
        ->assertDontSee('Logitech Wireless Mouse M330')
        ->call('clearFilters')
        ->set('condition', 'like_new')
        ->assertSee('Logitech Wireless Mouse M330')
        ->assertDontSee('Advance Web Programming Guide');
});

it('shows the seller phone number to signed-in users on the listing details page', function () {
    $this->seller->update(['phone_no' => '+60123456789']);

    $this->actingAs($this->buyer)
        ->get(route('listings.show', $this->bookListing))
        ->assertOk()
        ->assertSee('Contact seller')
        ->assertSee('+60123456789')
        ->assertSee('tel:+60123456789');
});

it('does not expose the seller phone number to guests on the listing details page', function () {
    $this->seller->update(['phone_no' => '+60123456789']);

    $this->get(route('listings.show', $this->bookListing))
        ->assertOk()
        ->assertDontSee('Contact seller')
        ->assertDontSee('+60123456789');
});

it('explains when a signed-in viewer opens a listing with no seller phone number', function () {
    $this->seller->update(['phone_no' => null]);

    $this->actingAs($this->buyer)
        ->get(route('listings.show', $this->bookListing))
        ->assertOk()
        ->assertSee('Contact seller')
        ->assertSee('The seller has not added a phone number.');
});

it('renders the listing details page and allows a buyer to submit an offer', function () {
    Livewire::actingAs($this->buyer)
        ->test(Show::class, ['listing' => $this->bookListing])
        ->assertSee('Advance Web Programming Guide')
        ->assertSee('RM 35.00')
        ->set('offered_price', '30.00')
        ->set('note', '<b>Can meet at library</b>')
        ->call('submitOffer')
        ->assertHasNoErrors()
        ->assertRedirect();

    $offer = Offer::query()->firstOrFail();

    expect((int) $offer->listing_id)->toBe($this->bookListing->id)
        ->and((int) $offer->buyer_id)->toBe($this->buyer->id)
        ->and((float) $offer->offered_price)->toBe(30.00)
        ->and($offer->note)->toBe('Can meet at library')
        ->and($offer->status)->toBe('pending');
});
