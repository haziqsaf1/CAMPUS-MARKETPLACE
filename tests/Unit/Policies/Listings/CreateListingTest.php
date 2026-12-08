<?php

use App\Livewire\Listings\Create;
use App\Models\Category;
use App\Models\ItemImage;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function fakeListingPhoto(string $name, int $sizeKilobytes = 1): UploadedFile
{
    $contents = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII=', true);

    if ($contents === false) {
        throw new RuntimeException('Invalid test image fixture.');
    }

    $contents .= str_repeat("\0", max(0, ($sizeKilobytes * 1024) - strlen($contents)));

    return UploadedFile::fake()->createWithContent($name, $contents);
}

beforeEach(function () {
    Storage::fake('public');

    $this->user = User::factory()->create();
    $this->category = Category::factory()->create();
});

function fillCreateForm($component, Category $category, array $overrides = [])
{
    $values = array_merge([
        'form.title' => 'Used SPG 0553 textbook',
        'form.description' => 'Good condition, a few highlighted pages.',
        'form.price' => '25.50',
        'form.condition' => 'good',
        'form.category_id' => (string) $category->id,
    ], $overrides);

    foreach ($values as $key => $value) {
        $component->set($key, $value);
    }

    return $component;
}

it('redirects guests to the login page', function () {
    $this->get(route('listings.create'))->assertRedirect(route('login'));
});

it('creates a listing with photos for the signed-in user', function () {
    $component = Livewire::actingAs($this->user)->test(Create::class);

    fillCreateForm($component, $this->category)
        ->set('photos', [
            fakeListingPhoto('front.png'),
            fakeListingPhoto('back.png'),
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $listing = Listing::query()->firstOrFail();

    expect((int) $listing->user_id)->toBe($this->user->id)
        ->and($listing->title)->toBe('Used SPG 0553 textbook')
        ->and($listing->status)->toBe('available')
        ->and($listing->itemImages)->toHaveCount(2);

    $listing->itemImages->each(
        fn (ItemImage $image) => Storage::disk('public')->assertExists($image->image_path)
    );
});

it('requires the core fields', function () {
    Livewire::actingAs($this->user)
        ->test(Create::class)
        ->call('save')
        ->assertHasErrors(['form.title', 'form.description', 'form.price', 'form.condition', 'form.category_id', 'photos']);

    expect(Listing::count())->toBe(0);
});

it('validates price, condition and category', function () {
    $component = Livewire::actingAs($this->user)->test(Create::class);

    fillCreateForm($component, $this->category, [
        'form.price' => '-5',
        'form.condition' => 'haunted',
        'form.category_id' => '9999',
    ])->set('photos', [fakeListingPhoto('a.png')])
        ->call('save')
        ->assertHasErrors(['form.price', 'form.condition', 'form.category_id']);

    expect(Listing::count())->toBe(0);
});

it('rejects files that are not jpg, png or webp images', function (string $name, string $mime) {
    $component = Livewire::actingAs($this->user)->test(Create::class);

    fillCreateForm($component, $this->category)
        ->set('photos', [UploadedFile::fake()->create($name, 50, $mime)])
        ->call('save')
        ->assertHasErrors(['photos.0']);

    expect(Listing::count())->toBe(0);
})->with([
    'pdf' => ['notes.pdf', 'application/pdf'],
    'svg (script vector)' => ['logo.svg', 'image/svg+xml'],
]);

it('rejects photos over 2 MB', function () {
    $component = Livewire::actingAs($this->user)->test(Create::class);

    fillCreateForm($component, $this->category)
        ->set('photos', [fakeListingPhoto('huge.png', 3000)])
        ->call('save')
        ->assertHasErrors(['photos.0']);
});

it('rejects more than five photos', function () {
    $component = Livewire::actingAs($this->user)->test(Create::class);

    fillCreateForm($component, $this->category)
        ->set('photos', array_map(fn ($i) => fakeListingPhoto("p{$i}.png"), range(1, 6)))
        ->call('save')
        ->assertHasErrors(['photos']);

    expect(Listing::count())->toBe(0);
});

it('strips html from the title and description', function () {
    $component = Livewire::actingAs($this->user)->test(Create::class);

    fillCreateForm($component, $this->category, [
        'form.title' => '<b>Bold</b> Title<script>alert(1)</script>',
        'form.description' => '<img src=x onerror=alert(1)>Nice item',
    ])->set('photos', [fakeListingPhoto('a.png')])
        ->call('save')
        ->assertHasNoErrors();

    $listing = Listing::query()->firstOrFail();

    expect($listing->title)->not->toContain('<')
        ->and($listing->description)->not->toContain('<')
        ->and($listing->description)->toContain('Nice item');
});

it('can drop a queued photo before saving', function () {
    $component = Livewire::actingAs($this->user)->test(Create::class);

    $component->set('photos', [fakeListingPhoto('a.png'), fakeListingPhoto('b.png')])
        ->call('removePhoto', 0);

    expect($component->get('photos'))->toHaveCount(1);
});
