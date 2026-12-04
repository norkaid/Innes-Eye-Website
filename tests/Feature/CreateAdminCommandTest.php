<?php

namespace Tests\Feature;

use App\Console\Commands\CreateAdmin;
use App\Core\Config;
use App\Models\User;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    private function runFromEnv(array $admin): int
    {
        $previous = config('innes.initial_admin');
        Config::set('innes.initial_admin', $admin);
        ob_start();
        try {
            return (new CreateAdmin())->run(['--from-env']);
        } finally {
            ob_end_clean();
            Config::set('innes.initial_admin', $previous);
        }
    }

    public function test_creates_super_admin_from_environment(): void
    {
        $this->assertSame(0, $this->runFromEnv(['email' => 'owner@example.com', 'password' => 'Very-Strong-Pass-2026', 'first_name' => 'Site', 'last_name' => 'Owner']));

        $users = User::query()->where('email', 'owner@example.com')->get();
        $this->assertCount(1, $users);
        $this->assertTrue($users[0]->isSuperAdmin());
    }

    public function test_rejects_weak_or_missing_password(): void
    {
        $this->assertSame(1, $this->runFromEnv(['email' => 'owner@example.com', 'password' => 'short', 'first_name' => 'A', 'last_name' => 'B']));
        $this->assertDatabaseMissing('users', ['email' => 'owner@example.com']);
    }
}
