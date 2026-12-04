<?php

namespace Tests\Feature;

use App\Core\Config;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use Tests\Feature\Concerns\BooksAppointments;
use Tests\Support\Factory;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use BooksAppointments;

    private function ownedAppointment(User $owner): Appointment
    {
        [$branch, $service] = $this->branchWithService();

        return Factory::appointment(['user_id' => $owner->id, 'branch_id' => $branch->id, 'service_id' => $service->id, 'requested_date' => '2026-03-11', 'requested_time' => '10:00:00']);
    }

    public function test_customer_can_register_and_is_not_staff(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create an account');
        $this->post('/register', [
            'first_name' => 'Yaw', 'last_name' => 'Boateng', 'email' => 'yaw@example.com', 'phone' => '+233 20 000 0000',
            'password' => 'Secure-Pass-123', 'password_confirmation' => 'Secure-Pass-123', 'privacy_consent' => '1',
            'account_type' => 'staff', 'is_active' => 0,
        ])->assertRedirect('/account');

        $user = User::query()->where('email', 'yaw@example.com')->firstOrFail();
        $this->assertTrue($user->isCustomer());
        $this->assertTrue($user->is_active);
        $this->assertNotSame('Secure-Pass-123', $user->getRaw('password'));
        $this->assertTrue(password_verify('Secure-Pass-123', (string) $user->getRaw('password')));
        $this->get('/account')->assertOk()->assertSee('Welcome, Yaw');
        $this->get('/admin')->assertForbidden();
    }

    public function test_customer_sees_only_their_own_appointments(): void
    {
        $this->freezeMonday();
        $me = Factory::user();
        $other = Factory::user();
        $mine = $this->ownedAppointment($me);
        $theirs = $this->ownedAppointment($other);
        $guest = Factory::appointment(['customer_email' => $me->email]);

        $this->actingAs($me)->get('/account/appointments')->assertOk()->assertSee($mine->reference_code)->assertDontSee($theirs->reference_code)->assertDontSee($guest->reference_code);
        $this->actingAs($me)->get("/account/appointments/{$mine->reference_code}")->assertOk()->assertSee('Request a different time')->assertSee('Cancel this request');
        $this->actingAs($me)->get('/account')->assertOk()->assertSee($mine->service->name);
        $this->actingAs($me)->get("/account/appointments/{$theirs->reference_code}")->assertNotFound();
        // Same email as a guest booking does NOT grant access – ownership is by account only.
        $this->actingAs($me)->get("/account/appointments/{$guest->reference_code}")->assertNotFound();
    }

    public function test_guest_cannot_access_customer_appointments(): void
    {
        $this->freezeMonday();
        $a = $this->ownedAppointment(Factory::user());

        $this->get('/account/appointments')->assertRedirect('/login');
        $this->get("/account/appointments/{$a->reference_code}")->assertRedirect('/login');
        $this->post("/account/appointments/{$a->reference_code}/cancel")->assertRedirect('/login');
    }

    public function test_customer_cannot_cancel_or_reschedule_someone_elses_appointment(): void
    {
        $this->freezeMonday();
        $me = Factory::user();
        $theirs = $this->ownedAppointment(Factory::user());

        $this->actingAs($me)->post("/account/appointments/{$theirs->reference_code}/cancel")->assertNotFound();
        $this->actingAs($me)->post("/account/appointments/{$theirs->reference_code}/request-reschedule", ['requested_date' => '2026-03-12', 'requested_time' => '11:00'])->assertNotFound();
        $this->assertSame(AppointmentStatus::Pending, $theirs->refresh()->status);
    }

    public function test_customer_can_cancel_own_request_before_cutoff(): void
    {
        $this->freezeMonday();
        $me = Factory::user();
        $a = $this->ownedAppointment($me);

        $this->actingAs($me)->post("/account/appointments/{$a->reference_code}/cancel")->assertRedirect("/account/appointments/{$a->reference_code}")->assertSessionHasNoErrors();
        $this->assertSame(AppointmentStatus::Cancelled, $a->refresh()->status);
        $this->assertDatabaseHas('appointment_status_histories', ['appointment_id' => $a->id, 'new_status' => 'cancelled', 'changed_by' => $me->id]);
    }

    public function test_cancellation_cutoff_is_enforced(): void
    {
        $this->freezeMonday();
        $me = Factory::user();
        [$branch, $service] = $this->branchWithService();
        $soon = $this->confirmedAppointment('2026-03-02 15:00', ['user_id' => $me->id, 'branch_id' => $branch->id, 'service_id' => $service->id, 'requested_date' => '2026-03-02', 'requested_time' => '15:00:00']);

        $this->actingAs($me)->get("/account/appointments/{$soon->reference_code}")->assertOk()->assertSee('Changes need a phone call');
        $this->actingAs($me)->post("/account/appointments/{$soon->reference_code}/cancel")->assertSessionHasErrors('appointment');
        $this->assertSame(AppointmentStatus::Confirmed, $soon->refresh()->status);
    }

    public function test_customer_can_request_reschedule_to_available_time(): void
    {
        $this->freezeMonday();
        $me = Factory::user();
        $a = $this->ownedAppointment($me);

        $this->actingAs($me)->post("/account/appointments/{$a->reference_code}/request-reschedule", ['requested_date' => '2026-03-12', 'requested_time' => '19:00'])->assertSessionHasErrors('requested_time');
        $this->actingAs($me)->post("/account/appointments/{$a->reference_code}/request-reschedule", ['requested_date' => '2026-03-12', 'requested_time' => '11:00'])->assertSessionHasNoErrors();

        $a->refresh();
        $this->assertSame(AppointmentStatus::RescheduleRequested, $a->status);
        $this->assertSame('2026-03-12', $a->requested_date->toDateString());
    }

    public function test_closed_appointments_cannot_be_changed_by_customer(): void
    {
        $this->freezeMonday();
        $me = Factory::user();
        $a = $this->ownedAppointment($me);
        $a->status = AppointmentStatus::Completed;
        $a->save();

        $this->actingAs($me)->post("/account/appointments/{$a->reference_code}/cancel")->assertForbidden();
        $this->assertSame(AppointmentStatus::Completed, $a->refresh()->status);
    }

    public function test_customer_can_update_profile_but_not_privileged_fields(): void
    {
        $me = Factory::user();
        $this->actingAs($me)->get('/account/profile')->assertOk()->assertSee('Change password');
        $this->actingAs($me)->patch('/account/profile', [
            'first_name' => 'New', 'last_name' => 'Name', 'email' => 'new@example.com', 'phone' => '+233 20 111 1111',
            'account_type' => 'staff', 'is_active' => '0',
        ])->assertSessionHasNoErrors();

        $me->refresh();
        $this->assertSame('New', $me->first_name);
        $this->assertTrue($me->isCustomer());
        $this->assertTrue($me->is_active);
    }

    public function test_customer_can_change_password_with_current_password(): void
    {
        $me = Factory::user();
        $this->actingAs($me)->put('/account/password', ['current_password' => 'wrong', 'password' => 'Another-Pass-123', 'password_confirmation' => 'Another-Pass-123'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($me)->put('/account/password', ['current_password' => 'Password-123', 'password' => 'Another-Pass-123', 'password_confirmation' => 'Another-Pass-123'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertTrue(password_verify('Another-Pass-123', (string) $me->refresh()->getRaw('password')));
    }

    public function test_customer_sees_only_own_enquiries(): void
    {
        $me = Factory::user();
        Factory::enquiry(['subject' => 'My own question', 'user_id' => $me->id]);
        Factory::enquiry(['subject' => 'Someone else question']);

        $this->actingAs($me)->get('/account/enquiries')->assertOk()->assertSee('My own question')->assertDontSee('Someone else question');
        $this->actingAs($me)->get('/account/orders')->assertOk()->assertSee('No orders yet');
    }

    public function test_customer_sees_only_own_orders(): void
    {
        $me = Factory::user();
        foreach ([$me->id => 'Mine', null => 'Other'] as $userId => $name) {
            $order = new \App\Models\Order(['customer_name' => $name, 'customer_email' => 'x@example.com', 'customer_phone' => '0241234567', 'fulfilment' => 'pickup']);
            $order->forceFill(['reference' => \App\Models\Order::newReference(), 'subtotal' => 100, 'total' => 100, 'status' => \App\Enums\OrderStatus::Paid, 'payment_status' => 'paid', 'user_id' => $userId ?: null])->save();
            $refs[$name] = $order->reference;
        }
        $this->actingAs($me)->get('/account/orders')->assertOk()->assertSee($refs['Mine'])->assertDontSee($refs['Other'])->assertSee('GH₵ 100.00');
    }

    public function test_customer_accounts_can_be_disabled_by_feature_flag(): void
    {
        Config::set('innes.features.customer_accounts', false);
        $this->get('/register')->assertNotFound();
        $this->actingAs(Factory::user())->get('/account')->assertNotFound();
    }

    public function test_staff_are_sent_to_the_dashboard_from_the_account_area(): void
    {
        $this->actingAs($this->staff('receptionist'))->get('/account')->assertRedirect('/admin');
    }
}
