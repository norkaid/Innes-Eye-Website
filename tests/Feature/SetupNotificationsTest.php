<?php

namespace Tests\Feature;

use App\Console\Commands\SetupNotifications;
use App\Core\Config;
use App\Core\Env;
use App\Core\Http;
use App\Services\Settings;
use Tests\TestCase;

class SetupNotificationsTest extends TestCase
{
    public function test_write_env_replaces_and_appends_without_touching_other_lines(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($path, "APP_NAME=Innes\nMAIL_MAILER=log\n# SMS_DRIVER=old-comment\nDB_CONNECTION=sqlite\n");

        SetupNotifications::writeEnv($path, ['MAIL_MAILER' => 'smtp', 'SMS_DRIVER' => 'arkesel', 'MAIL_FROM_NAME' => 'Innes Eye & Visioncare']);
        $env = (string) file_get_contents($path);

        $this->assertStringContainsString("APP_NAME=Innes\nMAIL_MAILER=smtp\n# SMS_DRIVER=old-comment\nDB_CONNECTION=sqlite\n", $env);
        $this->assertStringContainsString("SMS_DRIVER=arkesel\n", $env);
        $this->assertStringContainsString('MAIL_FROM_NAME="Innes Eye & Visioncare"', $env);
        $this->assertSame(1, substr_count($env, 'MAIL_MAILER='));
        unlink($path);
    }

    public function test_written_values_are_read_back_unchanged(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($path, "APP_NAME=Innes\n");
        SetupNotifications::writeEnv($path, ['T_SPACES' => 'Innes Eye & Visioncare', 'T_QUOTE' => 'say "hi" # now', 'T_PLAIN' => 'abc123']);
        Env::load($path);
        $this->assertSame('Innes Eye & Visioncare', Env::get('T_SPACES'));
        $this->assertSame('say "hi" # now', Env::get('T_QUOTE'));
        $this->assertSame('abc123', Env::get('T_PLAIN'));
        foreach (['T_SPACES', 'T_QUOTE', 'T_PLAIN'] as $k) {
            Env::set($k, null);
        }
        unlink($path);
    }

    public function test_guided_setup_writes_env_and_sends_test_sms(): void
    {
        Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
        $env = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($env, "APP_NAME=Innes\nMAIL_MAILER=log\n");
        $savedMail = config('mail');
        $savedServices = config('services');

        $answers = implode("\n", [
            'arkesel',                 // Which SMS provider do you use?
            'ark-key-123',             // Arkesel SMS API key (typing is hidden)
            'InnesEye',                // Approved sender ID
            'gmail',                   // Which mailbox sends the emails?
            'inneseyecare@gmail.com',  // Email address that sends the messages
            'abcd efgh ijkl mnop',     // 16-character app password (typing is hidden)
            'hello welcome',           // Send a test SMS to which phone number? (invalid)
            '024 123 4567',            // ... valid
            'not-an-address',          // Send a test email to which address? (invalid)
            '',                        // ... skip
        ])."\n";
        $input = fopen('php://memory', 'r+');
        fwrite($input, $answers);
        rewind($input);

        $command = new SetupNotifications();
        $command->envPath = $env;
        ob_start();
        try {
            $status = $command->run([], $input);
        } finally {
            $output = (string) ob_get_clean();
            fclose($input);
        }

        try {
            $this->assertSame(0, $status);
            $this->assertStringContainsString('Which SMS provider do you use?', $output);
            $this->assertStringContainsString('Type only a phone number', $output);
            $this->assertStringContainsString('Type only an email address', $output);
            $this->assertStringContainsString('Test SMS sent', $output);
            $this->assertStringNotContainsString('ark-key-123', $output, 'Secrets must never be printed.');
            $this->assertStringNotContainsString('abcdefghijklmnop', $output, 'Secrets must never be printed.');

            $written = (string) file_get_contents($env);
            $this->assertStringContainsString('SMS_DRIVER=arkesel', $written);
            $this->assertStringContainsString('ARKESEL_API_KEY=ark-key-123', $written);
            $this->assertStringContainsString('MAIL_HOST=smtp.gmail.com', $written);
            $this->assertStringContainsString('MAIL_PASSWORD=abcdefghijklmnop', $written);
            $this->assertSame(1, substr_count($written, 'MAIL_MAILER='));
            $this->assertTrue(Http::assertSent(fn (array $r) => ($r['data']['recipients'] ?? null) === ['233241234567'] && ($r['headers']['api-key'] ?? null) === 'ark-key-123'));
            $this->assertCount(1, Http::recorded());
            $this->assertSame([], $this->sentMail(), 'No test email when the question is skipped.');

            $settings = app(Settings::class);
            $settings->flush();
            $this->assertTrue($settings->bool('notify_customer_sms'));
            $this->assertTrue($settings->bool('notify_customer_emails'));
        } finally {
            Config::set('mail', $savedMail);
            Config::set('services', $savedServices);
            @unlink($env);
        }
    }

    public function test_missing_env_file_fails(): void
    {
        $command = new SetupNotifications();
        $command->envPath = sys_get_temp_dir().'/does-not-exist-'.uniqid().'.env';
        $input = fopen('php://memory', 'r+');
        $this->assertSame(1, $command->run([], $input));
        fclose($input);
    }
}
