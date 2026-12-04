<?php

namespace App\Models\Concerns;

use App\Core\Str;

/**
 * Generates a unique slug from $slugSource (default "name") when none is given.
 * Call $this->fillSlug() from the model's saving() hook.
 */
trait HasSlug
{
    protected function fillSlug(string $source = 'name'): void
    {
        $slug = (string) ($this->getRaw('slug') ?? '');
        $this->setAttribute('slug', $slug === ''
            ? static::uniqueSlug((string) $this->getRaw($source), $this->getKey())
            : (Str::slug($slug) ?: static::uniqueSlug((string) $this->getRaw($source), $this->getKey())));
    }

    public static function uniqueSlug(string $value, int|string|null $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'item';
        $slug = $base;
        $i = 2;
        while (static::query()->withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
