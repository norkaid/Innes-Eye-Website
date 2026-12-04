<?php

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\DB;
use App\Core\Middleware;
use App\Models\Product;
use App\Services\Mailer;
use App\Services\PaystackClient;
use App\Services\Settings;
use App\Services\ShopService;
use App\Services\SmsService;

/**
 * Plain-language check-up of the settings that switch features on (never prints secret values).
 *
 *   php bin/innes doctor
 */
class Doctor extends Command
{
    public string $name = 'doctor';

    public string $description = 'Check the set-up: app key, database, payments, shop, deposits, SMS, email, folders and PHP';

    private int $problems = 0;

    public function handle(): int
    {
        $this->problems = 0;
        $paystack = app(PaystackClient::class);
        $shop = app(ShopService::class);
        $sms = app(SmsService::class);
        $settings = app(Settings::class);
        $envFile = BASE_PATH.'/.env';

        $this->info('Project');
        $this->line('  Folder:  '.BASE_PATH);
        $this->line('  .env:    '.(is_file($envFile) ? $envFile : 'MISSING'));
        $this->line('  PHP:     '.PHP_VERSION);
        if (str_contains(strtolower(BASE_PATH), 'onedrive')) {
            $this->bad('The project is inside OneDrive.', 'Use a copy outside OneDrive (e.g. C:\\Users\\<you>\\source\\repos\\inneseye).');
        }
        if (! is_file($envFile)) {
            $this->bad('There is no .env file.', 'Copy .env.example to .env and fill it in.');
        }
        if (! filled(config('app.key'))) {
            $this->bad('APP_KEY is empty, so sign-in sessions and signed links are not secure.', 'Run: php bin/innes key:generate');
        } else {
            $this->ok('APP_KEY is set.');
        }
        if (config('app.env') === 'production' && config('app.debug')) {
            $this->bad('APP_DEBUG=true on a live site shows error details to visitors.', 'Set APP_DEBUG=false in .env.');
        } else {
            $this->ok('Environment: '.config('app.env').(config('app.debug') ? ' (debug on)' : ''));
        }

        $this->line();
        $this->info('Database');
        try {
            DB::pdo();
            $this->ok('mysql: '.DB::scalar('SELECT DATABASE()'));
            if (! DB::hasTable('users') || ! DB::hasTable('schema_migrations')) {
                $this->bad('The tables have not been created yet.', 'Run: php bin/innes migrate');
            } else {
                $applied = DB::table('schema_migrations')->pluck('migration');
                $pending = array_values(array_filter(
                    array_map('basename', glob(BASE_PATH.'/database/migrations/*.sql') ?: []),
                    fn ($f) => ! in_array($f, $applied, true)
                ));
                if ($pending) {
                    $this->bad('The database is missing newer changes ('.implode(', ', $pending).').', 'Run: php bin/innes migrate');
                } else {
                    $this->ok('All tables are up to date.');
                }
            }
        } catch (\Throwable $e) {
            $this->bad('Cannot open the database: '.mb_substr($e->getMessage(), 0, 120), 'Check the DB_ lines in .env.');
        }

        $this->line();
        $this->info('Payments (Paystack)');
        if ($paystack->configured()) {
            $this->ok('Secret key found ('.($paystack->isTestMode() ? 'TEST mode – no real money' : 'LIVE mode – real money').').');
            if (! str_starts_with((string) config('services.paystack.secret_key'), 'sk_')) {
                $this->bad('The secret key does not start with sk_.', 'Copy the SECRET key (sk_test_...), not the public key (pk_test_...).');
            }
        } else {
            $raw = is_file($envFile) ? (string) @file_get_contents($envFile) : '';
            $inFile = str_contains($raw, 'PAYSTACK_SECRET_KEY=') || str_contains($raw, 'PAYSTACK_PRIVATE_KEY=');
            $this->bad(
                'No Paystack secret key is loaded, so the cart and the appointment deposit are hidden.',
                $inFile ? 'The line is in .env but empty. Make it PAYSTACK_SECRET_KEY=sk_test_... (no spaces or quotes), then restart the site.'
                    : 'Add PAYSTACK_SECRET_KEY=sk_test_... to '.$envFile.' (Paystack dashboard -> Settings -> API Keys & Webhooks -> Test Secret Key), then restart the site.'
            );
        }

        $this->line();
        $this->info('Shop');
        try {
            if ($shop->enabled()) {
                $buyable = count(array_filter(Product::query()->get(), fn (Product $p) => $p->canBeBought()));
                $this->ok("Shop is on. Products customers can buy now: {$buyable}.");
                if ($buyable === 0) {
                    $this->hint('Give a published product a price (Admin -> Products -> Edit).');
                }
            } else {
                $this->bad('Shop is hidden.', config('innes.features.shop') ? 'Fix the Paystack key above.' : 'Set FEATURE_SHOP=true in .env.');
            }

            $this->line();
            $this->info('Appointment deposit');
            $charges = $shop->appointmentCharges(null);
            if ($shop->appointmentPaymentsEnabled() && $charges['deposit'] > 0) {
                $this->ok("Customers pay {$charges['percent']}% of ".ShopService::money($charges['fee']).' = '.ShopService::money($charges['deposit']).' when booking.');
            } else {
                $reason = ! config('innes.features.appointment_payments') ? 'Set FEATURE_APPOINTMENT_PAYMENTS=true in .env.'
                    : (! $paystack->configured() ? 'Fix the Paystack key above.' : 'Set the consultation fee and deposit % in Admin -> Settings -> Appointment rules (deposit is '.$charges['percent'].'%).');
                $this->bad('No deposit is asked when booking.', $reason);
            }
        } catch (\Throwable $e) {
            $this->bad('Could not read the shop settings: '.mb_substr($e->getMessage(), 0, 120), 'Fix the database first.');
        }

        $this->line();
        $this->info('Customer messages');
        $driver = $sms->driver() ?: 'off';
        $senderId = (string) config('services.sms.sender_id');
        if ($sms->delivers() && ! preg_match('/^[A-Za-z0-9]{1,11}$/', $senderId)) {
            $this->bad('SMS sender ID "'.$senderId.'" is not valid.', 'Use 1-11 letters or numbers with no spaces, exactly as approved in Arkesel, e.g. SMS_SENDER_ID=InnesEye');
        } elseif ($sms->delivers()) {
            $this->ok("SMS provider: {$driver}, sender ID {$senderId}.");
        } else {
            $this->bad("SMS: {$driver} – texts are ".($driver === 'log' ? 'only written to storage/logs/app.log' : 'not sent').'.', 'Run php bin/innes setup-notifications, or set SMS_DRIVER=arkesel (or hubtel/twilio) and its key in .env – see README "SMS and email notifications".');
        }
        try {
            if (! $settings->bool('notify_customer_sms')) {
                $this->hint('Customer SMS is switched off in Admin -> Settings.');
            }
        } catch (\Throwable) {
        }
        $mailer = app(Mailer::class)->driver();
        if (in_array($mailer, ['log', 'array', ''], true)) {
            $this->bad('Email: '.($mailer ?: 'off').' – emails are '.($mailer === '' ? 'not sent' : 'only written to the log').'.', 'Run php bin/innes setup-notifications, or set MAIL_MAILER=smtp and the MAIL_ lines in .env – see README "SMS and email notifications".');
        } else {
            $this->ok("Email: {$mailer} via ".config('mail.host').'.');
        }

        $this->line();
        $this->info('Folders');
        foreach (['storage/logs', 'storage/sessions', 'storage/cache'] as $dir) {
            $path = BASE_PATH.'/'.$dir;
            if (is_dir($path) && is_writable($path)) {
                $this->ok("{$dir} is writable.");
            } else {
                $this->bad("{$dir} ".(is_dir($path) ? 'is not writable' : 'is missing').'.', "Create the folder and let the web server write to it (e.g. chmod 775 {$dir}).");
            }
        }

        $this->line();
        $this->info('PHP');
        $neededKb = (int) config('innes.uploads.max_kb', 10240);
        $upload = Middleware::iniBytes((string) ini_get('upload_max_filesize'));
        $post = Middleware::iniBytes((string) ini_get('post_max_size'));
        $neededBytes = $neededKb * 1024;
        if (($upload > 0 && $upload < $neededBytes) || ($post > 0 && $post < $neededBytes)) {
            $this->bad('PHP upload limits are lower than the '.round($neededKb / 1024, 1).' MB photos the site accepts (upload_max_filesize='.ini_get('upload_max_filesize').', post_max_size='.ini_get('post_max_size').').',
                'Raise upload_max_filesize and post_max_size (e.g. 16M and 20M) in php.ini or the hosting panel.');
        } else {
            $this->ok('Upload limits: upload_max_filesize='.ini_get('upload_max_filesize').', post_max_size='.ini_get('post_max_size').'.');
        }
        $missing = array_values(array_filter(['pdo_mysql', 'gd', 'mbstring', 'openssl', 'curl', 'fileinfo', 'zlib'], fn ($ext) => ! extension_loaded($ext)));
        if ($missing) {
            $this->bad('Missing PHP extensions: '.implode(', ', $missing).'.', 'Switch them on in php.ini or the hosting panel (PHP extensions / "Select PHP version").');
        } else {
            $this->ok('PHP extensions: pdo_mysql, gd, mbstring, openssl, curl, fileinfo, zlib.');
        }

        $this->line();
        $this->problems === 0 ? $this->info('Everything is set up.') : $this->warn("{$this->problems} thing(s) to fix – see the -> lines above.");

        return 0;
    }

    private function ok(string $text): void
    {
        $this->line('  '.$this->colour('[OK]', '32').' '.$text);
    }

    private function bad(string $text, string $fix): void
    {
        $this->problems++;
        $this->line('  '.$this->colour('[FIX]', '31').' '.$text);
        $this->hint($fix);
    }

    private function hint(string $text): void
    {
        $this->line('      '.$this->colour('-> '.$text, '33'));
    }

    private function colour(string $text, string $code): string
    {
        return \App\Console\posix_isatty_safe() ? "\033[{$code}m{$text}\033[0m" : $text;
    }
}
