<?php

namespace App\Console\Commands;

use App\Console\Command;
use App\Services\ContentTransfer;
use RuntimeException;

/** php bin/innes import-content <file> [--force] */
class ImportContent extends Command
{
    public string $name = 'import-content';

    public string $description = 'Import website content from an export file (.json.gz). Adds new items and overwrites items with the same web address; deletes nothing. Args: <file> [--force]';

    public function handle(): int
    {
        $path = (string) $this->argument(0, '');
        if ($path === '' || ! is_file($path)) {
            $this->error("File not found: {$path}");

            return 1;
        }
        if (! $this->option('force') && ! $this->confirm('Items with the same web address on this site will be overwritten. Continue?', true)) {
            return 1;
        }

        $transfer = app(ContentTransfer::class);
        try {
            $result = $transfer->import($transfer->readFile((string) file_get_contents($path)));
        } catch (RuntimeException $e) {
            $this->error('Nothing was imported. '.$e->getMessage());

            return 1;
        }

        $this->line(sprintf('%-24s %8s %8s', 'Content', 'Added', 'Updated'));
        foreach ($result as $label => $c) {
            $this->line(sprintf('%-24s %8d %8d', $label, $c['created'], $c['updated']));
        }
        $this->info('Content imported.');

        return 0;
    }
}
