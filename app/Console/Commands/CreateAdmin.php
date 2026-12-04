<?php

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Enums\Profession;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates the first Shita administrator on a fresh installation (the one who
 * then verifies everybody else), or promotes an existing member.
 */
class CreateAdmin extends Command
{
    protected $signature = 'shita:admin {email : E-mail address of the administrator} {--name= : Displayed name}';

    protected $description = 'Create a Shita administrator, or promote an existing member';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error('Adresse e-mail invalide.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $name = (string) ($this->option('name') ?: text('Nom affiché', default: 'Équipe Shita', required: true));
            $secret = password('Mot de passe', required: true);

            $check = Validator::make(['password' => $secret], ['password' => [Password::defaults()]]);

            if ($check->fails()) {
                $this->error((string) $check->errors()->first('password'));

                return self::FAILURE;
            }

            $user = new User;
            $user->forceFill(['name' => $name, 'email' => $email, 'password' => $secret, 'profession' => Profession::Manager, 'city' => 'Casablanca']);
        }

        $user->forceFill([
            'is_admin' => true,
            'status' => AccountStatus::Approved,
            'reviewed_at' => $user->reviewed_at ?? now(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->info("{$user->name} <{$user->email}> est administrateur.");

        return self::SUCCESS;
    }
}
