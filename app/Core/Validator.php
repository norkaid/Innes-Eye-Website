<?php

namespace App\Core;

/**
 * Laravel-style validation.
 *
 *   $data = validate($request, [
 *       'name' => 'required|string|max:150',
 *       'email' => ['required', 'email', 'unique:users,email,'.$user->id],
 *       'branch_ids' => 'array', 'branch_ids.*' => 'integer|exists:branches,id',
 *       'status' => ['required', 'enum:'.AppointmentStatus::class],
 *       'code' => ['required', fn ($value, $fail) => $value === 'x' || $fail('The code is wrong.')],
 *   ], messages: ['email.unique' => 'That email is already registered.'], attributes: ['branch_ids' => 'branches']);
 *
 * Rules: required, nullable, sometimes, string, email, max:n, min:n (strings: characters, numbers: value,
 * arrays: items, files: KB), integer, numeric, decimal:min,max, boolean, array, distinct, date, date_format:fmt,
 * after:x, after_or_equal:x, before:x, before_or_equal:x (x = field name, "today", "tomorrow" or a date),
 * in:a,b,c, not_in:a,b, exists:table,column, unique:table,column[,ignoreId[,idColumn]], confirmed, same:field,
 * url, regex:/pattern/, alpha_dash, accepted, declined, required_if:field,value, required_with:field,
 * required_without:field, prohibited, file, image, mimes:jpg,png, password (10+ chars, upper, lower, number),
 * current_password, enum:Class, closures fn ($value, $fail, $attribute, $data).
 *
 * Returns the validated data (only fields that have rules). Throws ValidationException.
 */
class Validator
{
    private array $errors = [];

    public function __construct(
        private array $data,
        private array $rules,
        private array $messages = [],
        private array $attributes = [],
    ) {}

    public static function make(array $data, array $rules, array $messages = [], array $attributes = []): self
    {
        return new self($data, $rules, $messages, $attributes);
    }

    /** @return array<string,mixed> */
    public function validate(): array
    {
        if ($this->fails()) {
            throw new ValidationException($this->errors);
        }

        return $this->validated();
    }

    public function fails(): bool
    {
        $this->errors = [];
        foreach ($this->expandRules() as $field => $rules) {
            $this->validateField($field, $rules);
        }

        return $this->errors !== [];
    }

    /** @return array<string,list<string>> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array<string,mixed> */
    public function validated(): array
    {
        $out = [];
        foreach (array_keys($this->expandRules()) as $field) {
            $value = data_get($this->data, $field);
            if ($value === null && ! $this->hasKey($field)) {
                continue;
            }
            data_set($out, $field, $value);
        }

        return $out;
    }

    /** "items.*.qty" → "items.0.qty", "items.1.qty" ... */
    private function expandRules(): array
    {
        $out = [];
        foreach ($this->rules as $field => $rules) {
            $rules = is_string($rules) ? explode('|', $rules) : (array) $rules;
            if (! str_contains($field, '*')) {
                $out[$field] = $rules;
                continue;
            }
            [$before, $after] = explode('.*', $field, 2);
            $items = data_get($this->data, $before);
            if (is_array($items)) {
                foreach (array_keys($items) as $k) {
                    $out[$before.'.'.$k.$after] = $rules;
                }
            }
        }

        return $out;
    }

    private function hasKey(string $field): bool
    {
        $value = $this->data;
        foreach (explode('.', $field) as $seg) {
            if (! is_array($value) || ! array_key_exists($seg, $value)) {
                return false;
            }
            $value = $value[$seg];
        }

        return true;
    }

    private function validateField(string $field, array $rules): void
    {
        $value = data_get($this->data, $field);
        $names = array_map(fn ($r) => is_string($r) ? explode(':', $r, 2)[0] : null, $rules);

        if (in_array('sometimes', $names, true) && ! $this->hasKey($field)) {
            return;
        }
        $empty = self::isEmpty($value);
        $isFile = $value instanceof UploadedFile;
        if ($isFile && $value->error === UPLOAD_ERR_NO_FILE) {
            $empty = true;
        }
        // Rules that apply to empty values.
        foreach ($rules as $rule) {
            if (! is_string($rule)) {
                continue;
            }
            [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
            $required = match ($name) {
                'required' => true,
                'accepted' => true,
                'required_if' => (function () use ($param) {
                    [$other, $val] = array_pad(explode(',', (string) $param, 2), 2, null);
                    $otherValue = data_get($this->data, $other);
                    if (is_bool($otherValue)) {
                        $otherValue = $otherValue ? '1' : '0';
                    }

                    return in_array((string) $otherValue, explode(',', (string) $val), true);
                })(),
                'required_with' => ! self::isEmpty(data_get($this->data, (string) $param)),
                'required_without' => self::isEmpty(data_get($this->data, (string) $param)),
                default => false,
            };
            if ($required && $empty) {
                $this->fail($field, $name === 'accepted' ? 'accepted' : 'required', [], $name === 'accepted' ? 'The :attribute must be accepted.' : 'The :attribute field is required.');

                return;
            }
            if ($name === 'prohibited' && ! $empty) {
                $this->fail($field, 'prohibited', [], 'The :attribute field must not be filled in.');

                return;
            }
        }
        if ($empty) {
            // Closures still run on empty values only when the field is required; otherwise skip.
            return;
        }
        if ($isFile && ! $value->isValid()) {
            $this->fail($field, 'uploaded', [], $value->errorMessage());

            return;
        }

        foreach ($rules as $rule) {
            if ($rule instanceof \Closure) {
                $message = null;
                $rule($value, function (string $m) use (&$message) {
                    $message = $m;

                    return false;
                }, $field, $this->data);
                if ($message !== null) {
                    $this->fail($field, 'closure', [], $message);

                    return;
                }
                continue;
            }
            [$name, $param] = array_pad(explode(':', (string) $rule, 2), 2, null);
            $error = $this->check($field, $name, $param, $value);
            if ($error !== null) {
                $this->fail($field, $name, [], $error);

                return; // one message per field
            }
        }
    }

    /** Returns an error message template, or null when the rule passes. */
    private function check(string $field, string $name, ?string $param, mixed $value): ?string
    {
        $num = is_numeric($value) && ! is_string($value) || $this->hasNumericRule($field);
        $size = fn () => match (true) {
            $value instanceof UploadedFile => $value->size / 1024,
            is_array($value) => count($value),
            $num && is_numeric($value) => (float) $value,
            default => mb_strlen((string) $value),
        };

        return match ($name) {
            'required', 'nullable', 'sometimes', 'required_if', 'required_with', 'required_without', 'prohibited', 'bail' => null,
            'accepted' => in_array($value, [true, 1, '1', 'yes', 'on', 'true'], true) ? null : 'The :attribute must be accepted.',
            'string' => is_string($value) ? null : 'The :attribute must be text.',
            'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'The :attribute must be a valid email address.',
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : 'The :attribute must be a whole number.',
            'numeric' => is_numeric($value) ? null : 'The :attribute must be a number.',
            'decimal' => is_numeric($value) && $this->decimalPlacesOk((string) $value, (string) $param) ? null : 'The :attribute must be an amount with at most '.(explode(',', (string) $param)[1] ?? $param).' decimal places.',
            'boolean' => in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false', 'on', 'off'], true) ? null : 'The :attribute must be yes or no.',
            'array' => is_array($value) ? null : 'The :attribute must be a list.',
            'distinct' => null,
            'max' => $size() <= (float) $param ? null : $this->sizeMessage('max', $value, $param, $num),
            'min' => $size() >= (float) $param ? null : $this->sizeMessage('min', $value, $param, $num),
            'between' => (function () use ($size, $param) {
                [$a, $b] = explode(',', (string) $param);

                return $size() >= (float) $a && $size() <= (float) $b ? null : "The :attribute must be between {$a} and {$b}.";
            })(),
            'date' => is_string($value) && Date::tryParse($value) !== null && strtotime($value) !== false ? null : 'The :attribute is not a valid date.',
            'date_format' => is_string($value) && Date::createFromFormatStrict((string) $param, $value) !== null ? null : 'The :attribute must use the format '.$param.'.',
            'after', 'after_or_equal', 'before', 'before_or_equal' => $this->compareDate($name, $param, $value),
            'in' => in_array((string) $value, explode(',', (string) $param), true) ? null : 'The selected :attribute is invalid.',
            'not_in' => ! in_array((string) $value, explode(',', (string) $param), true) ? null : 'The selected :attribute is invalid.',
            'enum' => is_scalar($value) && ((string) $param)::tryFrom(is_int(((string) $param)::cases()[0]->value ?? '') ? (int) $value : (string) $value) !== null ? null : 'The selected :attribute is invalid.',
            'exists' => $this->exists((string) $param, $value) ? null : 'The selected :attribute is invalid.',
            'unique' => $this->unique((string) $param, $value) ? null : 'The :attribute has already been taken.',
            'confirmed' => (string) $value === (string) data_get($this->data, $field.'_confirmation') ? null : 'The :attribute confirmation does not match.',
            'same' => (string) $value === (string) data_get($this->data, (string) $param) ? null : 'The :attribute must match '.$this->attributeName((string) $param).'.',
            'url' => is_string($value) && filter_var($value, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $value) ? null : 'The :attribute must be a valid web address starting with http:// or https://.',
            'regex' => is_scalar($value) && preg_match((string) $param, (string) $value) ? null : 'The :attribute format is invalid.',
            'alpha_dash' => is_scalar($value) && preg_match('/^[\pL\pM\pN_-]+$/u', (string) $value) ? null : 'The :attribute may only contain letters, numbers, dashes and underscores.',
            'declined' => in_array($value, [false, 0, '0', 'false', 'off', 'no'], true) ? null : 'The :attribute must be declined.',
            'file' => $value instanceof UploadedFile ? null : 'The :attribute must be a file.',
            'image' => $value instanceof UploadedFile && in_array($value->mimeType(), ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true) ? null : 'The :attribute must be an image (JPG, PNG or WebP).',
            'mimes' => $value instanceof UploadedFile && $this->mimesOk($value, explode(',', (string) $param)) ? null : 'The :attribute must be a file of type: '.str_replace(',', ', ', (string) $param).'.',
            'password' => $this->passwordError($value),
            'current_password' => ($u = Auth::user()) && password_verify((string) $value, (string) $u->getRaw('password')) ? null : 'The password is incorrect.',
            default => throw new \InvalidArgumentException("Unknown validation rule {$name}"),
        };
    }

    private function hasNumericRule(string $field): bool
    {
        foreach ($this->expandRules()[$field] ?? [] as $r) {
            if (is_string($r) && (in_array($r, ['integer', 'numeric'], true) || str_starts_with($r, 'decimal'))) {
                return true;
            }
        }

        return false;
    }

    private function sizeMessage(string $kind, mixed $value, ?string $param, bool $num): string
    {
        $word = $kind === 'max' ? 'not be greater than' : 'be at least';

        return match (true) {
            $value instanceof UploadedFile => "The :attribute must {$word} ".round((float) $param / 1024, 1).' MB.',
            is_array($value) => 'The :attribute must '.($kind === 'max' ? 'not have more than' : 'have at least')." {$param} items.",
            $num && is_numeric($value) => "The :attribute must {$word} {$param}.",
            default => "The :attribute must {$word} {$param} characters.",
        };
    }

    private function decimalPlacesOk(string $value, string $param): bool
    {
        $parts = explode(',', $param);
        $max = (int) ($parts[1] ?? $parts[0]);
        $places = str_contains($value, '.') ? strlen(explode('.', $value)[1]) : 0;

        return $places >= (int) $parts[0] && $places <= $max;
    }

    private function compareDate(string $rule, ?string $param, mixed $value): ?string
    {
        $date = is_string($value) ? Date::tryParse($value) : null;
        if (! $date) {
            return 'The :attribute is not a valid date.';
        }
        $other = data_get($this->data, (string) $param);
        $label = $this->attributeName((string) $param);
        $target = match (true) {
            $param === 'today' => Date::today(),
            $param === 'tomorrow' => Date::today()->addDays(1),
            $param === 'now' => Date::now(),
            is_string($other) && $other !== '' => Date::tryParse($other),
            default => Date::tryParse((string) $param),
        };
        if ($param === 'today' || $param === 'tomorrow') {
            $label = $param;
        } elseif (! is_string($other) || $other === '') {
            $label = (string) $param;
        }
        if (! $target) {
            return null;
        }
        $ok = match ($rule) {
            'after' => $date > $target,
            'after_or_equal' => $date >= $target,
            'before' => $date < $target,
            'before_or_equal' => $date <= $target,
        };
        $words = ['after' => 'after', 'after_or_equal' => 'on or after', 'before' => 'before', 'before_or_equal' => 'on or before'][$rule];

        return $ok ? null : "The :attribute must be a date {$words} {$label}.";
    }

    private function exists(string $param, mixed $value): bool
    {
        [$table, $column] = array_pad(explode(',', $param), 2, 'id');
        if (! is_scalar($value)) {
            return false;
        }

        return DB::table($table)->where($column ?: 'id', $value)->exists();
    }

    private function unique(string $param, mixed $value): bool
    {
        $parts = explode(',', $param);
        $table = $parts[0];
        $column = ($parts[1] ?? '') ?: 'id';
        $q = DB::table($table)->where($column, is_string($value) ? trim($value) : $value);
        if (isset($parts[2]) && $parts[2] !== '' && strtoupper($parts[2]) !== 'NULL') {
            $q->where(($parts[3] ?? '') ?: 'id', '!=', $parts[2]);
        }

        return ! $q->exists();
    }

    private function mimesOk(UploadedFile $file, array $extensions): bool
    {
        $map = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif',
            'gz' => 'application/gzip', 'json' => 'application/json', 'csv' => 'text/csv', 'txt' => 'text/plain'];
        $mime = $file->mimeType();
        foreach ($extensions as $ext) {
            $ext = strtolower(trim($ext));
            if (($map[$ext] ?? null) === $mime || ($ext === 'gz' && in_array($mime, ['application/x-gzip', 'application/gzip'], true))) {
                return true;
            }
        }

        return false;
    }

    /** Password strength: at least 10 characters with upper- and lower-case letters and a number. */
    private function passwordError(mixed $value): ?string
    {
        $v = (string) $value;
        if (mb_strlen($v) < 10) {
            return 'The :attribute must be at least 10 characters.';
        }
        if (! preg_match('/\p{Lu}/u', $v) || ! preg_match('/\p{Ll}/u', $v)) {
            return 'The :attribute must contain at least one uppercase and one lowercase letter.';
        }
        if (! preg_match('/\pN/u', $v)) {
            return 'The :attribute must contain at least one number.';
        }

        return null;
    }

    private function fail(string $field, string $rule, array $replace, string $default): void
    {
        $generic = preg_replace('/\.\d+(\.|$)/', '.*$1', $field);
        $message = $this->messages[$field.'.'.$rule] ?? $this->messages[$generic.'.'.$rule] ?? $this->messages[$field] ?? $default;
        $this->errors[$field][] = ucfirst(str_replace(':attribute', $this->attributeName($field), $message));
    }

    private function attributeName(string $field): string
    {
        $generic = preg_replace('/\.\d+(\.|$)/', '.*$1', $field);

        return $this->attributes[$field] ?? $this->attributes[$generic] ?? str_replace(['_', '.'], ' ', (string) preg_replace('/\.\d+/', '', $field));
    }

    public static function isEmpty(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '') || $value === [];
    }
}
