<?php

namespace Tests\Feature;

use App\Core\Config;
use Tests\Support\Factory;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    public function test_csrf_protection_is_active_for_public_forms(): void
    {
        // CSRF is always checked; send a wrong token instead of the session's.
        $this->post('/contact', ['name' => 'x', '_token' => 'wrong'])->assertStatus(419);
        $this->post('/appointments', ['_token' => 'wrong'])->assertStatus(419);
        $this->post('/login', ['_token' => ''])->assertStatus(419);
    }

    public function test_csrf_protection_is_active_for_admin_forms(): void
    {
        $super = $this->staff('super-admin');
        $member = $this->staff('receptionist');
        $this->actingAs($super)->patch("/admin/staff/{$member->id}/status", ['_token' => 'wrong'])->assertStatus(419);
        $this->assertTrue($member->refresh()->is_active);
        $this->actingAs($super)->put('/admin/password', ['_token' => 'wrong', 'current_password' => 'Password-123', 'password' => 'New-Password-2026', 'password_confirmation' => 'New-Password-2026'])->assertStatus(419);
    }

    public function test_forms_include_csrf_tokens(): void
    {
        foreach (['/contact', '/appointments/book', '/login', '/register'] as $url) {
            $this->get($url)->assertOk()->assertSee('name="_token"', false);
        }
        $this->actingAs($this->staff('super-admin'));
        foreach (['/admin/staff/create', '/admin/password'] as $url) {
            $this->get($url)->assertOk()->assertSee('name="_token"', false);
        }
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy');
        // Signed-in pages are never stored by shared caches.
        $this->actingAs($this->staff('super-admin'))->get('/admin')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_public_responses_do_not_expose_internal_data(): void
    {
        $this->freezeMonday();
        [$branch, $service] = Factory::branchWithService();
        $a = Factory::appointment(['branch_id' => $branch->id, 'service_id' => $service->id, 'customer_email' => 'secret-person@example.com']);
        $a->forceFill(['staff_note' => 'TOP-SECRET'])->save();

        $json = $this->getJson("/appointments/availability?branch={$branch->id}&date=2026-03-04")->assertOk();
        $this->assertSame(['slots', 'message'], array_keys($json->json()));

        foreach (['/', '/branches/'.$branch->slug, '/services/'.$service->slug, '/appointments/book', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('secret-person@example.com')->assertDontSee('TOP-SECRET')->assertDontSee($a->reference_code);
        }
    }

    public function test_output_is_escaped(): void
    {
        Factory::service(['name' => '<script>alert(1)</script>Exam', 'short_description' => '<img src=x onerror=alert(1)>']);
        $this->get('/services')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x onerror', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_admin_output_is_escaped(): void
    {
        Factory::user(['first_name' => '<script>alert(1)</script>', 'email' => 'xss@example.com']);
        $this->actingAs($this->staff('administrator'))->get('/admin/customers')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_no_secrets_are_committed(): void
    {
        $root = BASE_PATH;
        $this->assertTrue(is_file($root.'/.env.example'), '.env.example is missing.');
        $gitignore = (string) file_get_contents($root.'/.gitignore');
        $this->assertTrue((bool) preg_match('/^\.env$/m', $gitignore), '.gitignore must list .env');

        $example = (string) file_get_contents($root.'/.env.example');
        $this->assertTrue((bool) preg_match('/^APP_KEY=$/m', $example), 'APP_KEY must be empty in .env.example');
        $this->assertTrue((bool) preg_match('/^(# )?DB_PASSWORD=$/m', $example), 'DB_PASSWORD must be empty in .env.example');
        $this->assertFalse((bool) preg_match('/^(# )?DB_PASSWORD=\S/m', $example), 'DB_PASSWORD must be empty in .env.example');
        $this->assertTrue((bool) preg_match('/^(# )?INITIAL_ADMIN_PASSWORD=$/m', $example), 'INITIAL_ADMIN_PASSWORD must be empty in .env.example');
        foreach (['PAYSTACK_SECRET_KEY', 'ARKESEL_API_KEY', 'HUBTEL_CLIENT_SECRET', 'TWILIO_TOKEN', 'MAIL_PASSWORD'] as $key) {
            $this->assertFalse((bool) preg_match('/^(# )?'.$key.'=\S/m', $example), "{$key} must be empty in .env.example");
        }

        // Project files (what would be committed) must not contain private keys or real-looking keys/tokens.
        // Skipped like the .gitignore does: .env files, logs/sessions/cache, and the tests themselves.
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        $checked = 0;
        foreach ($files as $file) {
            $relative = substr($file->getPathname(), strlen($root) + 1);
            if (preg_match('#^(\.git/|storage/|tests/|node_modules/|vendor/)#', $relative)
                || preg_match('#(^|/)\.env($|\.)#', $relative) && ! str_ends_with($relative, '.env.example')
                || ! $file->isFile() || $file->getSize() > 500000
                || preg_match('/\.(png|jpe?g|gif|webp|ico|woff2?)$/i', $relative)) {
                continue;
            }
            $content = (string) file_get_contents($file->getPathname());
            $this->assertFalse((bool) preg_match('/-----BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY-----/', $content), "Private key found in {$relative}");
            $this->assertFalse((bool) preg_match('/base64:[A-Za-z0-9+\/]{40,}={0,2}/', $content), "Application key found in {$relative}");
            $this->assertFalse((bool) preg_match('/\bsk_(live|test)_[A-Za-z0-9]{20,}/', $content), "Paystack secret key found in {$relative}");
            $checked++;
        }
        $this->assertTrue($checked > 20, 'Expected to scan the project files.');
    }

    public function test_demo_seeder_refuses_to_run_in_production(): void
    {
        $previous = config('app.env');
        Config::set('app.env', 'production');
        try {
            $this->assertThrows(fn () => (new \Database\Seeds\DemoContentSeeder())->run(), \RuntimeException::class);
        } finally {
            Config::set('app.env', $previous);
        }
    }
}
