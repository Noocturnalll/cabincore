<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memoizes Schema::hasTable() and Schema::hasColumn() lookups to eliminate dozens
 * of repetitive sqlite_master / information_schema queries on every page load.
 *
 * True results are cached across the PHP process (keyed by connection + database name);
 * false results are cached only for the current HTTP request so newly created tables
 * are detected immediately on subsequent requests or migrations.
 */
class SchemaCache
{
    /** @var array<string, bool> */
    private static array $tableTrue = [];

    /** @var array<string, bool> */
    private static array $columnTrue = [];

    /** @var array<string, bool> */
    private static array $requestFalse = [];

    private static ?int $requestId = null;

    public static function hasTable(string $table, ?string $connection = null): bool
    {
        self::syncRequestBoundary();

        $key = self::connectionKey($connection).'|'.$table;
        if (isset(self::$tableTrue[$key])) {
            return true;
        }

        $falseKey = 't|'.$key;
        if (isset(self::$requestFalse[$falseKey])) {
            return false;
        }

        $exists = $connection !== null
            ? Schema::connection($connection)->hasTable($table)
            : Schema::hasTable($table);

        if ($exists) {
            self::$tableTrue[$key] = true;

            return true;
        }

        self::$requestFalse[$falseKey] = true;

        return false;
    }

    public static function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        self::syncRequestBoundary();

        $key = self::connectionKey($connection).'|'.$table.'|'.$column;
        if (isset(self::$columnTrue[$key])) {
            return true;
        }

        $falseKey = 'c|'.$key;
        if (isset(self::$requestFalse[$falseKey])) {
            return false;
        }

        $exists = $connection !== null
            ? Schema::connection($connection)->hasColumn($table, $column)
            : Schema::hasColumn($table, $column);

        if ($exists) {
            self::$columnTrue[$key] = true;

            return true;
        }

        self::$requestFalse[$falseKey] = true;

        return false;
    }

    public static function flush(): void
    {
        self::$tableTrue = [];
        self::$columnTrue = [];
        self::$requestFalse = [];
        self::$requestId = null;
    }

    private static function syncRequestBoundary(): void
    {
        $id = app()->bound('request') ? spl_object_id(request()) : 0;
        if (self::$requestId !== $id) {
            self::$requestId = $id;
            self::$requestFalse = [];
        }
    }

    private static function connectionKey(?string $connection): string
    {
        $name = $connection ?? DB::getDefaultConnection();
        $dbName = (string) (DB::connection($name)->getDatabaseName() ?? '');

        return $name.'|'.$dbName;
    }
}
