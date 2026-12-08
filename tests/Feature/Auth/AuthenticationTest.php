<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $this->get('/login')->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create(['role' => 'student']);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('role.redirect'));
});

test('switching emails after logging out authenticates the selected account', function () {
    $firstAccount = User::factory()->create([
        'name' => 'Adam Fahmi',
        'email' => 'adam.one@example.com',
        'role' => 'student',
    ]);
    $secondAccount = User::factory()->create([
        'name' => 'Adam Fahmi',
        'email' => 'adam.two@example.com',
        'role' => 'admin',
    ]);

    $this->post('/login', ['email' => $firstAccount->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($firstAccount);

    $this->post('/logout');
    $this->assertGuest();

    $this->post('/login', ['email' => $secondAccount->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($secondAccount);
});

test('students cannot access admin routes', function () {
    $student = User::factory()->create(['role' => 'student']);

    $this->actingAs($student)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('admins can access admin routes', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();
});

test('guests are redirected to login when accessing protected routes', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('session regenerates on login to prevent session fixation', function () {
    $user = User::factory()->create();
    $oldSessionId = session()->getId();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    expect(session()->getId())->not->toBe($oldSessionId);
});

test('profile updates sanitize malicious script tags', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put('/user/profile-information', [
            'name' => '<script>alert("xss")</script>Adam Fahmi',
            'email' => $user->email,
        ]);

    expect($user->fresh()->name)->toBe('alert("xss")Adam Fahmi');
});