<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function create(array $input): User
    {
        $input['name'] = strip_tags(trim($input['name'] ?? ''));
        $input['matric_no'] = strtoupper(strip_tags(trim($input['matric_no'] ?? '')));

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'ends_with:.edu.my',
                Rule::unique(User::class),
            ],
            'matric_no' => ['required', 'string', 'max:20', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ], [
            'email.ends_with' => 'Please register using your official university (.edu.my) email.',
        ])->validate();

        return User::forceCreate([
            'name' => $input['name'],
            'email' => $input['email'],
            'matric_no' => $input['matric_no'],
            'role' => User::ROLE_STUDENT,
            'password' => Hash::make($input['password']),
        ]);
    }
}