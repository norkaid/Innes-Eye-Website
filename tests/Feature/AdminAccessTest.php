<?php

namespace Tests\Feature;

use Tests\Support\Factory;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    private const MODULES = [
        'appointments' => '/admin/appointments',
        'enquiries' => '/admin/enquiries',
        'customers' => '/admin/customers',
        'services' => '/admin/services',
        'products' => '/admin/products',
        'categories' => '/admin/categories',
        'branches' => '/admin/branches',
        'articles' => '/admin/articles',
        'staff' => '/admin/staff',
        'settings' => '/admin/settings',
        'reports' => '/admin/reports',
        'activity' => '/admin/activity',
    ];

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        foreach (self::MODULES as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_customers_cannot_access_admin(): void
    {
        $customer = Factory::user();
        $this->actingAs($customer)->get('/admin')->assertForbidden();
        foreach (self::MODULES as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }
    }

    public function test_inactive_staff_are_signed_out(): void
    {
        $staff = Factory::staff('super-admin', ['is_active' => false]);
        $this->actingAs($staff)->get('/admin')->assertRedirect('/login');
        $this->assertNull($this->session()->get('auth_user_id'), 'Expected to be signed out.');
    }

    public static function roleMatrix(): array
    {
        return [
            'super admin' => ['super-admin', array_keys(self::MODULES)],
            'administrator' => ['administrator', ['appointments', 'enquiries', 'customers', 'services', 'products', 'categories', 'branches', 'articles', 'settings', 'reports', 'activity']],
            'receptionist' => ['receptionist', ['appointments', 'enquiries', 'customers']],
            'content manager' => ['content-manager', ['services', 'products', 'categories', 'articles']],
        ];
    }

    /** One test per role (PHPUnit's data provider). */
    public function test_each_role_reaches_only_permitted_modules(): void
    {
        foreach (self::roleMatrix() as $case => [$role, $allowed]) {
            $user = $this->staff($role);
            $this->actingAs($user)->get('/admin')->assertOk();

            foreach (self::MODULES as $module => $url) {
                $response = $this->actingAs($user)->get($url);
                $expected = in_array($module, $allowed, true) ? 200 : 403;
                $this->assertSame($expected, $response->status(), "[{$case}] {$url}: expected {$expected}, got {$response->status()}.");
            }
        }
    }

    public function test_sidebar_only_lists_permitted_modules(): void
    {
        $this->actingAs($this->staff('content-manager'))->get('/admin')
            ->assertSee('Health articles')->assertDontSee('href="'.url('/admin/appointments').'"', false)->assertDontSee('Staff &amp; roles', false);
    }

    public function test_dashboard_figures_come_from_real_records(): void
    {
        $this->freezeMonday();
        [$branch, $service] = Factory::branchWithService();
        for ($i = 0; $i < 3; $i++) {
            Factory::appointment(['branch_id' => $branch->id, 'service_id' => $service->id]);
        }

        $html = $this->actingAs($this->staff('receptionist'))->get('/admin')->assertOk()->content();
        $label = strpos($html, 'Requests awaiting review');
        $this->assertNotSame(false, $label, 'Expected the "Requests awaiting review" figure.');
        $this->assertTrue((bool) preg_match('/^\s*<\/p>\s*<p class="mt-1 text-3xl font-bold text-navy">3<\/p>/', substr($html, $label + strlen('Requests awaiting review'))), 'Expected the figure 3 after the label.');
        // Content managers don't see appointment figures at all.
        $this->actingAs($this->staff('content-manager'))->get('/admin')->assertDontSee('Requests awaiting review');
    }

    public function test_report_export_requires_permission_and_has_no_personal_data(): void
    {
        $this->freezeMonday();
        [$branch, $service] = Factory::branchWithService();
        Factory::appointment(['branch_id' => $branch->id, 'service_id' => $service->id, 'customer_name' => 'Private Person', 'customer_email' => 'private@example.com']);

        $this->actingAs($this->staff('receptionist'))->get('/admin/reports/export')->assertForbidden();
        $csv = $this->actingAs($this->staff('administrator'))->get('/admin/reports/export')->assertOk()->content();
        $this->assertStringContainsString($branch->name, $csv);
        $this->assertStringNotContainsString('Private Person', $csv);
        $this->assertStringNotContainsString('private@example.com', $csv);
    }

    public function test_every_admin_operations_page_renders(): void
    {
        $this->freezeMonday();
        $super = $this->staff('super-admin');
        $customer = Factory::user();
        $a = Factory::appointment(['user_id' => $customer->id]);
        $today = Factory::appointment();
        $today->forceFill(['status' => \App\Enums\AppointmentStatus::Confirmed, 'confirmed_start_at' => \App\Core\Date::now()->addHours(2), 'confirmed_end_at' => \App\Core\Date::now()->addHours(3)])->save();
        Factory::enquiry(['user_id' => $customer->id]);
        $member = $this->staff('receptionist');
        $this->actingAs($super);
        app(\App\Services\AuditLogger::class)->log('customer.updated', $customer, ['fields' => ['phone']]);
        $html = $this->get('/admin')->assertOk()->assertSee('Recent administrative activity')->assertSee('customer updated')
            ->assertSee("Today's confirmed appointments", false)->assertSee('Recent enquiries')->assertSee('A question')->content();
        $this->assertStringContainsString('Oldest requests awaiting review', $html);
        $this->get("/admin/customers/{$customer->id}")->assertOk()->assertSee($a->reference_code)->assertSee('A question');
        $this->get('/admin/activity')->assertOk()->assertSee('customer.updated')->assertSee('{"fields":["phone"]}');
        foreach (\App\Core\DB::select("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name NOT IN ('sessions', 'password_reset_tokens', 'rate_limits')") as $row) {
            $this->get('/admin/database/'.$row->t)->assertOk();
        }
        foreach (['/admin', '/admin/customers', '/admin/customers?q=Test', "/admin/customers/{$customer->id}", "/admin/customers/{$customer->id}/edit",
            '/admin/staff', '/admin/staff/create', "/admin/staff/{$member->id}/edit", "/admin/staff/{$super->id}/edit",
            '/admin/reports', '/admin/reports?from=2026-01-01&to=2026-12-31', '/admin/activity', '/admin/database', '/admin/database/users', '/admin/password'] as $url) {
            $this->get($url)->assertOk();
        }
        // Route model binding: missing records and the wrong account type are 404.
        $this->get('/admin/customers/999999')->assertNotFound();
        $this->get("/admin/customers/{$member->id}")->assertNotFound();
        $this->get("/admin/staff/{$customer->id}/edit")->assertNotFound();
    }
}
