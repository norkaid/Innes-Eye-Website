<?php

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Crypt;

class KeyGenerate extends Command
{
    public string $name = 'key:generate';

    public string $description = 'Create APP_KEY in .env (only if it is empty, unless --force)';

    public function handle(): int
    {
        $file = BASE_PATH.'/.env';
        if (! is_file($file)) {
            $this->error('.env not found. Copy .env.example to .env first.');

            return 1;
        }
        $contents = (string) file_get_contents($file);
        if (preg_match('/^APP_KEY=[^\s#]/m', $contents) && ! $this->option('force')) {
            $this->warn('APP_KEY is already set. Changing it signs everyone out and breaks links already sent. Use --force to replace it.');

            return 0;
        }
        $key = Crypt::generateKey();
        $contents = preg_match('/^APP_KEY=[^\r\n]*/m', $contents)
            ? (string) preg_replace('/^APP_KEY=[^\r\n]*/m', 'APP_KEY='.$key, $contents)
            : "APP_KEY={$key}\n".$contents;
        file_put_contents($file, $contents);
        $this->info('APP_KEY created.');

        return 0;
    }
}
