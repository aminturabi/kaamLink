<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'kaamlink:create-admin
                            {--name= : Full name of the administrator}
                            {--email= : Email address of the administrator}';

    protected $description = 'Create or promote a Super Administrator account without hardcoded credentials';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Administrator full name');
        $email = $this->option('email') ?: $this->ask('Administrator email address');
        $password = $this->secret('Administrator password (min 12 characters)');
        $passwordConfirm = $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirm,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        Role::findOrCreate('super_admin', 'web');

        $user = User::query()->updateOrCreate(
            ['email' => strtolower(trim((string) $email))],
            [
                'name' => trim((string) $name),
                'password' => Hash::make((string) $password),
                'preferred_locale' => 'en',
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );

        $user->syncRoles(['super_admin']);

        $this->info("Super Administrator [{$user->email}] configured successfully.");

        return self::SUCCESS;
    }
}
