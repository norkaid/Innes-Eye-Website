<?php

namespace Tests\Feature;

use App\Models\AccountNotification;
use Tests\Feature\Concerns\BooksAppointments;
use Tests\Support\Factory;
use Tests\TestCase;

/** Appointment parts of the original AccountNotificationsTest (the order part is in OrderNotificationsTest). */
class AccountNotificationsTest extends TestCase
{
    use BooksAppointments;

    public function test_customer_sees_appointment_updates_in_their_account(): void
    {
        $this->freezeMonday();
        [$branch, $service] = $this->branchWithService();
        $customer = Factory::user(['first_name' => 'Ama']);

        $this->actingAs($customer)->post('/appointments', $this->bookingPayload($branch, $service));
        $a = $this->soleAppointment();
        $this->assertSame($customer->id, $a->user_id);

        $this->actingAs($this->staff('receptionist'))->patch("/admin/appointments/{$a->reference_code}", [
            'status' => 'confirmed', 'start_date' => $a->requested_date->toDateString(), 'start_time' => substr($a->requested_time, 0, 5), 'notify' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, AccountNotification::query()->where('user_id', $customer->id)->count());
        $this->actingAs($customer)->get('/')->assertSee('new notifications');
        $this->actingAs($customer)->get('/account/notifications')->assertOk()
            ->assertSee('Request received')->assertSee('Confirmed')->assertSee('CONFIRMED for')->assertSee('New');
        $this->assertSame(0, $customer->unreadNotificationCount());

        // Another customer never sees them.
        $this->actingAs(Factory::user())->get('/account/notifications')->assertOk()->assertDontSee($a->reference_code);
    }

    public function test_profile_preferences_are_saved_and_prefill_booking_form(): void
    {
        $this->branchWithService();
        $customer = Factory::user();
        $this->actingAs($customer)->patch('/account/profile', [
            'first_name' => $customer->first_name, 'last_name' => $customer->last_name, 'email' => $customer->email,
            'phone' => '024 123 4567', 'notify_email' => '1', 'notify_sms' => '0',
        ])->assertSessionHasNoErrors();
        $customer->refresh();
        $this->assertTrue($customer->notify_email);
        $this->assertFalse($customer->notify_sms);

        $html = $this->actingAs($customer)->get('/appointments/book')->content();
        preg_match('/<input[^>]*type="checkbox"[^>]*name="notify_sms"[^>]*>/', $html, $sms);
        preg_match('/<input[^>]*type="checkbox"[^>]*name="notify_email"[^>]*>/', $html, $email);
        $this->assertStringNotContainsString('checked', $sms[0]);
        $this->assertStringContainsString('checked', $email[0]);
    }
}
