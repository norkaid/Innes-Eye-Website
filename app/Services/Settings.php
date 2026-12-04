<?php

namespace App\Services;

use App\Core\DB;
use App\Models\BusinessSetting;

/**
 * Typed access to key/value business settings, with the defaults from config/innes.php.
 */
class Settings
{
    /** Keys only Super Admins (settings.system) may change. */
    public const SYSTEM_KEYS = [
        'booking_lead_time_hours', 'booking_window_days', 'slot_duration_minutes', 'slot_capacity',
        'cancellation_cutoff_hours', 'notify_customer_emails', 'notify_staff_email',
        'consultation_fee', 'deposit_percent', 'notify_customer_sms',
    ];

    public const GENERAL_KEYS = [
        'business_name', 'tagline', 'contact_email', 'contact_phone', 'whatsapp', 'facebook_url',
        'instagram_url', 'response_time_note', 'about_intro', 'mission', 'vision', 'values',
    ];

    public const SHOP_KEYS = ['shop_pickup_enabled', 'shop_delivery_enabled', 'shop_delivery_fee', 'shop_delivery_note'];

    /** @var array<string,mixed>|null */
    private ?array $values = null;

    /** @return array<string,mixed> */
    public function all(): array
    {
        if ($this->values === null) {
            $stored = [];
            try {
                foreach (DB::select('SELECT `key`, `value` FROM business_settings') as $row) {
                    if ($row->value !== null) {
                        $stored[$row->key] = $row->value;
                    }
                }
            } catch (\Throwable) {
                $stored = [];
            }
            $this->values = array_merge(config('innes.settings_defaults', []), $stored);
        }

        return $this->values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? $default;

        return $value === '' ? $default : $value;
    }

    public function int(string $key): int
    {
        return (int) $this->get($key, config("innes.settings_defaults.$key", 0));
    }

    public function bool(string $key): bool
    {
        return filter_var($this->get($key, false), FILTER_VALIDATE_BOOL);
    }

    /** @param array<string,mixed> $values */
    public function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            BusinessSetting::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        $this->values = null;
    }
}
