<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Monthly partitioned database backup stored in storage/app/backups/{YYYY}/{MM}-{MonthName}/.
 * Each year is partitioned into 12 monthly folders. Existing backups in the same month are
 * moved into {partition}/archive/ instead of being overwritten or deleted.
 */
class BackupDatabase extends Command
{
    /** @var array<int, string> */
    public const MONTH_PARTITIONS = [
        1 => '01-Januari',
        2 => '02-Februari',
        3 => '03-Maret',
        4 => '04-April',
        5 => '05-Mei',
        6 => '06-Juni',
        7 => '07-Juli',
        8 => '08-Agustus',
        9 => '09-September',
        10 => '10-Oktober',
        11 => '11-November',
        12 => '12-Desember',
    ];

    protected $signature = 'app:backup-database
        {--month= : Target partition month in YYYY-MM format (defaults to current month)}
        {--path= : Base backup directory (defaults to storage/app/backups)}';

    protected $description = 'Back up the database into 12 monthly partitions per year, moving previous copies to archive without overwriting';

    public function handle(): int
    {
        $targetDate = $this->resolveTargetDate();
        if ($targetDate === null) {
            return self::FAILURE;
        }

        $baseDir = rtrim((string) ($this->option('path') ?: storage_path('app/backups')), '/\\');
        $year = $targetDate->format('Y');
        $monthNum = (int) $targetDate->format('n');
        $yearDir = $baseDir.DIRECTORY_SEPARATOR.$year;

        // Ensure all 12 monthly partition directories exist for the target year
        foreach (self::MONTH_PARTITIONS as $folder) {
            File::ensureDirectoryExists($yearDir.DIRECTORY_SEPARATOR.$folder);
        }

        $partitionName = self::MONTH_PARTITIONS[$monthNum];
        $partitionDir = $yearDir.DIRECTORY_SEPARATOR.$partitionName;

        // Move any existing backup files in this month's partition to archive/ (never overwrite or delete)
        $movedCount = $this->archiveExistingBackups($partitionDir);
        if ($movedCount > 0) {
            $this->line("Dipindahkan {$movedCount} backup sebelumnya ke {$partitionName}/archive");
        }

        $stamp = now()->format('Ymd-His');
        $monthKey = $targetDate->format('Ym');
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $target = $this->uniqueTargetPath($partitionDir, "db-{$monthKey}-{$stamp}", 'sqlite');
            DB::statement('VACUUM INTO '.DB::connection()->getPdo()->quote($target));
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $c = config('database.connections.'.config('database.default'));
            $target = $this->uniqueTargetPath($partitionDir, "db-{$monthKey}-{$stamp}", 'sql');
            $process = new Process(
                ['mysqldump', '--single-transaction', '--routines', '-h', $c['host'], '-P', (string) $c['port'], '-u', $c['username'], $c['database'], '--result-file='.$target],
                null,
                ['MYSQL_PWD' => (string) $c['password']],
            );
            $process->setTimeout(600)->run();
            if (! $process->isSuccessful()) {
                $this->error('mysqldump gagal: '.trim($process->getErrorOutput()));

                return self::FAILURE;
            }
        } else {
            $this->error("Driver {$driver} belum didukung oleh perintah ini.");

            return self::FAILURE;
        }

        $size = round(filesize($target) / 1048576, 2);
        $this->writeYearManifest($yearDir, (int) $year);
        $this->info("Backup partisi {$year}/{$partitionName}: ".basename($target)." ({$size} MB)");

        return self::SUCCESS;
    }

    private function resolveTargetDate(): ?Carbon
    {
        $monthOption = trim((string) $this->option('month'));
        if ($monthOption === '') {
            return now();
        }

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthOption)) {
            $this->error('Format --month harus YYYY-MM (contoh: 2026-11).');

            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $monthOption.'-01')->startOfMonth();
    }

    /**
     * Move existing active backup files in the partition folder into {partitionDir}/archive/
     * so nothing is ever overwritten or deleted.
     */
    private function archiveExistingBackups(string $partitionDir): int
    {
        $existing = collect(File::files($partitionDir))
            ->filter(fn ($file) => str_starts_with($file->getFilename(), 'db-')
                && in_array(strtolower($file->getExtension()), ['sqlite', 'sql'], true));

        if ($existing->isEmpty()) {
            return 0;
        }

        $archiveDir = $partitionDir.DIRECTORY_SEPARATOR.'archive';
        File::ensureDirectoryExists($archiveDir);

        $moved = 0;
        foreach ($existing as $file) {
            $baseName = pathinfo($file->getFilename(), PATHINFO_FILENAME);
            $ext = $file->getExtension();
            $destination = $this->uniqueTargetPath($archiveDir, $baseName, $ext);
            File::move($file->getPathname(), $destination);
            $moved++;
        }

        return $moved;
    }

    private function uniqueTargetPath(string $directory, string $baseName, string $extension): string
    {
        $candidate = $directory.DIRECTORY_SEPARATOR."{$baseName}.{$extension}";
        if (! File::exists($candidate)) {
            return $candidate;
        }

        $version = 2;
        while (File::exists($directory.DIRECTORY_SEPARATOR."{$baseName}-v{$version}.{$extension}")) {
            $version++;
        }

        return $directory.DIRECTORY_SEPARATOR."{$baseName}-v{$version}.{$extension}";
    }

    private function writeYearManifest(string $yearDir, int $year): void
    {
        $partitions = [];

        foreach (self::MONTH_PARTITIONS as $month => $folder) {
            $dir = $yearDir.DIRECTORY_SEPARATOR.$folder;
            $activeFiles = File::isDirectory($dir)
                ? collect(File::files($dir))
                    ->filter(fn ($f) => str_starts_with($f->getFilename(), 'db-'))
                    ->sortByDesc(fn ($f) => $f->getMTime())
                    ->values()
                : collect();

            $archiveDir = $dir.DIRECTORY_SEPARATOR.'archive';
            $archivedCount = File::isDirectory($archiveDir)
                ? collect(File::files($archiveDir))
                    ->filter(fn ($f) => str_starts_with($f->getFilename(), 'db-'))
                    ->count()
                : 0;

            $latest = $activeFiles->first();
            $partitions[$folder] = [
                'month' => $month,
                'latest_file' => $latest?->getFilename(),
                'size_mb' => $latest ? round($latest->getSize() / 1048576, 2) : null,
                'archived_copies' => $archivedCount,
            ];
        }

        File::put(
            $yearDir.DIRECTORY_SEPARATOR.'manifest.json',
            json_encode([
                'year' => $year,
                'schedule' => 'monthly (tanggal 1, 02:00)',
                'overwrite_policy' => 'move_to_archive',
                'updated_at' => now()->toIso8601String(),
                'partitions' => $partitions,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }
}
