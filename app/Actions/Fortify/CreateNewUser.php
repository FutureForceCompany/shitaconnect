<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\Profession;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user. The account stays
     * "pending" until the Shita team has verified the professional status.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'profession' => ['required', Rule::enum(Profession::class)],
            'specialty' => ['nullable', 'string', 'max:120'],
            'license_number' => ['nullable', 'required_unless:profession,student', 'string', 'max:60'],
            'city' => ['required', 'string', Rule::exists('cities', 'name')],
            'proof' => User::PROOF_RULES,
        ], [
            'license_number.required_unless' => 'Votre numéro d’inscription professionnelle (INPE ou Ordre) est requis pour la vérification.',
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'profession' => $input['profession'],
            'specialty' => $input['specialty'] ?? null,
            'license_number' => $input['license_number'] ?? null,
            'city' => $input['city'],
            'proof_path' => ($input['proof'] ?? null) instanceof UploadedFile ? $input['proof']->store('proofs', 'local') : null,
        ]);
    }
}
