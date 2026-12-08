<?php

use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Livewire\Volt\Volt;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get('/settings/profile')
        ->assertOk()
        ->assertSee('Phone number')
        ->assertSee('Signed-in users can see this number on your listings.');
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Volt::test('settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('phone_no', '+60 12-345 6789')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
    expect($user->phone_no)->toEqual('+60 12-345 6789');
    expect($user->email_verified_at)->toBeNull();
});

test('phone number must use a supported phone format', function () {
    $user = User::factory()->create(['phone_no' => '012-345 6789']);

    $this->actingAs($user);

    Volt::test('settings.profile')
        ->set('phone_no', 'call me')
        ->call('updateProfileInformation')
        ->assertHasErrors(['phone_no']);

    expect($user->fresh()->phone_no)->toBe('012-345 6789');
});

test('profile updates remove HTML tags from the name', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Volt::test('settings.profile')
        ->set('name', '<script>alert("xss")</script>Adam Fahmi')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->fresh()->name)->toBe('alert("xss")Adam Fahmi');
});

test('Fortify profile updates also save the phone number', function () {
    $user = User::factory()->create();

    app(UpdateUserProfileInformation::class)->update($user, [
        'name' => $user->name,
        'email' => $user->email,
        'phone_no' => '+60 12-345 6789',
    ]);

    expect($user->fresh()->phone_no)->toBe('+60 12-345 6789');
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Volt::test('settings.profile')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Volt::test('settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Volt::test('settings.delete-user-form')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});
