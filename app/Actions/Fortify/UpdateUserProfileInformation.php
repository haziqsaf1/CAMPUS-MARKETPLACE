<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, string|null>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        if (is_string($input['name'] ?? null)) {
            $input['name'] = strip_tags(trim($input['name']));
        }

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'phone_no' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^[+0-9(). -]*$/'],
        ])->validateWithBag('updateProfileInformation');

        $attributes = [
            'name' => $input['name'],
            'email' => $input['email'],
        ];

        if (array_key_exists('phone_no', $input)) {
            $phoneNumber = trim((string) $input['phone_no']);
            $attributes['phone_no'] = $phoneNumber === '' ? null : $phoneNumber;
        }

        if ($input['email'] !== $user->email &&
            $user instanceof MustVerifyEmail) {
            $this->updateVerifiedUser($user, $attributes);
        } else {
            $user->forceFill($attributes)->save();
        }
    }

    /**
     * Update the given verified user's profile information.
     *
     * @param  array<string, mixed>  $input
     */
    protected function updateVerifiedUser(User $user, array $input): void
    {
        $user->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
            'email_verified_at' => null,
        ])->save();

        $user->sendEmailVerificationNotification();
    }
}
