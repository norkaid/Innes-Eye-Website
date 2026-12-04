<?php

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Validator;
use App\Models\Role;
use App\Models\User;

/**
 * Creates (or promotes) a Super Admin securely. No default password is ever committed.
 *
 *   php bin/innes create-admin                 (interactive prompts)
 *   php bin/innes create-admin --from-env      (reads INITIAL_ADMIN_* from .env)
 */
class CreateAdmin extends Command
{
    public string $name = 'create-admin';

    public string $description = 'Create a Super Admin staff account (--from-env reads INITIAL_ADMIN_* from .env)';

    public function handle(): int
    {
        (new \Database\Seeds\RoleSeeder())->run();

        if ($this->option('from-env')) {
            $cfg = config('innes.initial_admin');
            $data = ['first_name' => $cfg['first_name'], 'last_name' => $cfg['last_name'], 'email' => $cfg['email'], 'password' => $cfg['password'], 'password_confirmation' => $cfg['password']];
        } else {
            $data = [
                'first_name' => $this->ask('First name'),
                'last_name' => $this->ask('Last name'),
                'email' => $this->ask('Email address'),
                'password' => $this->secret('Password (min 12 characters, mixed case and a number)'),
                'password_confirmation' => $this->secret('Confirm password'),
            ];
        }

        $validator = Validator::make($data, [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:12', 'password'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors() as $messages) {
                foreach ($messages as $m) {
                    $this->error($m);
                }
            }

            return 1;
        }

        $email = mb_strtolower(trim((string) $data['email']));
        $user = User::query()->withTrashed()->where('email', $email)->first() ?? new User(['email' => $email]);
        if ($user->exists && $user->isCustomer()) {
            $this->error('That email belongs to a customer account. Use a different email for staff.');

            return 1;
        }
        $user->forceFill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'password' => $data['password'],
            'account_type' => User::TYPE_STAFF,
            'is_active' => true,
            'deleted_at' => null,
        ])->save();
        $roleId = (int) Role::query()->where('slug', 'super-admin')->value('id');
        $existing = array_map(fn ($r) => (int) $r->id, $user->roles);
        $user->syncRoles(array_unique(array_merge($existing, [$roleId])));

        $this->info("Super Admin ready: {$user->email}");
        if ($this->option('from-env')) {
            $this->warn('Remove INITIAL_ADMIN_PASSWORD from your .env file now.');
        }

        return 0;
    }
}
