<?php

namespace Tests\Feature;

use App\Core\Config;
use App\Core\Date;
use App\Core\Http;
use App\Models\Appointment;
use App\Services\AvailabilityService;
use App\Services\Settings;
use App\Services\SmsService;
use Tests\Feature\Concerns\BooksAppointments;
use Tests\TestCase;

/** Appointment parts of the original NotificationsAndSlotsTest (shop, settings and doctor parts belong to other modules). */
class NotificationsAndSlotsTest extends TestCase
{
    use BooksAppointments;

    private function confirmPayload(Appointment $a): array
    {
        return ['status' => 'confirmed', 'start_date' => $a->requested_date->toDateString(), 'start_time' => substr($a->requested_time, 0, 5), 'notify' => '1'];
    }

    private function arkesel(array $response = ['status' => 'success', 'data' => []], int $status = 200): void
    {
        Http::fake(['sms.arkesel.com/*' => Http::response($response, $status)]);
        Config::set('services.sms.driver', 'arkesel');
        Config::set('services.sms.arkesel_key', 'test-key');
        Config::set('services.sms.sender_id', 'InnesEye');
    }

    private function statusMails(): array
    {
        return array_values(array_filter($this->sentMail(), fn ($m) => str_contains($m['subject'], 'Update on your appointment request')));
    }

    public function test_confirmation_is_sent_by_sms_and_email_as_chosen(): void
    {
        $this->arkesel();
        $this->freezeMonday();
        [$branch, $service] = $this->branchWithService();

        $this->post('/appointments', $this->bookingPayload($branch, $service, ['customer_phone' => '024 123 4567', 'notify_email' => '1', 'notify_sms' => '1']));
        $a = $this->soleAppointment();
        $this->assertTrue($a->notify_sms);

        $this->actingAs($this->staff('receptionist'))->patch("/admin/appointments/{$a->reference_code}", $this->confirmPayload($a))->assertSessionHasNoErrors();

        $this->assertCount(1, $this->statusMails());
        $this->assertTrue(Http::assertSent(fn (array $r) => str_contains($r['url'], 'sms.arkesel.com')
            && ($r['data']['recipients'] ?? null) === ['233241234567']
            && str_contains((string) $r['data']['message'], 'CONFIRMED')
            && str_contains((string) $r['data']['message'], $a->reference_code)
            && ($r['headers']['api-key'] ?? null) === 'test-key'));
        $this->assertDatabaseHas('notification_deliveries', ['channel' => 'sms', 'status' => 'sent', 'notification_type' => 'AppointmentStatusSms']);
    }

    public function test_sms_only_customer_gets_no_email(): void
    {
        $this->arkesel(['status' => 'success']);
        $this->freezeMonday();
        [$branch, $service] = $this->branchWithService();
        $this->post('/appointments', $this->bookingPayload($branch, $service, ['notify_email' => '0', 'notify_sms' => '1']));
        $a = $this->soleAppointment();

        $this->actingAs($this->staff('receptionist'))->patch("/admin/appointments/{$a->reference_code}", $this->confirmPayload($a));
        $this->assertSame([], array_values(array_filter($this->sentMail(), fn ($m) => $m['to'] === 'ama@example.com')));
        $this->assertCount(2, Http::recorded()); // request received + confirmed
    }

    public function test_failed_sms_is_recorded_and_does_not_break_confirmation(): void
    {
        $this->arkesel(['status' => 'error', 'message' => 'Insufficient balance'], 400);
        $this->freezeMonday();
        [$branch, $service] = $this->branchWithService();
        $this->post('/appointments', $this->bookingPayload($branch, $service));
        $a = $this->soleAppointment();

        $this->actingAs($this->staff('receptionist'))->patch("/admin/appointments/{$a->reference_code}", $this->confirmPayload($a))->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $a->refresh()->status->value);
        $this->assertDatabaseHas('notification_deliveries', ['channel' => 'sms', 'status' => 'failed']);
    }

    public function test_phone_numbers_are_normalised_for_ghana(): void
    {
        $this->assertSame('233241234567', SmsService::normalise('024 123 4567'));
        $this->assertSame('233241234567', SmsService::normalise('+233 24 123 4567'));
        $this->assertSame('233241234567', SmsService::normalise('00233-24-123-4567'));
        $this->assertNull(SmsService::normalise('123'));
    }

    public function test_confirmed_time_is_never_offered_again_even_with_capacity(): void
    {
        $now = $this->freezeMonday();
        app(Settings::class)->put(['slot_capacity' => 3]);
        [$branch, $service] = $this->branchWithService();
        $this->post('/appointments', $this->bookingPayload($branch, $service));
        $a = $this->soleAppointment();
        $date = $a->requested_date;
        $time = substr($a->requested_time, 0, 5);
        $slots = fn () => app(AvailabilityService::class)->availableSlots($branch->refresh(), Date::parse($date->toDateString()));

        $this->assertContains($time, $slots());
        $this->actingAs($this->staff('receptionist'))->patch("/admin/appointments/{$a->reference_code}", $this->confirmPayload($a))->assertSessionHasNoErrors();
        $this->assertNotContains($time, $slots());

        $this->post('/logout');
        $this->assertNotContains($time, $this->getJson('/appointments/availability?branch='.$branch->id.'&date='.$date->toDateString())->json('slots'));

        // A new request for that exact time is rejected.
        $this->travelTo($now->addMinutes(5));
        $this->post('/appointments', $this->bookingPayload($branch, $service, ['customer_email' => 'second@example.com']))->assertSessionHasErrors('requested_time');
        $this->assertSame(1, Appointment::query()->count());
    }
}
