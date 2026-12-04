<?php

namespace App\Core;

/**
 * Creates the tables from database/schema.sql on an empty database, then applies any
 * database/migrations/*.sql files not yet recorded in schema_migrations (in file-name order).
 */
class Migrator
{
    /** @return list<string> what was done */
    public static function migrate(): array
    {
        $done = [];
        if (! DB::hasTable('users')) {
            self::runFile(BASE_PATH.'/database/schema.sql');
            $done[] = 'Created all tables (database/schema.sql)';
            // A new database already contains everything the migration files would add.
            foreach (self::files() as $file) {
                DB::table('schema_migrations')->insert(['migration' => basename($file), 'applied_at' => Date::now()]);
            }

            return $done;
        }
        $applied = DB::table('schema_migrations')->pluck('migration');
        foreach (self::files() as $file) {
            if (! in_array(basename($file), $applied, true)) {
                self::runFile($file);
                DB::table('schema_migrations')->insert(['migration' => basename($file), 'applied_at' => Date::now()]);
                $done[] = 'Applied '.basename($file);
            }
        }

        return $done;
    }

    /** Drops every table in the database. */
    public static function dropAll(): void
    {
        $tables = array_map(fn ($r) => $r->t, DB::select('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = database()'));
        DB::pdo()->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $t) {
            DB::pdo()->exec('DROP TABLE IF EXISTS `'.str_replace('`', '', $t).'`');
        }
        DB::pdo()->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    /** @return list<string> */
    private static function files(): array
    {
        $files = glob(BASE_PATH.'/database/migrations/*.sql') ?: [];
        sort($files);

        return $files;
    }

    private static function runFile(string $file): void
    {
        $sql = (string) file_get_contents($file);
        // Strip "-- comments" and split on semicolons at line ends.
        $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (preg_split('/;\s*$/m', $sql) ?: [] as $statement) {
            if (trim($statement) !== '') {
                DB::pdo()->exec($statement);
            }
        }
    }
}
