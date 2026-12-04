<?php

namespace App\Services;

use App\Core\Date;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Branch;

/**
 * Calculates bookable times from branch opening hours, business booking rules
 * (lead time, booking window, slot duration, capacity) and existing confirmed appointments.
 */
class AvailabilityService
{
    public function __construct(private Settings $settings) {}

    public function slotMinutes(): int
    {
        return max(5, $this->settings->int('slot_duration_minutes'));
    }

    public function capacity(): int
    {
        return max(1, $this->settings->int('slot_capacity'));
    }

    public function earliestBookable(): Date
    {
        return Date::now()->addHours(max(0, $this->settings->int('booking_lead_time_hours')));
    }

    public function latestBookableDate(): Date
    {
        return Date::today()->addDays(max(1, $this->settings->int('booking_window_days')));
    }

    /** Whether the branch is open on the date and the date is inside the booking window. */
    public function isBookableDate(Branch $branch, \DateTimeInterface $date): bool
    {
        $date = Date::instance($date)->startOfDay();
        if ($date > $this->latestBookableDate() || $date < $this->earliestBookable()->startOfDay()) {
            return false;
        }
        $hours = $branch->hoursFor($date->dayOfWeekIso());

        return (bool) $hours?->isOpen();
    }

    /**
     * Available start times ("H:i") for a branch on a date.
     *
     * @return list<string>
     */
    public function availableSlots(Branch $branch, \DateTimeInterface $date, ?int $ignoreAppointmentId = null): array
    {
        $date = Date::instance($date);
        if (! $this->isBookableDate($branch, $date)) {
            return [];
        }

        $hours = $branch->hoursFor($date->dayOfWeekIso());
        $day = $date->format('Y-m-d');
        $open = Date::parse($day.' '.$hours->opens_at);
        $close = Date::parse($day.' '.$hours->closes_at);
        $length = $this->slotMinutes();
        $earliest = $this->earliestBookable();
        $booked = $this->confirmedOn($branch, $date, $ignoreAppointmentId);

        $slots = [];
        for ($start = $open; $start->addMinutes($length) <= $close; $start = $start->addMinutes($length)) {
            if ($start < $earliest) {
                continue;
            }
            $end = $start->addMinutes($length);
            // Once a time is confirmed for someone, it is never offered for new requests
            // (staff can still confirm a second person when the capacity setting allows).
            if ($this->overlapCount($booked, $start, $end) === 0) {
                $slots[] = $start->format('H:i');
            }
        }

        return $slots;
    }

    public function isSlotAvailable(Branch $branch, \DateTimeInterface $date, string $time, ?int $ignoreAppointmentId = null): bool
    {
        return in_array(substr($time, 0, 5), $this->availableSlots($branch, $date, $ignoreAppointmentId), true);
    }

    /**
     * Whether a confirmed booking for the given window fits the opening hours and capacity.
     * Used when staff confirm, which may be inside the lead time (staff override), but never in the past.
     */
    public function fitsConfirmed(Branch $branch, \DateTimeInterface $start, \DateTimeInterface $end, ?int $ignoreAppointmentId = null): bool
    {
        $booked = $this->confirmedOn($branch, Date::instance($start), $ignoreAppointmentId);

        return $this->overlapCount($booked, Date::instance($start), Date::instance($end)) < $this->capacity();
    }

    public function withinOpeningHours(Branch $branch, \DateTimeInterface $start, \DateTimeInterface $end): bool
    {
        $start = Date::instance($start);
        $end = Date::instance($end);
        $hours = $branch->hoursFor($start->dayOfWeekIso());
        if (! $hours?->isOpen() || ! $start->isSameDay($end)) {
            return false;
        }
        $day = $start->format('Y-m-d');

        return $start >= Date::parse($day.' '.$hours->opens_at) && $end <= Date::parse($day.' '.$hours->closes_at);
    }

    /** @return list<Appointment> */
    private function confirmedOn(Branch $branch, Date $date, ?int $ignoreId): array
    {
        return Appointment::query()
            ->where('branch_id', $branch->id)
            ->where('status', AppointmentStatus::Confirmed->value)
            ->whereBetween('confirmed_start_at', [$date->startOfDay(), $date->endOfDay()])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();
    }

    /** @param list<Appointment> $booked */
    private function overlapCount(array $booked, Date $start, Date $end): int
    {
        return count(array_filter($booked, fn (Appointment $a) => $a->confirmed_start_at < $end && $a->confirmed_end_at > $start));
    }
}
