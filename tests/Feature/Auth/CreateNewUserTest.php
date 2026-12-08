<?php

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;

it('creates registered users as students without allowing mass-assigned roles', function () {
    $user = app(CreateNewUser::class)->create([
        'name' => 'New Student',
        'email' => 'new-student@university.edu.my',
        'matric_no' => 'U123456',
        'password' => 'strong-password',
        'password_confirmation' => 'strong-password',
        'role' => User::ROLE_ADMIN,
    ]);

    expect($user->role)->toBe(User::ROLE_STUDENT)
        ->and($user->matric_no)->toBe('U123456');
});
