<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        abort_unless(\App\Support\LoginMethods::password(), 404);

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Please agree to the Terms & Conditions and Privacy Policy.',
        ])->validate();

        return tap(User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]), fn (User $user) => $user->forceFill(['terms_accepted_at' => now()])->save());
    }
}
