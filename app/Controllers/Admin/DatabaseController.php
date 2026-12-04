<?php

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Core\Paginator;
use App\Core\QueryBuilder;
use App\Core\Request;
use App\Services\AuditLogger;

/**
 * Read-only database browser for Super Admins. Nothing can be changed here.
 * Tables that hold sessions, reset tokens or rate-limit counters are not listed,
 * and secret columns (password hashes, tokens) are never shown.
 */
class DatabaseController
{
    private const HIDDEN_TABLES = [
        'sessions', 'password_reset_tokens', 'rate_limits', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
    ];

    private const HIDDEN_COLUMNS = [
        'password', 'remember_token', 'token', 'payload', 'two_factor_secret', 'two_factor_recovery_codes',
    ];

    /** Binary columns (image files) are shown as a size instead of raw bytes. */
    private const BINARY_COLUMNS = ['media_contents.data'];

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): string
    {
        $tables = array_map(fn (string $name) => [
            'name' => $name,
            'label' => self::headline($name),
            'rows' => DB::table($name)->count(),
        ], $this->tables());

        return view('admin/database/index', [
            'tables' => $tables,
            'driver' => 'mysql',
            'database' => (string) DB::scalar('SELECT DATABASE()'),
        ]);
    }

    public function show(Request $request, string $table): string
    {
        abort_unless(in_array($table, $this->tables(), true), 404);

        $columns = array_map(fn ($r) => (string) $r->c, DB::select(
            'SELECT column_name AS c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? ORDER BY ordinal_position',
            [$table]
        ));
        $visible = array_values(array_diff($columns, self::HIDDEN_COLUMNS));
        $hidden = array_values(array_intersect($columns, self::HIDDEN_COLUMNS));
        $binary = array_values(array_filter($visible, fn ($c) => in_array("{$table}.{$c}", self::BINARY_COLUMNS, true)));

        // Table and column names come from information_schema and are quoted; nothing from the request reaches the SQL.
        $select = array_map(fn ($c) => in_array($c, $binary, true)
            ? 'LENGTH('.QueryBuilder::quote($c).') AS '.QueryBuilder::quote($c)
            : QueryBuilder::quote($c), $visible);
        $sql = 'SELECT '.($select ? implode(', ', $select) : '1 AS `_`').' FROM '.QueryBuilder::quote($table)
            .(in_array('id', $columns, true) ? ' ORDER BY `id` DESC' : '');

        $perPage = 50;
        $page = max(1, (int) $request->query('page', 1));
        $total = DB::table($table)->count();
        $items = DB::select($sql.' LIMIT '.$perPage.' OFFSET '.(($page - 1) * $perPage));
        $rows = new Paginator($items, $total, $perPage, $page);

        if ($rows->onFirstPage()) {
            $this->audit->log('database.table_viewed', null, ['table' => $table]);
        }

        return view('admin/database/show', [
            'table' => $table,
            'label' => self::headline($table),
            'columns' => $visible,
            'binary' => $binary,
            'hidden' => $hidden,
            'rows' => $rows,
        ]);
    }

    /** @return list<string> */
    private function tables(): array
    {
        $names = array_map(fn ($r) => (string) $r->t, DB::select(
            "SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'"
        ));
        $names = array_values(array_filter($names, fn ($n) => ! in_array($n, self::HIDDEN_TABLES, true)));
        sort($names);

        return $names;
    }

    /** "audit_logs" → "Audit Logs" (Laravel's Str::headline). */
    private static function headline(string $name): string
    {
        return ucwords(str_replace(['_', '-'], ' ', $name));
    }
}
