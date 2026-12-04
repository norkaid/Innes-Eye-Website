<?php

namespace App\Core;

use PDO;
use PDOStatement;

/**
 * MySQL access through PDO. Every query uses bound parameters.
 *
 *   DB::select('select * from branches where is_active = ?', [1])   // list of stdClass
 *   DB::table('branches')->where('is_active', 1)->get()             // query builder
 *   DB::transaction(fn () => ...)
 */
class DB
{
    private static ?PDO $pdo = null;

    private static int $transactions = 0;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = config('database');
            $dsn = $c['socket']
                ? "mysql:unix_socket={$c['socket']};dbname={$c['database']};charset={$c['charset']}"
                : "mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset={$c['charset']}";
            self::$pdo = new PDO($dsn, (string) $c['username'], (string) $c['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
            $tz = (new \DateTime())->format('P');
            self::$pdo->exec("SET NAMES {$c['charset']} COLLATE {$c['collation']}, time_zone = '{$tz}', sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
        }

        return self::$pdo;
    }

    /** Replace the connection (tests). */
    public static function setPdo(?PDO $pdo): void
    {
        self::$pdo = $pdo;
        self::$transactions = 0;
    }

    public static function table(string $table): QueryBuilder
    {
        return new QueryBuilder($table);
    }

    public static function statement(string $sql, array $bindings = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        foreach (array_values($bindings) as $i => $value) {
            $stmt->bindValue($i + 1, self::prepareValue($value), match (true) {
                is_int($value), is_bool($value) => PDO::PARAM_INT,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            });
        }
        $stmt->execute();

        return $stmt;
    }

    /** @return list<object> */
    public static function select(string $sql, array $bindings = []): array
    {
        return self::statement($sql, $bindings)->fetchAll();
    }

    public static function first(string $sql, array $bindings = []): ?object
    {
        $row = self::statement($sql, $bindings)->fetch();

        return $row === false ? null : $row;
    }

    /** First column of the first row. */
    public static function scalar(string $sql, array $bindings = []): mixed
    {
        $value = self::statement($sql, $bindings)->fetchColumn();

        return $value === false ? null : $value;
    }

    /** Runs an insert/update/delete and returns the number of affected rows. */
    public static function affecting(string $sql, array $bindings = []): int
    {
        return self::statement($sql, $bindings)->rowCount();
    }

    public static function lastInsertId(): int
    {
        return (int) self::pdo()->lastInsertId();
    }

    /**
     * Runs $callback in a transaction (nested calls join the outer one) and returns its result.
     *
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        if (self::$transactions > 0) {
            // Nested: a savepoint, so a failure rolls back only the inner work.
            $level = ++self::$transactions;
            $pdo->exec("SAVEPOINT trans{$level}");
            try {
                $result = $callback();
                $pdo->exec("RELEASE SAVEPOINT trans{$level}");

                return $result;
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->exec("ROLLBACK TO SAVEPOINT trans{$level}");
                }
                throw $e;
            } finally {
                self::$transactions--;
            }
        }
        $pdo->beginTransaction();
        self::$transactions = 1;
        try {
            $result = $callback();
            $pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } finally {
            self::$transactions = 0;
        }
    }

    /** Tests: wrap each test in a transaction that is rolled back afterwards. */
    public static function beginTestTransaction(): void
    {
        self::pdo()->beginTransaction();
        self::$transactions = 1;
    }

    public static function rollbackTestTransaction(): void
    {
        if (self::$pdo && self::$pdo->inTransaction()) {
            self::$pdo->rollBack();
        }
        self::$transactions = 0;
    }

    public static function hasTable(string $table): bool
    {
        return (bool) self::scalar('select count(*) from information_schema.tables where table_schema = database() and table_name = ?', [$table]);
    }

    /** Converts PHP values to what MySQL expects. */
    public static function prepareValue(mixed $value): mixed
    {
        return match (true) {
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
            $value instanceof \BackedEnum => $value->value,
            is_bool($value) => $value ? 1 : 0,
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => $value,
        };
    }
}
