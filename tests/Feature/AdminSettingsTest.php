<?php

namespace Tests\Feature;

use App\Core\Config;
use App\Core\Http;
use App\Services\Settings;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    public function test_settings_sections_are_permission_checked(): void
    {
        $admin = $this->staff('administrator');
        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertSee('Business details')->assertDontSee('Appointment rules');
        $this->actingAs($admin)->put('/admin/settings', ['section' => 'general', 'business_name' => 'Innes Eye & Visioncare Centre', 'contact_phone' => '+233 30 000 0000'])->assertSessionHasNoErrors();
        $this->assertSame('+233 30 000 0000', app(Settings::class)->get('contact_phone'));
        $this->actingAs($admin)->put('/admin/settings', ['section' => 'system', 'booking_lead_time_hours' => 0, 'booking_window_days' => 10, 'slot_duration_minutes' => 30, 'slot_capacity' => 5, 'cancellation_cutoff_hours' => 0])->assertForbidden();
        $this->actingAs($admin)->put('/admin/settings', ['section' => 'general', 'business_name' => 'X', 'facebook_url' => 'http://insecure.example'])->assertSessionHasErrors('facebook_url');

        $super = $this->staff('super-admin');
        $this->actingAs($super)->get('/admin/settings')->assertOk()->assertSee('Appointment rules')->assertSee('Check customer notifications');
        $this->actingAs($super)->put('/admin/settings', ['section' => 'system', 'booking_lead_time_hours' => 2, 'booking_window_days' => 30, 'slot_duration_minutes' => 15, 'slot_capacity' => 2, 'cancellation_cutoff_hours' => 12, 'notify_customer_emails' => '0'])->assertSessionHasNoErrors();
        $this->assertSame(15, app(Settings::class)->int('slot_duration_minutes'));
        $this->assertFalse(app(Settings::class)->bool('notify_customer_emails'));
        // Delivery cannot be switched on: the shop is pickup only.
        $this->actingAs($super)->get('/admin/settings')->assertSee('Pickup only')->assertDontSee('Offer delivery');
        $this->actingAs($super)->put('/admin/settings', ['section' => 'shop', 'shop_delivery_enabled' => '1', 'shop_delivery_fee' => '25'])->assertSessionHasNoErrors();
        $this->assertFalse(app(Settings::class)->bool('shop_delivery_enabled'));

        $this->actingAs($this->staff('content-manager'))->get('/admin/settings')->assertForbidden();
    }

    public function test_settings_test_button_reports_honestly(): void
    {
        Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
        Config::set('services.sms.driver', 'arkesel');
        Config::set('services.sms.arkesel_key', 'k');
        $super = $this->staff('super-admin');
        $this->actingAs($super)->post('/admin/settings/test-notification', ['test_email' => 'me@example.com', 'test_phone' => '0241234567'])->assertRedirect('/admin/settings');
        $message = (string) $this->session()->getFlash('success');
        $this->assertStringContainsString('Test email sent', $message);
        $this->assertStringContainsString('Test SMS sent', $message);
        $this->assertSame('me@example.com', $this->sentMail()[0]['to']);

        Config::set('services.sms.driver', 'log');
        Config::set('mail.mailer', 'log');
        $this->actingAs($super)->post('/admin/settings/test-notification', ['test_email' => 'me@example.com', 'test_phone' => '0241234567']);
        $this->assertStringContainsString('app.log only', (string) $this->session()->getFlash('success'));

        $this->actingAs($super)->post('/admin/settings/test-notification', [])->assertSessionHasErrors('test_email');
        $this->actingAs($this->staff('administrator'))->post('/admin/settings/test-notification', ['test_email' => 'me@example.com'])->assertForbidden();
    }
}
