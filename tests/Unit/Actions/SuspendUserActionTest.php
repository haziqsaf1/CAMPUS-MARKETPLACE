<?php

use App\Actions\SuspendUserAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->action = new SuspendUserAction();
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->student = User::factory()->create(['role' => 'student']);
});

it('suspends a student and stores a sanitised, trimmed reason', function () {
    $result = $this->action->execute($this->admin, $this->student, ' <b>Fake</b> items ');

    expect($result->is_suspended)->toBeTrue()
        ->and($result->suspension_reason)->toBe('Fake items')
        ->and($result->suspended_at)->not->toBeNull();
});

it('stores a null reason when none is given', function () {
    $result = $this->action->execute($this->admin, $this->student, '   ');

    expect($result->suspension_reason)->toBeNull();
});

it('limits the reason to 255 characters', function () {
    $result = $this->action->execute($this->admin, $this->student, str_repeat('a', 400));

    expect(strlen($result->suspension_reason))->toBe(255);
});

it('restores a suspended student and clears suspension data', function () {
    $this->action->execute($this->admin, $this->student, 'Spam');

    $result = $this->action->restore($this->admin, $this->student);

    expect($result->is_suspended)->toBeFalse()
        ->and($result->suspended_at)->toBeNull()
        ->and($result->suspension_reason)->toBeNull();
});

it('refuses to suspend an already suspended account', function () {
    $this->action->execute($this->admin, $this->student);

    $this->action->execute($this->admin, $this->student);
})->throws(DomainException::class, 'already suspended');

it('refuses to restore an account that is not suspended', function () {
    $this->action->restore($this->admin, $this->student);
})->throws(DomainException::class, 'not suspended');

it('refuses self-suspension', function () {
    $this->action->execute($this->admin, $this->admin);
})->throws(DomainException::class, 'your own account');

it('refuses to suspend another admin', function () {
    $this->action->execute($this->admin, User::factory()->create(['role' => 'admin']));
})->throws(DomainException::class, 'Administrator accounts');

it('refuses when the acting user is not an admin', function () {
    $this->action->execute($this->student, User::factory()->create(['role' => 'student']));
})->throws(DomainException::class, 'Only administrators');
