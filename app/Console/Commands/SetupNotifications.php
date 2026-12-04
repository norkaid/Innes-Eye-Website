<?php

namespace App\Console\Commands;

use App\Console\Command;
use App\Core\Config;
use App\Services\Mailer;
use App\Services\MailMessage;
use App\Services\Settings;
use App\Services\SmsService;

/**
 * Guided set-up of customer SMS and email: asks for the provider details, writes them
 * into .env (keeping every other line), reloads the settings and sends a test.
 * Secrets are typed hidden and never printed.
 *
 *   php bin/innes setup-notifications
 */
class SetupNotifications extends Command
{
    public string $name = 'setup-notifications';

    public string $description = 'Set up customer SMS (Arkesel/Hubtel) and email (Gmail/Hostinger) step by step and send a test';

    /** The .env file to write (tests point this at a temporary file). */
    public ?string $envPath = null;

    public function handle(): int
    {
        $envPath = $this->envPath ?? BASE_PATH.'/.env';
        if (! is_file($envPath)) {
            $this->error('No .env file found in '.dirname($envPath).'. Copy .env.example to .env first.');

            return 1;
        }
        $values = [];

        $this->info('Step 1 of 3: SMS');
        $sms = $this->choice('Which SMS provider do you use?', ['arkesel', 'hubtel', 'skip (keep current SMS settings)'], '0');
        if ($sms === 'arkesel') {
            $this->line('  In Arkesel: SMS > Sender IDs (request e.g. InnesEye) and Settings/Developers > API keys (copy the SMS API key).');
            $values['SMS_DRIVER'] = 'arkesel';
            $values['ARKESEL_API_KEY'] = $this->askRequired('Arkesel SMS API key (typing is hidden)', secret: true);
            $values['SMS_SENDER_ID'] = $this->senderId();
        } elseif ($sms === 'hubtel') {
            $values['SMS_DRIVER'] = 'hubtel';
            $values['HUBTEL_CLIENT_ID'] = $this->askRequired('Hubtel client ID');
            $values['HUBTEL_CLIENT_SECRET'] = $this->askRequired('Hubtel client secret (typing is hidden)', secret: true);
            $values['SMS_SENDER_ID'] = $this->senderId();
        }

        $this->line();
        $this->info('Step 2 of 3: Email');
        $mail = $this->choice('Which mailbox sends the emails?', ['gmail', 'hostinger', 'skip (keep current email settings)'], '0');
        if ($mail !== 'skip (keep current email settings)') {
            if ($mail === 'gmail') {
                $this->line('  Gmail needs an APP PASSWORD (Google Account > Security > 2-Step Verification on > App passwords), not your normal password.');
            }
            do {
                $address = $this->askRequired('Email address that sends the messages');
                $validAddress = filter_var($address, FILTER_VALIDATE_EMAIL) !== false;
                if (! $validAddress) {
                    $this->warn('  Type only the email address, e.g. name@gmail.com.');
                }
            } while (! $validAddress);
            $values += [
                'MAIL_MAILER' => 'smtp',
                'MAIL_SCHEME' => 'smtps',
                'MAIL_HOST' => $mail === 'gmail' ? 'smtp.gmail.com' : 'smtp.hostinger.com',
                'MAIL_PORT' => '465',
                'MAIL_USERNAME' => $address,
                'MAIL_PASSWORD' => str_replace(' ', '', $this->askRequired($mail === 'gmail' ? '16-character app password (typing is hidden)' : 'Mailbox password (typing is hidden)', secret: true)),
                'MAIL_FROM_ADDRESS' => $address,
                'MAIL_FROM_NAME' => (string) app(Settings::class)->get('business_name'),
            ];
        }

        if (! $values) {
            $this->warn('Nothing changed.');

            return 0;
        }

        self::writeEnv($envPath, $values);
        $this->line();
        $this->info('Saved to .env: '.implode(', ', array_keys($values)).'.');

        // Switch customer messages on in Admin > Settings.
        $settings = app(Settings::class);
        $settings->put(array_filter([
            'notify_customer_sms' => isset($values['SMS_DRIVER']) ? true : null,
            'notify_customer_emails' => isset($values['MAIL_MAILER']) ? true : null,
        ], fn ($v) => $v !== null));

        $this->line();
        $this->info('Step 3 of 3: Test');
        $this->reloadConfig($values);
        if (isset($values['SMS_DRIVER']) && ($phone = $this->askValid('Send a test SMS to which phone number? (leave empty to skip)', fn ($v) => SmsService::normalise($v) !== null, 'Type only a phone number, e.g. 024 123 4567.'))) {
            try {
                app(SmsService::class)->send($phone, $settings->get('business_name').': test message. SMS notifications are working.');
                $this->info('  Test SMS sent. Check your phone. (If it does not arrive, the sender ID may still be awaiting approval or the account may have no credit.)');
            } catch (\Throwable $e) {
                $this->error('  SMS failed: '.$e->getMessage());
            }
        }
        if (isset($values['MAIL_MAILER']) && ($email = $this->askValid('Send a test email to which address? (leave empty to skip)', fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) !== false, 'Type only an email address, e.g. name@gmail.com (not a password).'))) {
            try {
                app(Mailer::class)->send($email, $this->testMessage());
                $this->info('  Test email sent. Check the inbox and spam folder.');
            } catch (\Throwable $e) {
                $this->error('  Email failed: '.mb_substr($e->getMessage(), 0, 200));
            }
        }

        $this->line();
        $this->line('Done. Restart the site if it is running locally (Ctrl+C, then php -S localhost:8000 server.php). A live server reads the new .env on the next request; run php bin/innes doctor to check.');

        return 0;
    }

    /**
     * Sets KEY=value lines in an .env file: replaces existing (uncommented) lines, appends new
     * ones, and leaves everything else untouched.
     *
     * @param  array<string,string>  $values
     */
    public static function writeEnv(string $path, array $values): void
    {
        $lines = preg_split('/\r\n|\n/', (string) file_get_contents($path)) ?: [];
        foreach ($values as $key => $value) {
            $value = str_replace(["\r", "\n"], '', (string) $value);
            $line = $key.'='.self::envValue($value);
            $found = false;
            foreach ($lines as $i => $existing) {
                if (preg_match('/^\s*'.preg_quote($key, '/').'\s*=/', $existing)) {
                    $lines[$i] = $line;
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $lines[] = $line;
            }
        }
        file_put_contents($path, rtrim(implode(PHP_EOL, $lines)).PHP_EOL);
    }

    /**
     * Quotes a value when needed so App\Core\Env reads it back unchanged. That reader ends a quoted
     * value at the next matching quote and has no escapes, so a value containing " is single-quoted.
     */
    private static function envValue(string $value): string
    {
        if (! preg_match('/[\s#"\'$]/', $value)) {
            return $value;
        }
        if (! str_contains($value, '"')) {
            return '"'.$value.'"';
        }
        if (! str_contains($value, "'")) {
            return "'".$value."'";
        }

        return '"'.str_replace('"', '', $value).'"';
    }

    /** Apply the new values to this running command, so the test uses them. */
    private function reloadConfig(array $values): void
    {
        $map = [
            'SMS_DRIVER' => 'services.sms.driver', 'SMS_SENDER_ID' => 'services.sms.sender_id', 'ARKESEL_API_KEY' => 'services.sms.arkesel_key',
            'HUBTEL_CLIENT_ID' => 'services.sms.hubtel_client_id', 'HUBTEL_CLIENT_SECRET' => 'services.sms.hubtel_client_secret',
            'MAIL_MAILER' => 'mail.mailer', 'MAIL_SCHEME' => 'mail.scheme', 'MAIL_HOST' => 'mail.host',
            'MAIL_PORT' => 'mail.port', 'MAIL_USERNAME' => 'mail.username', 'MAIL_PASSWORD' => 'mail.password',
            'MAIL_FROM_ADDRESS' => 'mail.from.address', 'MAIL_FROM_NAME' => 'mail.from.name',
        ];
        foreach ($values as $key => $value) {
            if (isset($map[$key])) {
                Config::set($map[$key], $key === 'MAIL_PORT' ? (int) $value : $value);
            }
        }
    }

    private function testMessage(): MailMessage
    {
        if (class_exists(\App\Notifications\TestNotification::class)) {
            return (new \App\Notifications\TestNotification())->toMail();
        }

        return (new MailMessage())
            ->subject('Test email from '.app(Settings::class)->get('business_name'))
            ->line('This is a test. Customer email notifications are working.');
    }

    /** Asks until the answer is valid or empty (empty = skip). */
    private function askValid(string $question, \Closure $valid, string $hint): ?string
    {
        while (true) {
            $answer = trim($this->ask($question));
            if ($answer === '' || $valid($answer)) {
                return $answer === '' ? null : $answer;
            }
            $this->warn('  '.$hint);
        }
    }

    private function senderId(): string
    {
        do {
            $id = $this->ask('Approved sender ID (max 11 letters/numbers, e.g. InnesEye)', 'InnesEye');
            $valid = (bool) preg_match('/^[A-Za-z0-9]{1,11}$/', $id);
            if (! $valid) {
                $this->warn('  Use 1-11 letters or numbers, no spaces (e.g. InnesEye) - exactly as approved in Arkesel.');
            }
        } while (! $valid);

        return $id;
    }

    private function askRequired(string $question, bool $secret = false): string
    {
        do {
            if (feof($this->input)) {
                throw new \RuntimeException('No answer given for: '.$question);
            }
            $answer = trim($secret ? $this->secret($question) : $this->ask($question));
        } while ($answer === '');

        return $answer;
    }
}
