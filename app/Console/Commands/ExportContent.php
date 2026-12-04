<?php

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Date;
use App\Services\ContentTransfer;

/** php bin/innes export-content [file] [--include-demo] */
class ExportContent extends Command
{
    public string $name = 'export-content';

    public string $description = 'Export website content (settings, images, branches, services, products, articles) to one file. Args: [file] [--include-demo]';

    public function handle(): int
    {
        $path = $this->argument(0) ?: BASE_PATH.'/storage/app/innes-content-'.Date::now()->format('Y-m-d-His').'.json.gz';
        $dir = dirname($path);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true)) {
            $this->error("Folder not found: {$dir}");

            return 1;
        }
        if (file_put_contents($path, app(ContentTransfer::class)->exportFile((bool) $this->option('include-demo'))) === false) {
            $this->error("Could not write {$path}");

            return 1;
        }
        $this->info('Content exported to '.$path.' ('.round(filesize($path) / 1024 / 1024, 1).' MB).');

        return 0;
    }
}
