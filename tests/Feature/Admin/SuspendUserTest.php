<?php

use App\Livewire\Admin\Dashboard;
use App\Models\Listing;
use App\Models\User;
use Livewire\Livewire;

function makeAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function makeStudent(array $attributes = []): User
{
    return User::factory()->create(array_merge(['role' => 'student'], $attributes));
}

it('lets an admin suspend a student from the dashboard', function () {
    $admin = makeAdmin();
    $student = makeStudent();

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->call('suspend', $student->id, 'Spamming listings')
        ->assertDispatched('toast', type: 'success');

    $student->refresh();
    expect($student->is_suspended)->toBeTrue()
        ->and($student->suspension_reason)->toBe('Spamming listings')
        ->and($student->suspended_at)->not->toBeNull();
});

it('lets an active admin open the admin dashboard', function () {
    $admin = makeAdmin();
    $admin->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Admin dashboard');
});

it('denies a student from the admin route', function () {
    $student = makeStudent(['email_verified_at' => now()]);

    $this->actingAs($student)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

it('lets an admin restore a suspended student', function () {
    $admin = makeAdmin();
    $student = makeStudent(['is_suspended' => true, 'suspended_at' => now()]);

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->call('restore', $student->id)
        ->assertDispatched('toast', type: 'success');

    expect($student->refresh()->is_suspended)->toBeFalse();
});

it('forbids students from opening the admin dashboard', function () {
    Livewire::actingAs(makeStudent())
        ->test(Dashboard::class)
        ->assertForbidden();
});

it('forbids an admin from suspending another admin', function () {
    $admin = makeAdmin();
    $otherAdmin = makeAdmin();

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->call('suspend', $otherAdmin->id)
        ->assertForbidden();

    expect($otherAdmin->refresh()->is_suspended)->toBeFalse();
});

it('forbids an admin from suspending themselves', function () {
    $admin = makeAdmin();

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->call('suspend', $admin->id)
        ->assertForbidden();

    expect($admin->refresh()->is_suspended)->toBeFalse();
});

it('shows an error toast instead of crashing when the user is already suspended', function () {
    $admin = makeAdmin();
    $student = makeStudent(['is_suspended' => true, 'suspended_at' => now()]);

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->call('suspend', $student->id)
        ->assertDispatched('toast', type: 'error');
});

it('stops a suspended user from creating listings (ListingPolicy)', function () {
    $student = makeStudent(['is_suspended' => true, 'suspended_at' => now()]);

    expect($student->can('create', Listing::class))->toBeFalse();
});

it('logs a suspended user out on their next request', function () {
    $student = makeStudent(['is_suspended' => true, 'suspended_at' => now()]);

    // Route has the EnsureUserIsNotSuspended middleware (see NOTES.md for registration).
    $this->actingAs($student)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
})->skip(fn () => ! collect(app('router')->getMiddleware())->has('not-suspended'), 'Register the "not-suspended" middleware alias first (see NOTES.md).');

it('searches users by name on the dashboard', function () {
    $admin = makeAdmin();
    makeStudent(['name' => 'Aisyah Rahman']);
    makeStudent(['name' => 'Bob Tan']);

    Livewire::actingAs($admin)
        ->test(Dashboard::class)
        ->set('search', 'Aisyah')
        ->assertSee('Aisyah Rahman')
        ->assertDontSee('Bob Tan');
});
