<?php

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Migrator;

class Migrate extends Command
{
    public string $name = 'migrate';

    public string $description = 'Create the tables, or apply new database changes (keeps your data). --fresh erases everything first';

    public function handle(): int
    {
        if ($this->option('fresh')) {
            if (config('app.env') === 'production' && ! $this->option('force')) {
                $this->error('Refusing to erase a production database. Add --force if you are certain.');

                return 1;
            }
            if (! $this->option('force') && ! $this->confirm('This ERASES every table and all data in '.config('database.database').'. Continue?')) {
                return 1;
            }
            Migrator::dropAll();
            $this->warn('All tables dropped.');
        }
        $done = Migrator::migrate();
        foreach ($done as $line) {
            $this->info($line);
        }
        if (! $done) {
            $this->line('Nothing to do: the database is up to date.');
        }

        return 0;
    }
}
