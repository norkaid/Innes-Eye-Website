<?php

namespace Tests\Feature\Concerns;

use App\Core\Config;
use App\Core\Date;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Service;
use Tests\Support\Factory;

/** Helpers shared by the appointment tests (from the Laravel TestCase and AppointmentFactory). */
trait BooksAppointments
{
    public function setUp(): void
    {
        parent::setUp();
        // Other tests may switch these on; appointment tests start without online payments and with accounts on.
        Config::set('services.paystack.secret_key', null);
        Config::set('innes.features.customer_accounts', true);
    }

    /** @return array{0: Branch, 1: Service} */
    protected function branchWithService(): array
    {
        return Factory::branchWithService();
    }

    protected function bookingPayload(Branch $branch, Service $service, array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Ama Mensah',
            'customer_email' => 'ama@example.com',
            'customer_phone' => '+233 24 123 4567',
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'requested_date' => '2026-03-04', // Wednesday
            'requested_time' => '10:00',
            'customer_note' => 'First visit.',
            'privacy_consent' => '1',
        ], $this->spamFields(), $overrides);
    }

    /** Laravel's Appointment::factory()->confirmedAt($start, $minutes)->create($attributes). */
    protected function confirmedAppointment(string $start, array $attributes = [], int $minutes = 30): Appointment
    {
        $s = Date::parse($start);

        return Factory::appointment(array_merge([
            'status' => AppointmentStatus::Confirmed,
            'confirmed_start_at' => $s,
            'confirmed_end_at' => $s->addMinutes($minutes),
        ], $attributes));
    }

    /** The only appointment (Laravel's Appointment::sole()). */
    protected function soleAppointment(): Appointment
    {
        $all = Appointment::query()->get();
        $this->assertCount(1, $all, 'Expected exactly one appointment.');

        return $all[0];
    }
}
