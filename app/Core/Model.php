<?php

namespace App\Core;

/**
 * Minimal active-record base class.
 *
 *   class Product extends Model {
 *       protected static string $table = 'products';
 *       protected static array $fillable = ['name', 'price'];
 *       protected static array $casts = ['is_published' => 'bool', 'price' => 'decimal', 'created_at' => 'datetime',
 *                                        'availability_status' => ProductAvailability::class];
 *       protected static bool $softDeletes = true;
 *       public function category(): ?ProductCategory { return $this->belongsTo(ProductCategory::class, 'product_category_id'); }
 *       public static function scopePublished(QueryBuilder $q): QueryBuilder { return $q->where('is_published', 1); }
 *   }
 *
 *   Product::find(1); Product::query()->published()->get(); $p->category->name; $p->price = 10; $p->save();
 *
 * Attributes are read through casts: 'bool', 'int', 'float', 'decimal' (float), 'datetime' / 'date' (App\Core\Date),
 * 'json' (array), or a BackedEnum class. A relation method is loaded once and cached when read as a property.
 * get{Studly}Attribute() methods provide computed properties ($user->name).
 */
abstract class Model implements \JsonSerializable
{
    protected static string $table = '';

    /** @var list<string> */
    protected static array $fillable = [];

    /** @var array<string,string> */
    protected static array $casts = [];

    protected static bool $softDeletes = false;

    /** @var list<string> attributes left out of toArray() / JSON (e.g. staff-only notes) */
    protected static array $hidden = [];

    protected static bool $timestamps = true;

    /** Set to null for tables that only have created_at. */
    protected static ?string $updatedAt = 'updated_at';

    protected static string $primaryKey = 'id';

    /** @var array<string,mixed> raw database values */
    protected array $attributes = [];

    /** @var array<string,mixed> */
    protected array $original = [];

    /** @var array<string,mixed> */
    protected array $relations = [];

    public bool $exists = false;

    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
    }

    // ---------------------------------------------------------------- static API

    public static function table(): string
    {
        return static::$table;
    }

    public static function usesSoftDeletes(): bool
    {
        return static::$softDeletes;
    }

    public static function query(): QueryBuilder
    {
        return new QueryBuilder(static::$table, static::class);
    }

    public static function find(int|string|null $id): ?static
    {
        return $id === null || $id === '' ? null : static::query()->where(static::$primaryKey, $id)->first();
    }

    public static function findOrFail(int|string|null $id): static
    {
        return static::find($id) ?? throw new HttpException(404);
    }

    public static function where(mixed ...$args): QueryBuilder
    {
        return static::query()->where(...$args);
    }

    /** @return list<static> */
    public static function all(): array
    {
        return static::query()->get();
    }

    /** Creates and saves a model. Only $fillable keys are taken unless $force is true. */
    public static function create(array $attributes, bool $force = false): static
    {
        $model = new static();
        $force ? $model->forceFill($attributes) : $model->fill($attributes);
        $model->save();

        return $model;
    }

    public static function hydrate(array $row): static
    {
        $model = new static();
        $model->attributes = $row;
        $model->original = $row;
        $model->exists = true;

        return $model;
    }

    /** Finds a row matching $match, or creates one; then applies $values. */
    public static function updateOrCreate(array $match, array $values = []): static
    {
        $model = static::query()->withTrashed()->where($match)->first() ?? new static();
        $model->forceFill($match + $values);
        $model->save();

        return $model;
    }

    // ---------------------------------------------------------------- attributes

    public function fill(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            if (in_array($key, static::$fillable, true)) {
                $this->setAttribute($key, $value);
            }
        }

        return $this;
    }

    public function forceFill(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            $this->setAttribute($key, $value);
        }

        return $this;
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $cast = static::$casts[$key] ?? null;
        if ($cast === 'json' && (is_array($value) || is_object($value))) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } elseif ($cast === 'date' && $value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d');
        } elseif ($cast === 'hashed' && $value !== null && $value !== '' && ! str_starts_with((string) $value, '$2y$') && ! str_starts_with((string) $value, '$argon')) {
            $value = password_hash((string) $value, PASSWORD_BCRYPT, ['cost' => 12]);
        } else {
            $value = DB::prepareValue($value);
        }
        $this->attributes[$key] = $value;
        unset($this->relations[$key]);
    }

    public function getAttribute(string $key): mixed
    {
        if (! array_key_exists($key, $this->attributes)) {
            return null;
        }

        return $this->castValue($key, $this->attributes[$key]);
    }

    /** Raw database value, without casting. */
    public function getRaw(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    /** @return array<string,mixed> */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    private function castValue(string $key, mixed $value): mixed
    {
        $cast = static::$casts[$key] ?? null;
        if ($value === null || $cast === null || $cast === 'hashed') {
            return $value;
        }

        return match ($cast) {
            'bool' => (bool) $value,
            'int' => (int) $value,
            'float', 'decimal' => (float) $value,
            'datetime' => Date::parse((string) $value),
            'date' => Date::parse((string) $value)->startOfDay(),
            'json' => is_string($value) ? json_decode($value, true) : $value,
            default => is_subclass_of($cast, \BackedEnum::class) ? ($cast::tryFrom($value) ?? $value) : $value,
        };
    }

    public function isDirty(?string $key = null): bool
    {
        if ($key !== null) {
            return ($this->attributes[$key] ?? null) !== ($this->original[$key] ?? null);
        }

        return $this->getDirty() !== [];
    }

    /** @return array<string,mixed> */
    public function getDirty(): array
    {
        $dirty = [];
        foreach ($this->attributes as $k => $v) {
            if (! array_key_exists($k, $this->original) || $this->original[$k] !== $v) {
                // Treat "1" and 1 as the same value.
                if (array_key_exists($k, $this->original) && is_scalar($v) && is_scalar($this->original[$k]) && (string) $v === (string) $this->original[$k]) {
                    continue;
                }
                $dirty[$k] = $v;
            }
        }

        return $dirty;
    }

    public function getOriginal(string $key): mixed
    {
        return array_key_exists($key, $this->original) ? $this->castValue($key, $this->original[$key]) : null;
    }

    public function getKey(): int|string|null
    {
        $id = $this->attributes[static::$primaryKey] ?? null;

        return is_numeric($id) ? (int) $id : $id;
    }

    // ---------------------------------------------------------------- persistence

    public function save(): bool
    {
        $this->saving();
        $now = Date::now()->format('Y-m-d H:i:s');
        if ($this->exists) {
            $dirty = $this->getDirty();
            if ($dirty === []) {
                return true;
            }
            if (static::$timestamps && static::$updatedAt && ! array_key_exists(static::$updatedAt, $dirty)) {
                $dirty[static::$updatedAt] = $this->attributes[static::$updatedAt] = $now;
            }
            (new QueryBuilder(static::$table))->where(static::$primaryKey, $this->getKey())->update($dirty);
        } else {
            if (static::$timestamps) {
                $this->attributes['created_at'] ??= $now;
                if (static::$updatedAt) {
                    $this->attributes[static::$updatedAt] ??= $now;
                }
            }
            (new QueryBuilder(static::$table))->insert($this->attributes);
            if (! isset($this->attributes[static::$primaryKey])) {
                $this->attributes[static::$primaryKey] = DB::lastInsertId();
            }
            $this->exists = true;
        }
        $this->original = $this->attributes;

        return true;
    }

    /** Hook for subclasses (e.g. generating a slug). */
    protected function saving(): void {}

    /** Updates the given attributes (fillable only) and saves. */
    public function update(array $attributes): bool
    {
        return $this->fill($attributes)->save();
    }

    /** Soft-deletes (archives) when the model supports it, otherwise deletes the row. */
    public function delete(): void
    {
        if (static::$softDeletes) {
            $this->forceFill(['deleted_at' => Date::now()])->save();

            return;
        }
        $this->forceDelete();
    }

    public function forceDelete(): void
    {
        (new QueryBuilder(static::$table))->where(static::$primaryKey, $this->getKey())->delete();
        $this->exists = false;
    }

    public function restore(): void
    {
        $this->forceFill(['deleted_at' => null])->save();
    }

    public function trashed(): bool
    {
        return static::$softDeletes && ($this->attributes['deleted_at'] ?? null) !== null;
    }

    /** Re-reads the row from the database. */
    public function refresh(): static
    {
        $fresh = static::query()->withTrashed()->where(static::$primaryKey, $this->getKey())->first();
        if ($fresh) {
            $this->attributes = $this->original = $fresh->attributes;
            $this->relations = [];
        }

        return $this;
    }

    // ---------------------------------------------------------------- relations

    /** @template T of Model @param class-string<T> $class @return T|null */
    protected function belongsTo(string $class, string $foreignKey, bool $withTrashed = true): ?Model
    {
        $id = $this->attributes[$foreignKey] ?? null;
        if ($id === null) {
            return null;
        }
        $q = $class::query()->where('id', $id);

        return ($withTrashed ? $q->withTrashed() : $q)->first();
    }

    /** @template T of Model @param class-string<T> $class @return QueryBuilder */
    protected function hasMany(string $class, string $foreignKey): QueryBuilder
    {
        return $class::query()->where($foreignKey, $this->getKey());
    }

    /** Related models through a pivot table, e.g. belongsToMany(Role::class, 'role_user', 'user_id', 'role_id'). */
    protected function belongsToMany(string $class, string $pivot, string $foreignKey, string $relatedKey): QueryBuilder
    {
        return $class::query()->whereRaw(
            QueryBuilder::quote($class::table().'.id').' IN (SELECT '.QueryBuilder::quote($relatedKey).' FROM '.QueryBuilder::quote($pivot).' WHERE '.QueryBuilder::quote($foreignKey).' = ?)',
            [$this->getKey()]
        );
    }

    /** Replaces the pivot rows for this model: sync('branch_service', 'service_id', 'branch_id', [1, 2]). */
    public function syncPivot(string $pivot, string $foreignKey, string $relatedKey, array $ids, bool $timestamps = true): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        DB::transaction(function () use ($pivot, $foreignKey, $relatedKey, $ids, $timestamps) {
            DB::table($pivot)->where($foreignKey, $this->getKey())->delete();
            $now = Date::now();
            foreach ($ids as $id) {
                DB::table($pivot)->insert([$foreignKey => $this->getKey(), $relatedKey => $id] + ($timestamps ? ['created_at' => $now, 'updated_at' => $now] : []));
            }
        });
    }

    /** Forget cached relations (after changing a foreign key). */
    public function unsetRelations(): static
    {
        $this->relations = [];

        return $this;
    }

    public function setRelation(string $name, mixed $value): static
    {
        $this->relations[$name] = $value;

        return $this;
    }

    // ---------------------------------------------------------------- magic

    public function __get(string $key): mixed
    {
        if (array_key_exists($key, $this->relations)) {
            return $this->relations[$key];
        }
        $accessor = 'get'.str_replace('_', '', ucwords($key, '_')).'Attribute';
        if (method_exists($this, $accessor)) {
            return $this->{$accessor}();
        }
        if (array_key_exists($key, $this->attributes)) {
            return $this->getAttribute($key);
        }
        if (method_exists($this, $key) && ! method_exists(self::class, $key)) {
            $result = $this->{$key}();
            // A relation method returns a model, null, or a QueryBuilder (to-many): load it once.
            $value = $result instanceof QueryBuilder ? $result->get() : $result;

            return $this->relations[$key] = $value;
        }

        return null;
    }

    public function __set(string $key, mixed $value): void
    {
        $this->setAttribute($key, $value);
    }

    public function __isset(string $key): bool
    {
        return $this->__get($key) !== null;
    }

    public function __unset(string $key): void
    {
        unset($this->attributes[$key], $this->relations[$key]);
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        $out = [];
        foreach (array_keys(array_diff_key($this->attributes, array_flip(static::$hidden))) as $key) {
            $value = $this->getAttribute($key);
            $out[$key] = $value instanceof \BackedEnum ? $value->value : ($value instanceof \DateTimeInterface ? $value->format('c') : $value);
        }

        return $out;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
