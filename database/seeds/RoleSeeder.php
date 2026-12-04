<?php

namespace Database\Seeds;

use App\Models\Role;

/** Creates or updates the staff roles defined in config/innes.php. Safe to run repeatedly. */
class RoleSeeder
{
    public function run(): void
    {
        foreach (config('innes.roles') as $slug => $role) {
            Role::updateOrCreate(['slug' => $slug], [
                'name' => $role['name'],
                'description' => $role['description'],
                'rank' => $role['rank'],
            ]);
        }
    }
}
