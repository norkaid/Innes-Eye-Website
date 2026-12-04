<?php

namespace App\Core;

/**
 * Small fluent query builder. Column names are quoted; values are always bound.
 *
 *   DB::table('products')->where('is_published', 1)->whereLike('name', '%frame%')->orderBy('name')->paginate(12)
 *   Product::query()->published()->latest()->limit(4)->get()      // scopes come from the model's scopeX methods
 *
 * With a model class, results are model objects; without, stdClass rows.
 */
class QueryBuilder
{
    /** @var list<array{0:string,1:string,2:array}> [boolean, sql, bindings] */
    private array $wheres = [];

    /** @var list<string> */
    private array $columns = ['*'];

    /** @var list<string> */
    private array $joins = [];

    private array $joinBindings = [];

    /** @var list<string> */
    private array $orders = [];

    private ?int $limit = null;

    private ?int $offset = null;

    /** @var list<string> */
    private array $groups = [];

    private bool $lock = false;

    /** soft-delete mode: 'without' (default for soft-deleting models), 'with', 'only' */
    private string $trashed = 'without';

    /** @param class-string<Model>|null $model */
    public function __construct(private string $table, private ?string $model = null) {}

    public function getTable(): string
    {
        return $this->table;
    }

    public static function quote(string $identifier): string
    {
        if ($identifier === '*') {
            return '*';
        }
        if (! preg_match('/^[A-Za-z0-9_]+(\.[A-Za-z0-9_*]+)?$/', $identifier)) {
            throw new \InvalidArgumentException("Invalid column name: {$identifier}");
        }

        return implode('.', array_map(fn ($p) => $p === '*' ? '*' : "`{$p}`", explode('.', $identifier)));
    }

    // ---------------------------------------------------------------- select / joins

    public function select(string ...$columns): static
    {
        $this->columns = array_map(fn ($c) => self::quote($c), $columns ?: ['*']);

        return $this;
    }

    /** Raw select expression, e.g. selectRaw('count(*) as total, status'). Never put user input here. */
    public function selectRaw(string $sql): static
    {
        $this->columns = [$sql];

        return $this;
    }

    public function join(string $table, string $first, string $operator, string $second, string $type = 'inner'): static
    {
        $this->joins[] = strtoupper($type).' JOIN '.self::quote($table).' ON '.self::quote($first).' '.$this->op($operator).' '.self::quote($second);

        return $this;
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): static
    {
        return $this->join($table, $first, $operator, $second, 'left');
    }

    // ---------------------------------------------------------------- where clauses

    /**
     * where('col', value) · where('col', '>=', value) · where(['a' => 1, 'b' => 2]) · where(fn ($q) => ...)
     */
    public function where(mixed $column, mixed $operator = null, mixed $value = null, string $boolean = 'and'): static
    {
        if ($column instanceof \Closure) {
            $nested = new static($this->table);
            $column($nested);
            if ($nested->wheres) {
                [$sql, $bindings] = $nested->compileWheres();
                $this->wheres[] = [$boolean, '('.$sql.')', $bindings];
            }

            return $this;
        }
        if (is_array($column)) {
            foreach ($column as $c => $v) {
                $this->where($c, '=', $v, $boolean);
            }

            return $this;
        }
        if (func_num_args() === 2 || ($value === null && ! in_array($operator, ['=', '!=', '<>', '<', '>', '<=', '>=', 'like', 'not like'], true))) {
            [$operator, $value] = ['=', $operator];
        }
        if ($value === null) {
            return $operator === '=' ? $this->whereNull($column, $boolean) : $this->whereNotNull($column, $boolean);
        }
        $this->wheres[] = [$boolean, self::quote($column).' '.$this->op($operator).' ?', [DB::prepareValue($value)]];

        return $this;
    }

    public function orWhere(mixed $column, mixed $operator = null, mixed $value = null): static
    {
        if (func_num_args() === 2) {
            return $this->where($column, '=', $operator, 'or');
        }

        return $this->where($column, $operator, $value, 'or');
    }

    public function whereNot(string $column, mixed $value): static
    {
        return $this->where($column, '!=', $value);
    }

    public function whereNull(string $column, string $boolean = 'and'): static
    {
        $this->wheres[] = [$boolean, self::quote($column).' IS NULL', []];

        return $this;
    }

    public function whereNotNull(string $column, string $boolean = 'and'): static
    {
        $this->wheres[] = [$boolean, self::quote($column).' IS NOT NULL', []];

        return $this;
    }

    public function orWhereNull(string $column): static
    {
        return $this->whereNull($column, 'or');
    }

    public function whereIn(string $column, array $values, string $boolean = 'and', bool $not = false): static
    {
        $values = array_values($values);
        if ($values === []) {
            $this->wheres[] = [$boolean, $not ? '1 = 1' : '0 = 1', []];

            return $this;
        }
        $this->wheres[] = [$boolean, self::quote($column).($not ? ' NOT' : '').' IN ('.implode(', ', array_fill(0, count($values), '?')).')', array_map([DB::class, 'prepareValue'], $values)];

        return $this;
    }

    public function whereNotIn(string $column, array $values): static
    {
        return $this->whereIn($column, $values, 'and', true);
    }

    public function orWhereIn(string $column, array $values): static
    {
        return $this->whereIn($column, $values, 'or');
    }

    public function whereBetween(string $column, array $range, string $boolean = 'and'): static
    {
        $this->wheres[] = [$boolean, self::quote($column).' BETWEEN ? AND ?', [DB::prepareValue($range[0]), DB::prepareValue($range[1])]];

        return $this;
    }

    /** Case-insensitive LIKE (MySQL's default collation). Pass the % yourself. */
    public function whereLike(string $column, string $pattern, string $boolean = 'and'): static
    {
        $this->wheres[] = [$boolean, self::quote($column).' LIKE ?', [$pattern]];

        return $this;
    }

    public function orWhereLike(string $column, string $pattern): static
    {
        return $this->whereLike($column, $pattern, 'or');
    }

    public function whereDate(string $column, string $operator, mixed $value = null): static
    {
        if (func_num_args() === 2) {
            [$operator, $value] = ['=', $operator];
        }
        $date = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) $value;
        $this->wheres[] = ['and', 'DATE('.self::quote($column).') '.$this->op($operator).' ?', [$date]];

        return $this;
    }

    /** Raw condition with ? placeholders. Never interpolate user input into $sql. */
    public function whereRaw(string $sql, array $bindings = [], string $boolean = 'and'): static
    {
        $this->wheres[] = [$boolean, $sql, array_map([DB::class, 'prepareValue'], $bindings)];

        return $this;
    }

    public function orWhereRaw(string $sql, array $bindings = []): static
    {
        return $this->whereRaw($sql, $bindings, 'or');
    }

    /** whereExists-style helper: where a related row exists. $sql is a full subquery using ? placeholders. */
    public function whereExistsRaw(string $sql, array $bindings = []): static
    {
        return $this->whereRaw('EXISTS ('.$sql.')', $bindings);
    }

    /** Runs $callback($this, $value) only when $value is truthy (or $default when given). */
    public function when(mixed $value, callable $callback, ?callable $default = null): static
    {
        if ($value) {
            $callback($this, $value);
        } elseif ($default) {
            $default($this, $value);
        }

        return $this;
    }

    // ---------------------------------------------------------------- order / limit

    public function orderBy(string $column, string $direction = 'asc'): static
    {
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        $this->orders[] = self::quote($column).' '.$direction;

        return $this;
    }

    public function orderByDesc(string $column): static
    {
        return $this->orderBy($column, 'desc');
    }

    public function orderByRaw(string $sql): static
    {
        $this->orders[] = $sql;

        return $this;
    }

    public function latest(string $column = 'created_at'): static
    {
        return $this->orderBy($column, 'desc')->orderBy($this->qualify('id'), 'desc');
    }

    public function oldest(string $column = 'created_at'): static
    {
        return $this->orderBy($column, 'asc');
    }

    public function groupBy(string ...$columns): static
    {
        foreach ($columns as $c) {
            $this->groups[] = self::quote($c);
        }

        return $this;
    }

    public function limit(int $limit): static
    {
        $this->limit = max(0, $limit);

        return $this;
    }

    public function take(int $limit): static
    {
        return $this->limit($limit);
    }

    public function offset(int $offset): static
    {
        $this->offset = max(0, $offset);

        return $this;
    }

    /** SELECT ... FOR UPDATE (inside DB::transaction). */
    public function lockForUpdate(): static
    {
        $this->lock = true;

        return $this;
    }

    public function withTrashed(): static
    {
        $this->trashed = 'with';

        return $this;
    }

    public function onlyTrashed(): static
    {
        $this->trashed = 'only';

        return $this;
    }

    // ---------------------------------------------------------------- execution

    /** @return list<object> models or stdClass rows */
    public function get(): array
    {
        [$sql, $bindings] = $this->toSql();
        $rows = DB::select($sql, $bindings);

        return $this->model ? array_map(fn ($r) => ($this->model)::hydrate((array) $r), $rows) : $rows;
    }

    public function first(): ?object
    {
        $clone = clone $this;
        $clone->limit = 1;

        return $clone->get()[0] ?? null;
    }

    public function firstOrFail(): object
    {
        return $this->first() ?? throw new HttpException(404);
    }

    public function find(int|string $id): ?object
    {
        return (clone $this)->where($this->qualify('id'), $id)->first();
    }

    public function findOrFail(int|string $id): object
    {
        return $this->find($id) ?? throw new HttpException(404);
    }

    public function exists(): bool
    {
        [$sql, $bindings] = (clone $this)->selectRaw('1')->limit(1)->toSql();

        return DB::first($sql, $bindings) !== null;
    }

    public function count(): int
    {
        $clone = clone $this;
        $clone->orders = [];
        $clone->limit = $clone->offset = null;
        if ($clone->groups) {
            [$sql, $bindings] = $clone->toSql();

            return (int) DB::scalar("select count(*) from ({$sql}) as counted", $bindings);
        }
        [$sql, $bindings] = $clone->selectRaw('count(*)')->toSql();

        return (int) DB::scalar($sql, $bindings);
    }

    public function sum(string $column): float
    {
        return (float) $this->aggregate('SUM', $column);
    }

    public function max(string $column): mixed
    {
        return $this->aggregate('MAX', $column);
    }

    public function min(string $column): mixed
    {
        return $this->aggregate('MIN', $column);
    }

    private function aggregate(string $fn, string $column): mixed
    {
        $clone = clone $this;
        $clone->orders = [];
        [$sql, $bindings] = $clone->selectRaw($fn.'('.self::quote($column).')')->toSql();

        return DB::scalar($sql, $bindings);
    }

    /** Value of one column of the first row. */
    public function value(string $column): mixed
    {
        [$sql, $bindings] = (clone $this)->select($column)->limit(1)->toSql();

        return DB::scalar($sql, $bindings);
    }

    /**
     * pluck('name') → list · pluck('name', 'id') → [id => name]
     *
     * @return array<int|string,mixed>
     */
    public function pluck(string $column, ?string $key = null): array
    {
        $clone = clone $this;
        $clone->columns = $key ? [self::quote($column).' AS `__v`', self::quote($key).' AS `__k`'] : [self::quote($column).' AS `__v`'];
        [$sql, $bindings] = $clone->toSql();
        $out = [];
        foreach (DB::select($sql, $bindings) as $row) {
            if ($key) {
                $out[$row->__k] = $row->__v;
            } else {
                $out[] = $row->__v;
            }
        }

        return $out;
    }

    public function paginate(int $perPage = 15, string $pageName = 'page'): Paginator
    {
        $page = max(1, (int) (request()->query($pageName) ?? 1));
        $total = $this->count();
        $items = (clone $this)->limit($perPage)->offset(($page - 1) * $perPage)->get();

        return new Paginator($items, $total, $perPage, $page, $pageName);
    }

    /** Calls $callback with batches of results, ordered by id. */
    public function chunk(int $size, callable $callback): void
    {
        $page = 0;
        do {
            $rows = (clone $this)->limit($size)->offset($page * $size)->get();
            if ($rows) {
                $callback($rows);
            }
            $page++;
        } while (count($rows) === $size);
    }

    public function insert(array $values): int
    {
        if ($values === []) {
            return 0;
        }
        $rows = array_is_list($values) && is_array($values[0] ?? null) ? $values : [$values];
        $columns = array_keys($rows[0]);
        $placeholders = '('.implode(', ', array_fill(0, count($columns), '?')).')';
        $bindings = [];
        foreach ($rows as $row) {
            foreach ($columns as $c) {
                $bindings[] = DB::prepareValue($row[$c] ?? null);
            }
        }
        $sql = 'INSERT INTO '.self::quote($this->table).' ('.implode(', ', array_map([self::class, 'quote'], $columns)).') VALUES '
            .implode(', ', array_fill(0, count($rows), $placeholders));

        return DB::affecting($sql, $bindings);
    }

    public function insertGetId(array $values): int
    {
        $this->insert($values);

        return DB::lastInsertId();
    }

    public function update(array $values): int
    {
        if ($values === []) {
            return 0;
        }
        $sets = [];
        $bindings = [];
        foreach ($values as $column => $value) {
            $sets[] = self::quote($column).' = ?';
            $bindings[] = DB::prepareValue($value);
        }
        [$where, $whereBindings] = $this->compileWheres(true);
        $sql = 'UPDATE '.self::quote($this->table).' SET '.implode(', ', $sets).($where ? ' WHERE '.$where : '');

        return DB::affecting($sql, array_merge($bindings, $whereBindings));
    }

    public function increment(string $column, int|float $by = 1, array $extra = []): int
    {
        return $this->adjust($column, $by, $extra);
    }

    public function decrement(string $column, int|float $by = 1, array $extra = []): int
    {
        return $this->adjust($column, -$by, $extra);
    }

    private function adjust(string $column, int|float $by, array $extra): int
    {
        $sets = [self::quote($column).' = '.self::quote($column).' + ?'];
        $bindings = [$by];
        foreach ($extra as $c => $v) {
            $sets[] = self::quote($c).' = ?';
            $bindings[] = DB::prepareValue($v);
        }
        [$where, $whereBindings] = $this->compileWheres(true);

        return DB::affecting('UPDATE '.self::quote($this->table).' SET '.implode(', ', $sets).($where ? ' WHERE '.$where : ''), array_merge($bindings, $whereBindings));
    }

    /** Hard delete of the matching rows. */
    public function delete(): int
    {
        [$where, $bindings] = $this->compileWheres(true);

        return DB::affecting('DELETE FROM '.self::quote($this->table).($where ? ' WHERE '.$where : ''), $bindings);
    }

    // ---------------------------------------------------------------- compilation

    /** @return array{0:string,1:array} */
    public function toSql(): array
    {
        [$where, $bindings] = $this->compileWheres();
        $sql = 'SELECT '.implode(', ', $this->columns).' FROM '.self::quote($this->table)
            .($this->joins ? ' '.implode(' ', $this->joins) : '')
            .($where ? ' WHERE '.$where : '')
            .($this->groups ? ' GROUP BY '.implode(', ', $this->groups) : '')
            .($this->orders ? ' ORDER BY '.implode(', ', $this->orders) : '')
            .($this->limit !== null ? ' LIMIT '.$this->limit : '')
            .($this->offset !== null ? ($this->limit === null ? ' LIMIT 18446744073709551615' : '').' OFFSET '.$this->offset : '')
            .($this->lock ? ' FOR UPDATE' : '');

        return [$sql, array_merge($this->joinBindings, $bindings)];
    }

    /** @return array{0:string,1:array} */
    private function compileWheres(bool $forWrite = false): array
    {
        $wheres = $this->wheres;
        if ($this->model && ($this->model)::usesSoftDeletes() && $this->trashed !== 'with') {
            $wheres[] = ['and', self::quote($this->qualify('deleted_at')).($this->trashed === 'only' ? ' IS NOT NULL' : ' IS NULL'), []];
        }
        $sql = '';
        $bindings = [];
        foreach ($wheres as $i => [$boolean, $clause, $b]) {
            $sql .= ($i === 0 ? '' : ' '.strtoupper($boolean).' ').$clause;
            array_push($bindings, ...$b);
        }

        return [$sql, $bindings];
    }

    private function qualify(string $column): string
    {
        return $this->joins ? $this->table.'.'.$column : $column;
    }

    private function op(string $operator): string
    {
        $operator = strtolower(trim($operator));
        if (! in_array($operator, ['=', '!=', '<>', '<', '>', '<=', '>=', 'like', 'not like'], true)) {
            throw new \InvalidArgumentException("Invalid operator: {$operator}");
        }

        return strtoupper($operator);
    }

    /** Model scopes: Product::query()->published() calls Product::scopePublished($query). */
    public function __call(string $method, array $args): mixed
    {
        $scope = 'scope'.ucfirst($method);
        if ($this->model && method_exists($this->model, $scope)) {
            return ($this->model)::$scope($this, ...$args) ?? $this;
        }
        throw new \BadMethodCallException("Unknown query method {$method}()");
    }
}
