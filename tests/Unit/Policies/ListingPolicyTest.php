<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use App\Policies\ListingPolicy;

beforeEach(function () {
    $this->policy = new ListingPolicy;
    $this->seller = User::factory()->create(['role' => 'student']);
    $this->otherStudent = User::factory()->create(['role' => 'student']);
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->category = Category::factory()->create();

    $this->listing = Listing::factory()
        ->for($this->seller, 'user')
        ->for($this->category, 'category')
        ->create(['status' => 'available']);
});

it('allows guests and students to browse and view available listings', function () {
    expect($this->policy->viewAny(null))->toBeTrue()
        ->and($this->policy->viewAny($this->otherStudent))->toBeTrue()
        ->and($this->policy->view(null, $this->listing))->toBeTrue()
        ->and($this->policy->view($this->otherStudent, $this->listing))->toBeTrue();
});

it('allows active students to create listings', function () {
    expect($this->policy->create($this->seller))->toBeTrue();
});

it('allows only the listing owner or an admin to update or delete a listing', function () {
    expect($this->policy->update($this->seller, $this->listing))->toBeTrue()
        ->and($this->policy->update($this->otherStudent, $this->listing))->toBeFalse()
        ->and($this->policy->delete($this->seller, $this->listing))->toBeTrue()
        ->and($this->policy->delete($this->admin, $this->listing))->toBeTrue()
        ->and($this->policy->delete($this->otherStudent, $this->listing))->toBeFalse();
});
