<?php

use App\Livewire\Admin\Categories;
use App\Livewire\Admin\Dashboard;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * Alpine.js runs in the browser, so these tests cover the server side of every
 * Alpine interaction: the markup contract (x-data / x-show / x-on:click) and
 * the Livewire endpoint each Alpine component calls ($wire.$call / $dispatch).
 */

it('renders native confirmation controls for destructive dashboard actions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['role' => 'student']);
    Listing::factory()->create();

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->assertSeeHtml('wire:confirm="Suspend this student account?"')
        ->assertSeeHtml('wire:confirm="Delete this listing? This cannot be undone."');
});

it('requires confirmation before suspending a student or deleting a listing', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $student = User::factory()->create(['role' => 'student']);
    $listing = Listing::factory()->create();

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->assertSeeHtml('wire:click="suspend('.$student->id.')"')
        ->assertSeeHtml('wire:click="deleteListing('.$listing->id.')"');
});

it('executes the deleteListing endpoint the Alpine modal calls and removes image files', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);
    $listing = Listing::factory()->create();
    Storage::disk('public')->put('listings/photo.jpg', 'fake');
    $listing->images()->create(['image_path' => 'listings/photo.jpg']);

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->call('deleteListing', $listing->id)
        ->assertDispatched('toast', type: 'success');

    $this->assertModelMissing($listing);
    Storage::disk('public')->assertMissing('listings/photo.jpg');
});

it('blocks a student from the deleteListing endpoint of someone else\'s listing (policy)', function () {
    $student = User::factory()->create(['role' => 'student']);
    $listing = Listing::factory()->create();

    expect($student->can('delete', $listing))->toBeFalse();
});

it('passes the optional reason argument from the Alpine modal to the suspend endpoint', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $student = User::factory()->create(['role' => 'student']);

    // confirmModal.confirm() => $wire.$call('suspend', id, reason)
    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->call('suspend', $student->id, '  <i>Scam</i> attempt ')
        ->assertDispatched('toast', type: 'success');

    expect($student->refresh()->suspension_reason)->toBe('Scam attempt');
});

it('dispatches a toast payload the toastCenter component can render', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Category::factory()->create();

    Livewire::actingAs($admin)
        ->test(Categories::class)
        ->call('deleteCategory', $category->id)
        ->assertDispatched('toast', type: 'success', message: 'Category deleted.');
});

it('never uses unescaped output or x-html in the views Syafiq owns (XSS)', function () {
    $files = [
        resource_path('views/livewire/admin/dashboard.blade.php'),
        resource_path('views/livewire/admin/categories.blade.php'),
        resource_path('views/components/toast-center.blade.php'),
    ];

    foreach ($files as $file) {
        $contents = File::get($file);
        expect($contents)->not->toContain('{!!')
            ->and($contents)->not->toContain('x-html');
    }
});
