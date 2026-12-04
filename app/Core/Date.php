<?php

namespace App\Core;

/**
 * Immutable date-time in the application timezone with a few Carbon-style helpers.
 *
 *   Date::now()->addDays(2)->format('j M Y'); $date->isPast(); $date->diffForHumans(); Date::parse('2026-01-05 09:00')
 */
class Date extends \DateTimeImmutable implements \JsonSerializable
{
    private static ?Date $testNow = null;

    public static function now(): static
    {
        return self::$testNow ? static::instance(self::$testNow) : new static('now');
    }

    public static function today(): static
    {
        return static::now()->startOfDay();
    }

    /** Freeze "now" (tests). */
    public static function setTestNow(?\DateTimeInterface $now): void
    {
        self::$testNow = $now ? static::instance($now) : null;
    }

    public static function parse(string $value): static
    {
        return new static($value);
    }

    /** Returns null for empty or invalid input instead of throwing. */
    public static function tryParse(?string $value): ?static
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        try {
            return new static($value);
        } catch (\Exception) {
            return null;
        }
    }

    public static function createFromFormatStrict(string $format, string $value): ?static
    {
        $d = static::createFromFormat('!'.$format, $value);
        if (! $d || $d->format($format) !== $value) {
            return null;
        }

        return $d;
    }

    public static function instance(\DateTimeInterface $date): static
    {
        return new static($date->format('Y-m-d H:i:s.u'), $date->getTimezone());
    }

    public function startOfDay(): static
    {
        return $this->setTime(0, 0, 0);
    }

    public function endOfDay(): static
    {
        return $this->setTime(23, 59, 59);
    }

    public function startOfMonth(): static
    {
        return $this->modify('first day of this month')->startOfDay();
    }

    public function addMinutes(int $n): static
    {
        return $this->modify(($n >= 0 ? '+' : '').$n.' minutes');
    }

    public function addHours(int $n): static
    {
        return $this->modify(($n >= 0 ? '+' : '').$n.' hours');
    }

    public function addDays(int $n): static
    {
        return $this->modify(($n >= 0 ? '+' : '').$n.' days');
    }

    public function subDays(int $n): static
    {
        return $this->addDays(-$n);
    }

    public function subMinutes(int $n): static
    {
        return $this->addMinutes(-$n);
    }

    public function subHours(int $n): static
    {
        return $this->addHours(-$n);
    }

    public function addMonths(int $n): static
    {
        return $this->modify(($n >= 0 ? '+' : '').$n.' months');
    }

    public function isPast(): bool
    {
        return $this < static::now();
    }

    public function isFuture(): bool
    {
        return $this > static::now();
    }

    public function isToday(): bool
    {
        return $this->format('Y-m-d') === static::now()->format('Y-m-d');
    }

    public function isSameDay(\DateTimeInterface $other): bool
    {
        return $this->format('Y-m-d') === $other->format('Y-m-d');
    }

    /** ISO day of week: 1 = Monday … 7 = Sunday. */
    public function dayOfWeekIso(): int
    {
        return (int) $this->format('N');
    }

    public function toDateString(): string
    {
        return $this->format('Y-m-d');
    }

    public function toDateTimeString(): string
    {
        return $this->format('Y-m-d H:i:s');
    }

    public function timestamp(): int
    {
        return $this->getTimestamp();
    }

    /** Whole minutes from $this to $other (negative when $other is earlier). */
    public function diffInMinutes(\DateTimeInterface $other): int
    {
        return intdiv($other->getTimestamp() - $this->getTimestamp(), 60);
    }

    public function diffInHours(\DateTimeInterface $other): int
    {
        return intdiv($other->getTimestamp() - $this->getTimestamp(), 3600);
    }

    public function diffInDays(\DateTimeInterface $other): int
    {
        return intdiv($other->getTimestamp() - $this->getTimestamp(), 86400);
    }

    /** "3 hours ago", "in 2 days". */
    public function diffForHumans(): string
    {
        $seconds = static::now()->getTimestamp() - $this->getTimestamp();
        $future = $seconds < 0;
        $s = abs($seconds);
        [$n, $unit] = match (true) {
            $s < 60 => [$s, 'second'],
            $s < 3600 => [intdiv($s, 60), 'minute'],
            $s < 86400 => [intdiv($s, 3600), 'hour'],
            $s < 604800 => [intdiv($s, 86400), 'day'],
            $s < 2629800 => [intdiv($s, 604800), 'week'],
            $s < 31557600 => [intdiv($s, 2629800), 'month'],
            default => [intdiv($s, 31557600), 'year'],
        };
        $text = $n.' '.$unit.($n === 1 ? '' : 's');

        return $future ? 'in '.$text : $text.' ago';
    }

    public function __toString(): string
    {
        return $this->format('Y-m-d H:i:s');
    }

    public function jsonSerialize(): string
    {
        return $this->format('c');
    }
}
