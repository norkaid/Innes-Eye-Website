<?php

namespace Tests\Feature;

use App\Core\Config;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Services\AppointmentService;
use App\Services\Settings;
use Tests\Feature\Concerns\BooksAppointments;
use Tests\Support\Factory;
use Tests\TestCase;

class AppointmentManagementTest extends TestCase
{
    use BooksAppointments;

    private function pending(array $attrs = []): Appointment
    {
        [$branch, $service] = $this->branchWithService();

        return Factory::appointment(array_merge([
            'branch_id' => $branch->id, 'service_id' => $service->id,
            'requested_date' => '2026-03-04', 'requested_time' => '10:00:00',
        ], $attrs));
    }

    public function test_receptionist_can_confirm_and_history_is_recorded(): void
    {
        $this->freezeMonday();
        $staff = $this->staff('receptionist');
        $a = $this->pending();

        $this->actingAs($staff)->get('/admin/appointments')->assertOk()->assertSee($a->reference_code);
        $this->actingAs($staff)->get("/admin/appointments/{$a->reference_code}")->assertOk()->assertSee('Update status')->assertSee('Free times at');

        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", [
            'status' => 'confirmed', 'start_date' => '2026-03-04', 'start_time' => '10:00', 'note' => 'Called to confirm', 'notify' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $a->refresh();
        $this->assertSame(AppointmentStatus::Confirmed, $a->status);
        $this->assertSame('2026-03-04 10:00', $a->confirmed_start_at->format('Y-m-d H:i'));
        $this->assertSame('2026-03-04 10:30', $a->confirmed_end_at->format('Y-m-d H:i'));
        $this->assertSame($staff->id, $a->handled_by);
        $this->assertDatabaseHas('appointment_status_histories', [
            'appointment_id' => $a->id, 'old_status' => 'pending', 'new_status' => 'confirmed', 'changed_by' => $staff->id, 'internal_note' => 'Called to confirm',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'appointment.status_changed', 'user_id' => $staff->id, 'entity_id' => $a->id]);
        // Laravel: Notification::assertSentOnDemand(AppointmentStatusChanged::class)
        $this->assertTrue((bool) array_filter($this->sentMail(), fn ($m) => $m['to'] === $a->customer_email && str_contains($m['subject'], 'Update on your appointment request')));
        $this->actingAs($staff)->get("/admin/appointments/{$a->reference_code}")->assertOk()->assertSee('Called to confirm');
    }

    public function test_conflicting_confirmation_is_blocked_by_capacity(): void
    {
        $this->freezeMonday();
        $staff = $this->staff('receptionist');
        $first = $this->pending();
        $second = Factory::appointment(['branch_id' => $first->branch_id, 'service_id' => $first->service_id, 'requested_date' => '2026-03-04', 'requested_time' => '10:00:00']);

        $this->actingAs($staff)->patch("/admin/appointments/{$first->reference_code}", ['status' => 'confirmed', 'start_date' => '2026-03-04', 'start_time' => '10:00'])->assertSessionHasNoErrors();
        // Overlapping time at the same branch (10:15 overlaps 10:00–10:30)
        $this->actingAs($staff)->patch("/admin/appointments/{$second->reference_code}", ['status' => 'confirmed', 'start_date' => '2026-03-04', 'start_time' => '10:15'])->assertSessionHasErrors('start_time');
        $this->assertSame(AppointmentStatus::Pending, $second->refresh()->status);

        // Non-overlapping time is fine.
        $this->actingAs($staff)->patch("/admin/appointments/{$second->reference_code}", ['status' => 'confirmed', 'start_date' => '2026-03-04', 'start_time' => '10:30'])->assertSessionHasNoErrors();
        $this->assertSame(AppointmentStatus::Confirmed, $second->refresh()->status);
    }

    public function test_capacity_setting_allows_parallel_appointments(): void
    {
        $this->freezeMonday();
        app(Settings::class)->put(['slot_capacity' => 2]);
        $staff = $this->staff('receptionist');
        $first = $this->pending();
        $second = Factory::appointment(['branch_id' => $first->branch_id, 'service_id' => $first->service_id]);
        $third = Factory::appointment(['branch_id' => $first->branch_id, 'service_id' => $first->service_id]);
        $payload = ['status' => 'confirmed', 'start_date' => '2026-03-04', 'start_time' => '10:00'];

        $this->actingAs($staff)->patch("/admin/appointments/{$first->reference_code}", $payload)->assertSessionHasNoErrors();
        $this->actingAs($staff)->patch("/admin/appointments/{$second->reference_code}", $payload)->assertSessionHasNoErrors();
        $this->actingAs($staff)->patch("/admin/appointments/{$third->reference_code}", $payload)->assertSessionHasErrors('start_time');
    }

    public function test_confirmation_outside_opening_hours_or_in_past_is_rejected(): void
    {
        $this->freezeMonday();
        $staff = $this->staff('receptionist');
        $a = $this->pending();

        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'confirmed', 'start_date' => '2026-03-08', 'start_time' => '10:00'])->assertSessionHasErrors('start_time');
        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'confirmed', 'start_date' => '2026-03-04', 'start_time' => '16:45'])->assertSessionHasErrors('start_time');
        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'confirmed', 'start_date' => '2026-03-02', 'start_time' => '08:00'])->assertSessionHasErrors('start_time');
        $this->assertSame(AppointmentStatus::Pending, $a->refresh()->status);
    }

    public function test_staff_can_propose_decline_and_complete(): void
    {
        $this->freezeMonday();
        $staff = $this->staff('receptionist');
        $a = $this->pending();

        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'reschedule_proposed', 'start_date' => '2026-03-05', 'start_time' => '14:00'])->assertSessionHasNoErrors();
        $this->assertSame(AppointmentStatus::RescheduleProposed, $a->refresh()->status);
        $this->assertSame('2026-03-05 14:00', $a->proposed_start_at->format('Y-m-d H:i'));

        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'confirmed', 'start_date' => '2026-03-05', 'start_time' => '14:00'])->assertSessionHasNoErrors();
        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame(AppointmentStatus::Completed, $a->refresh()->status);
        // proposed → confirmed → completed (factory records start without a 'submitted' entry)
        $this->assertSame(3, $a->histories()->count());
        $this->actingAs($staff)->get("/admin/appointments/{$a->reference_code}")->assertOk()->assertSee('Closed request');

        $b = Factory::appointment(['branch_id' => $a->branch_id, 'service_id' => $a->service_id]);
        $this->actingAs($staff)->patch("/admin/appointments/{$b->reference_code}", ['status' => 'declined'])->assertSessionHasNoErrors();
        $this->assertSame(AppointmentStatus::Declined, $b->refresh()->status);
    }

    public function test_invalid_transitions_are_rejected(): void
    {
        $this->freezeMonday();
        $staff = $this->staff('receptionist');
        $a = $this->pending();

        // Pending cannot jump straight to completed.
        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'completed'])->assertSessionHasErrors('status');
        // Closed requests cannot be reopened.
        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'declined']);
        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'confirmed', 'start_date' => '2026-03-04', 'start_time' => '10:00'])->assertSessionHasErrors('status');
        $this->assertSame(AppointmentStatus::Declined, $a->refresh()->status);
    }

    public function test_unauthorised_staff_cannot_manage_appointments(): void
    {
        $this->freezeMonday();
        $a = $this->pending();
        $content = $this->staff('content-manager');

        $this->actingAs($content)->get('/admin/appointments')->assertForbidden();
        $this->actingAs($content)->get("/admin/appointments/{$a->reference_code}")->assertForbidden();
        $this->actingAs($content)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'confirmed', 'start_date' => '2026-03-04', 'start_time' => '10:00'])->assertForbidden();
        $this->assertSame(AppointmentStatus::Pending, $a->refresh()->status);
    }

    public function test_customer_and_guest_cannot_change_status(): void
    {
        $this->freezeMonday();
        $customer = Factory::user();
        $a = $this->pending(['user_id' => $customer->id]);

        $this->patch("/admin/appointments/{$a->reference_code}", ['status' => 'confirmed'])->assertRedirect('/login');
        $this->actingAs($customer)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'confirmed', 'start_date' => '2026-03-04', 'start_time' => '10:00'])->assertForbidden();
        $this->actingAs($customer)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'completed'])->assertForbidden();
        $this->assertSame(AppointmentStatus::Pending, $a->refresh()->status);
    }

    public function test_internal_notes_are_saved_and_never_shown_to_customer(): void
    {
        $this->freezeMonday();
        $customer = Factory::user();
        $a = $this->pending(['user_id' => $customer->id]);
        $staff = $this->staff('receptionist');

        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}/note", ['staff_note' => 'PRIVATE-STAFF-NOTE'])->assertSessionHasNoErrors();
        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'declined', 'note' => 'PRIVATE-HISTORY-NOTE']);
        $this->assertSame('PRIVATE-STAFF-NOTE', $a->refresh()->staff_note);
        $this->assertFalse(array_key_exists('staff_note', $a->toArray()));
        $this->assertDatabaseHas('audit_logs', ['action' => 'appointment.note_updated', 'entity_id' => $a->id]);

        $this->actingAs($customer)->get("/account/appointments/{$a->reference_code}")->assertOk()
            ->assertDontSee('PRIVATE-STAFF-NOTE')->assertDontSee('PRIVATE-HISTORY-NOTE');
    }

    public function test_admin_list_filters(): void
    {
        $this->freezeMonday();
        $staff = $this->staff('receptionist');
        $a = $this->pending(['customer_name' => 'Kofi Pending']);
        $b = $this->confirmedAppointment('2026-03-06 09:00', ['customer_name' => 'Efua Confirmed']);

        $this->actingAs($staff)->get('/admin/appointments?status=pending')->assertSee('Kofi Pending')->assertDontSee('Efua Confirmed');
        $this->actingAs($staff)->get('/admin/appointments?q=Efua')->assertSee('Efua Confirmed')->assertDontSee('Kofi Pending');
        $this->actingAs($staff)->get('/admin/appointments?branch='.$b->branch_id)->assertSee('Efua Confirmed')->assertDontSee('Kofi Pending');
        $this->actingAs($staff)->get('/admin/appointments?service='.$a->service_id)->assertSee('Kofi Pending')->assertDontSee('Efua Confirmed');
    }

    // ---------------------------------------------------------------- deposits (from PaymentsTest, without the Paystack flow)

    public function test_deposit_amounts_are_stored_on_the_request(): void
    {
        Config::set('services.paystack.secret_key', 'sk_test_fake_secret_for_tests');
        $this->freezeMonday();
        [$branch, $service] = $this->branchWithService();
        $data = ['branch_id' => $branch->id, 'service_id' => $service->id, 'customer_name' => 'Ama', 'customer_email' => 'ama@example.com',
            'customer_phone' => '0241234567', 'requested_date' => '2026-03-04', 'requested_time' => '10:00', 'notify_email' => true, 'notify_sms' => false];

        // Standard consultation fee GH₵ 500, 30 % deposit.
        $a = app(AppointmentService::class)->createRequest($data)['appointment']->refresh();
        $this->assertSame(500.0, $a->consultation_fee);
        $this->assertSame(30, $a->deposit_percent);
        $this->assertSame(150.0, $a->amount_due);
        $this->assertSame(PaymentStatus::Unpaid, $a->payment_status);
        $this->assertSame(500.0, $a->balanceDue());

        // A service's own fee overrides the standard fee.
        $service->forceFill(['booking_fee' => 200])->save();
        $b = app(AppointmentService::class)->createRequest(['requested_time' => '11:00'] + $data)['appointment']->refresh();
        $this->assertSame(60.0, $b->amount_due);

        // Without Paystack keys no deposit is asked for.
        Config::set('services.paystack.secret_key', null);
        $c = app(AppointmentService::class)->createRequest(['requested_time' => '12:00'] + $data)['appointment']->refresh();
        $this->assertSame(PaymentStatus::NotRequired, $c->payment_status);
        $this->assertNull($c->amount_due);
    }

    public function test_cannot_confirm_while_deposit_unpaid_and_deposit_can_be_recorded_at_branch(): void
    {
        $this->freezeMonday();
        $staff = $this->staff('receptionist');
        $a = $this->pending(['payment_status' => PaymentStatus::Unpaid, 'amount_due' => 150, 'consultation_fee' => 500, 'deposit_percent' => 30]);
        $confirm = ['status' => 'confirmed', 'start_date' => '2026-03-04', 'start_time' => '10:00', 'notify' => '1'];

        $this->actingAs($staff)->get("/admin/appointments/{$a->reference_code}")->assertOk()->assertSee('Record deposit paid at branch')->assertSee('GH₵ 150.00');
        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", $confirm)->assertSessionHasErrors('status');
        $this->assertSame(AppointmentStatus::Pending, $a->refresh()->status);

        // Refund can only be recorded for a paid deposit.
        $this->actingAs($staff)->post("/admin/appointments/{$a->reference_code}/refund")->assertStatus(422);

        $this->actingAs($staff)->post("/admin/appointments/{$a->reference_code}/deposit")->assertRedirect();
        $this->assertSame(PaymentStatus::Paid, $a->refresh()->payment_status);
        $this->assertNotNull($a->paid_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'appointment.deposit_recorded']);
        $this->assertSame(350.0, $a->balanceDue());
        $this->actingAs($staff)->post("/admin/appointments/{$a->reference_code}/deposit")->assertStatus(422);

        $this->actingAs($staff)->get("/admin/appointments/{$a->reference_code}")->assertOk()->assertSee('GH₵ 350.00');
        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", $confirm)->assertSessionHasNoErrors();
        $this->assertSame(AppointmentStatus::Confirmed, $a->refresh()->status);

        // After cancelling a paid request the refund can be recorded.
        $this->actingAs($staff)->patch("/admin/appointments/{$a->reference_code}", ['status' => 'cancelled']);
        $this->actingAs($staff)->get("/admin/appointments/{$a->reference_code}")->assertOk()->assertSee('Record refund');
        $this->actingAs($staff)->post("/admin/appointments/{$a->reference_code}/refund")->assertRedirect();
        $this->assertSame(PaymentStatus::Refunded, $a->refresh()->payment_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'appointment.refund_recorded']);
    }

    public function test_deposit_actions_need_manage_permission_and_unknown_reference_is_404(): void
    {
        $this->freezeMonday();
        $a = $this->pending(['payment_status' => PaymentStatus::Unpaid, 'amount_due' => 150]);
        $this->actingAs($this->staff('content-manager'))->post("/admin/appointments/{$a->reference_code}/deposit")->assertForbidden();
        $this->assertSame(PaymentStatus::Unpaid, $a->refresh()->payment_status);
        $this->actingAs($this->staff('receptionist'))->get('/admin/appointments/IEV-NOPE1234')->assertNotFound();
    }
}
