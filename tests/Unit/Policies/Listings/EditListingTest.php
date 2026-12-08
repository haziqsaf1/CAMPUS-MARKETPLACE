<?php

use App\Livewire\Listings\Edit;
use App\Models\Category;
use App\Models\ItemImage;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');

    $this->owner = User::factory()->create();
    $this->stranger = User::factory()->create();
    $this->category = Category::factory()->create();
    $this->listing = Listing::factory()->for($this->owner, 'user')->for($this->category, 'category')->available()->create([
        'title' => 'Old title',
        'price' => 20,
    ]);
});

function addImage(Listing $listing, string $name = 'old.jpg'): ItemImage
{
    $path = UploadedFile::fake()->image($name)->store("listings/{$listing->id}", 'public');

    return ItemImage::factory()->for($listing, 'listing')->create(['image_path' => $path]);
}

it('redirects guests to the login page', function () {
    $this->get(route('listings.edit', $this->listing))->assertRedirect(route('login'));
});

it('pre-fills the form for the owner', function () {
    Livewire::actingAs($this->owner)
        ->test(Edit::class, ['listing' => $this->listing])
        ->assertSet('form.title', 'Old title')
        ->assertSet('form.price', '20.00')
        ->assertSet('form.category_id', (string) $this->category->id);
});

it('renders the edit page for the listing owner', function () {
    $this->actingAs($this->owner)
        ->get(route('listings.edit', $this->listing))
        ->assertOk()
        ->assertSee('Edit listing')
        ->assertSee('Save changes');
});

it('forbids other students from editing', function () {
    Livewire::actingAs($this->stranger)
        ->test(Edit::class, ['listing' => $this->listing])
        ->assertForbidden();
});

it('updates the listing details', function () {
    Livewire::actingAs($this->owner)
        ->test(Edit::class, ['listing' => $this->listing])
        ->set('form.title', 'New title')
        ->set('form.price', '30.00')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $this->assertDatabaseHas('listings', ['id' => $this->listing->id, 'title' => 'New title']);
    expect((float) $this->listing->fresh()->price)->toBe(30.0);
});

it('does not let the form change the listing status', function () {
    $this->listing->update(['status' => 'reserved']);

    Livewire::actingAs($this->owner)
        ->test(Edit::class, ['listing' => $this->listing])
        ->set('form.title', 'Renamed')
        ->call('save');

    $this->assertDatabaseHas('listings', ['id' => $this->listing->id, 'status' => 'reserved']);
});

it('validates on update', function () {
    Livewire::actingAs($this->owner)
        ->test(Edit::class, ['listing' => $this->listing])
        ->set('form.title', '')
        ->set('form.price', 'free')
        ->call('save')
        ->assertHasErrors(['form.title', 'form.price']);

    $this->assertDatabaseHas('listings', ['id' => $this->listing->id, 'title' => 'Old title']);
});

it('adds new photos next to the existing ones', function () {
    addImage($this->listing);

    Livewire::actingAs($this->owner)
        ->test(Edit::class, ['listing' => $this->listing])
        ->set('photos', [UploadedFile::fake()->image('new.jpg')])
        ->call('save')
        ->assertHasNoErrors();

    expect($this->listing->itemImages()->count())->toBe(2);
});

it('enforces the five photo limit across existing and new photos', function () {
    foreach (range(1, 4) as $i) {
        addImage($this->listing, "old{$i}.jpg");
    }

    Livewire::actingAs($this->owner)
        ->test(Edit::class, ['listing' => $this->listing])
        ->set('photos', [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')])
        ->call('save')
        ->assertHasErrors(['photos']);

    expect($this->listing->itemImages()->count())->toBe(4);
});

it('removes an existing photo and its file', function () {
    $image = addImage($this->listing);
    Storage::disk('public')->assertExists($image->image_path);

    Livewire::actingAs($this->owner)
        ->test(Edit::class, ['listing' => $this->listing])
        ->call('removeImage', $image->id);

    $this->assertDatabaseMissing('item_images', ['id' => $image->id]);
    Storage::disk('public')->assertMissing($image->image_path);
});

it('cannot delete a photo that belongs to another listing', function () {
    $otherListing = Listing::factory()->for($this->stranger, 'user')->create();
    $foreign = addImage($otherListing, 'foreign.jpg');

    Livewire::actingAs($this->owner)
        ->test(Edit::class, ['listing' => $this->listing])
        ->call('removeImage', $foreign->id)
        ->assertNotFound();

    $this->assertDatabaseHas('item_images', ['id' => $foreign->id]);
    Storage::disk('public')->assertExists($foreign->image_path);
});
