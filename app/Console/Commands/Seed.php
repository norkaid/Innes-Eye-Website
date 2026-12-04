<?php

namespace App\Console\Commands;

use App\Console\Command;

class Seed extends Command
{
    public string $name = 'db:seed';

    public string $description = 'Create the staff roles; outside production also load the marked demo content';

    public function handle(): int
    {
        (new \Database\Seeds\RoleSeeder())->run();
        $this->info('Roles created or updated.');
        if (config('app.env') === 'production') {
            $this->line('Production: demo content is never loaded.');

            return 0;
        }
        if (is_file(BASE_PATH.'/database/seeds/DemoContentSeeder.php')) {
            (new \Database\Seeds\DemoContentSeeder())->run();
            $this->info('Demo content loaded (DEMO DATA — REPLACE BEFORE PRODUCTION).');
        }

        return 0;
    }
}
