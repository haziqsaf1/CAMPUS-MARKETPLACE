<?php

use App\Enums\ListingStatus;
use App\Http\Controllers\DeleteListingController;
use App\Http\Controllers\StoreReviewController;
use App\Livewire\Admin\Categories as AdminCategories;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Listings\Create as ListingCreate;
use App\Livewire\Listings\Edit as ListingEdit;
use App\Livewire\Listings\Index as ListingIndex;
use App\Livewire\Listings\Show as ListingShow;
use App\Livewire\Orders\Index as OrderIndex;
use App\Livewire\Orders\Show as OrderShow;
use App\Models\Listing;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

// Public Landing & Marketplace Browse
Route::get('/', fn () => view('welcome'))->name('home');
Route::get('/listings', ListingIndex::class)->name('listings.index');

// Smart Post-Login Redirect (Fortify 'home' => '/redirect-dashboard')
Route::get('/redirect-dashboard', function () {
    return auth()->user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('dashboard');
})->middleware(['auth'])->name('role.redirect');

// Authenticated Student / Marketplace Routes (MUST keep /listings/create ABOVE /listings/{listing})
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();

        return view('dashboard', [
            'listings' => $user->listings()
                ->with(['category', 'itemImages'])
                ->latest()
                ->paginate(6),
            'activeListings' => $user->listings()
                ->where('status', ListingStatus::Available->value)
                ->count(),
        ]);
    })->name('dashboard');

    Route::get('/listings/create', ListingCreate::class)->name('listings.create');
    Route::get('/listings/{listing}/edit', ListingEdit::class)->name('listings.edit');
    Route::delete('/listings/{listing}', DeleteListingController::class)->name('listings.destroy');

    Route::get('/orders', OrderIndex::class)->name('orders.index');
    Route::get('/orders/{order}', OrderShow::class)->name('orders.show');
    Route::post('/offers/{offer}/review', StoreReviewController::class)->name('offers.review');
});

Route::middleware('auth')
    ->prefix('settings')
    ->name('settings.')
    ->group(function () {
        Volt::route('/profile', 'settings.profile')->name('profile');
        Volt::route('/password', 'settings.password')->name('password');
        Volt::route('/appearance', 'settings.appearance')->name('appearance');
    });

// Public Single Listing View (kept BELOW /listings/create)
Route::get('/listings/{listing}', ListingShow::class)->name('listings.show');

// Admin Protected Routes (Your role:admin middleware + Syafiq's Livewire components)
Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboard::class)->name('dashboard');
        Route::get('/categories', AdminCategories::class)->name('categories');
    });

require __DIR__.'/auth.php';