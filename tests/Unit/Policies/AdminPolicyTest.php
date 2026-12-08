<?php

use App\Models\User;
use App\Policies\AdminPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->policy = new AdminPolicy();
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->student = User::factory()->create(['role' => 'student']);
});

it('allows only active admins to view the dashboard and manage categories', function () {
    expect($this->policy->viewDashboard($this->admin))->toBeTrue()
        ->and($this->policy->manageCategories($this->admin))->toBeTrue()
        ->and($this->policy->viewDashboard($this->student))->toBeFalse()
        ->and($this->policy->manageCategories($this->student))->toBeFalse();
});

it('denies a suspended admin', function () {
    $this->admin->forceFill(['is_suspended' => true])->save();

    expect($this->policy->viewDashboard($this->admin))->toBeFalse()
        ->and($this->policy->suspend($this->admin, $this->student))->toBeFalse();
});

it('allows an admin to suspend a student', function () {
    expect($this->policy->suspend($this->admin, $this->student))->toBeTrue();
});

it('denies suspending yourself, another admin, or acting as a student', function () {
    $otherAdmin = User::factory()->create(['role' => 'admin']);
    $otherStudent = User::factory()->create(['role' => 'student']);

    expect($this->policy->suspend($this->admin, $this->admin))->toBeFalse()
        ->and($this->policy->suspend($this->admin, $otherAdmin))->toBeFalse()
        ->and($this->policy->suspend($this->student, $otherStudent))->toBeFalse();
});
