<?php

$sqlitePath = __DIR__.'/../database/database.sqlite';
$outputPath = __DIR__.'/../database/cbm_data_for_mysql.sql';
$gzPath = $outputPath.'.gz';

if (! file_exists($sqlitePath)) {
    exit("database.sqlite not found!\n");
}

$pdo = new PDO("sqlite:{$sqlitePath}");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$tables = $pdo->query(
    "SELECT name FROM sqlite_master
     WHERE type = 'table'
       AND name NOT LIKE 'sqlite\\_%' ESCAPE '\\'
       AND name NOT LIKE 'telescope\\_%' ESCAPE '\\'
       AND name NOT LIKE '%\\_fts%' ESCAPE '\\'
       AND (sql IS NULL OR UPPER(sql) NOT LIKE 'CREATE VIRTUAL TABLE%')
     ORDER BY name"
)->fetchAll(PDO::FETCH_COLUMN);

// Exclude ephemeral session / cache / queue / migrations tables from dump
$exclude = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'migrations'];

$out = fopen($outputPath, 'w');
if ($out === false) {
    exit("Unable to open {$outputPath} for writing.\n");
}

$gzOut = gzopen($gzPath, 'wb9');
if ($gzOut === false) {
    fclose($out);
    exit("Unable to open {$gzPath} for writing.\n");
}

$write = static function (string $chunk) use ($out, $gzOut): void {
    fwrite($out, $chunk);
    gzwrite($gzOut, $chunk);
};

$write("-- CBM Data Dump from SQLite to MySQL\n");
$write('-- Generated at: '.date('c')."\n");
$write("SET FOREIGN_KEY_CHECKS = 0;\n");
$write("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
$write("SET TIME_ZONE = '+00:00';\n");
$write("SET NAMES utf8mb4;\n\n");

$totalExported = 0;

foreach ($tables as $table) {
    if (in_array($table, $exclude, true)) {
        continue;
    }

    $count = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    if ($count === 0) {
        continue;
    }

    echo "Exporting {$table} ({$count} rows)...\n";
    $write("-- Table: {$table} ({$count} rows)\n");
    $write("DELETE FROM `{$table}`;\n");

    $stmt = $pdo->query("SELECT * FROM `{$table}`");
    $batch = [];
    $columns = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($columns === []) {
            $columns = array_keys($row);
        }

        $values = [];
        foreach ($row as $col => $val) {
            if ($table === 'users' && $col === 'is_default_password') {
                $val = 1;
            }
            if ($val === null) {
                $values[] = 'NULL';
            } elseif (is_int($val) || is_float($val)) {
                $values[] = (string) $val;
            } else {
                $escaped = str_replace(['\\', "'", "\0", "\n", "\r"], ['\\\\', "\\'", '\\0', '\\n', '\\r'], (string) $val);
                $values[] = "'{$escaped}'";
            }
        }
        $batch[] = '('.implode(', ', $values).')';

        if (count($batch) >= 250) {
            $colList = '`'.implode('`, `', $columns).'`';
            $write("INSERT INTO `{$table}` ({$colList}) VALUES\n".implode(",\n", $batch).";\n");
            $batch = [];
        }
    }

    if ($batch !== []) {
        $colList = '`'.implode('`, `', $columns).'`';
        $write("INSERT INTO `{$table}` ({$colList}) VALUES\n".implode(",\n", $batch).";\n");
    }

    $write("\n");
    $totalExported += $count;
}

$write("SET FOREIGN_KEY_CHECKS = 1;\n");
fclose($out);
gzclose($gzOut);

$sizeMb = round(filesize($outputPath) / 1024 / 1024, 2);
$gzSizeMb = round(filesize($gzPath) / 1024 / 1024, 2);
echo "Exported {$totalExported} rows to {$outputPath} ({$sizeMb} MB)\n";
echo "Compressed to {$gzPath} ({$gzSizeMb} MB)\n";
