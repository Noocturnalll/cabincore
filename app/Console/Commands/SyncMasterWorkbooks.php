<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\TrainingCourse;
use App\Services\Hr\HrExcelImporter;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

#[Signature('hr:sync-master-workbooks {--file= : Path to the master HR Excel workbook} {--dry-run : Report changes without persisting to the database}')]
#[Description('Syncs company (BAT/AAS), phone numbers, TMT join dates, and separated employees (Resign/Mutasi/PHK) from the master HR workbook')]
class SyncMasterWorkbooks extends Command
{
    /** @var array<string, string> */
    private const INDONESIAN_MONTHS = [
        'JANUARI' => 'January',
        'FEBRUARI' => 'February',
        'PEBRUARI' => 'February',
        'MARET' => 'March',
        'APRIL' => 'April',
        'MEI' => 'May',
        'JUNI' => 'June',
        'JULI' => 'July',
        'AGUSTUS' => 'August',
        'SEPTEMBER' => 'September',
        'OKTOBER' => 'October',
        'NOVEMBER' => 'November',
        'NOPEMBER' => 'November',
        'DESEMBER' => 'December',
    ];

    public function handle(HrExcelImporter $hrImporter): int
    {
        @ini_set('memory_limit', '2G');

        $path = $this->resolveWorkbookPath((string) $this->option('file'));
        if ($path === null || ! is_file($path)) {
            $this->error('Master HR Excel workbook was not found.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $this->info(($dryRun ? '[DRY RUN] ' : '').'Reading workbook: '.$path);

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $sheetNames = $reader->listWorksheetNames($path);

        $targetSheets = [];
        $databaseSheet = $this->findSheetName($sheetNames, ['DATABASE ', 'DATABASE']);
        $sheet2 = $this->findSheetName($sheetNames, ['Sheet2']);
        $resignSheet = $this->findSheetName($sheetNames, ['RISIGN, MUTASI, PHK 2025 - 2026', 'RESIGN, MUTASI, PHK 2025 - 2026']);

        foreach ([$databaseSheet, $sheet2, $resignSheet] as $name) {
            if ($name !== null) {
                $targetSheets[] = $name;
            }
        }

        if ($targetSheets === []) {
            $this->error('None of the expected sheets (DATABASE, Sheet2, RISIGN, MUTASI, PHK 2025 - 2026) were found.');

            return self::FAILURE;
        }

        $reader->setLoadSheetsOnly($targetSheets);
        $spreadsheet = $reader->load($path);

        /** @var array<string, Employee> $employeesByNik */
        $employeesByNik = Employee::withTrashed()
            ->get()
            ->keyBy(static fn (Employee $e): string => strtoupper(trim((string) $e->nik)));

        $stats = [
            'database_matched' => 0,
            'company_updated' => 0,
            'phones_updated' => 0,
            'join_dates_updated' => 0,
            'separated_updated' => 0,
            'separated_created' => 0,
            'separated_unparsed_dates' => 0,
        ];

        // 1. DATABASE sheet: directorate/company, join_date, gender, supervisor
        if ($databaseSheet !== null) {
            $ws = $spreadsheet->getSheetByName($databaseSheet);
            if ($ws instanceof Worksheet) {
                $rows = $this->readTableRows($ws, ['NAMA', 'NO. ID']);
                foreach ($rows as $r) {
                    $nik = $this->normalizeNik($r['NO. ID'] ?? null);
                    if ($nik === null || ! isset($employeesByNik[$nik])) {
                        continue;
                    }
                    $stats['database_matched']++;
                    $emp = $employeesByNik[$nik];

                    $dir = trim((string) ($r['DIREKTORAT'] ?? ''));
                    $company = TrainingCourse::normalizeCompanyCode($dir);
                    $joinDate = $this->parseDateValue($r['TMT'] ?? null);
                    $gender = strtoupper(trim((string) ($r['JENIS KELAMIN'] ?? '')));
                    $supervisor = $this->firstMatchingColumn($r, 'ATASAN LANGSUNG');

                    $dirty = false;
                    if ($dir !== '' && ($emp->directorate === null || trim((string) $emp->directorate) === '')) {
                        $emp->directorate = $dir;
                        $dirty = true;
                    }
                    if ($company !== null && ($emp->company === null || trim((string) $emp->company) === '')) {
                        $emp->company = $company;
                        $stats['company_updated']++;
                        $dirty = true;
                    }
                    if ($joinDate !== null && $emp->join_date === null) {
                        $emp->join_date = $joinDate;
                        $stats['join_dates_updated']++;
                        $dirty = true;
                    }
                    if (in_array($gender, ['L', 'P'], true) && ($emp->gender === null || trim((string) $emp->gender) === '')) {
                        $emp->gender = $gender;
                        $dirty = true;
                    }
                    if ($supervisor !== null && ($emp->supervisor_name === null || trim((string) $emp->supervisor_name) === '')) {
                        $emp->supervisor_name = $supervisor;
                        $dirty = true;
                    }

                    if ($dirty && ! $dryRun) {
                        $emp->save();
                    }
                }
            }
        }

        // 2. Sheet2: phone numbers (NOMOR HP) and TMT join dates — never read KTP/KK/NPWP/BPJS
        if ($sheet2 !== null) {
            $ws = $spreadsheet->getSheetByName($sheet2);
            if ($ws instanceof Worksheet) {
                $rows = $this->readTableRows($ws, ['NAMA', 'NOMOR ID']);
                foreach ($rows as $r) {
                    $nik = $this->normalizeNik($r['NOMOR ID'] ?? null);
                    if ($nik === null || ! isset($employeesByNik[$nik])) {
                        continue;
                    }
                    $emp = $employeesByNik[$nik];
                    $phone = $this->normalizePhone($r['NOMOR HP'] ?? null);
                    $joinDate = $this->parseDateValue($r['TMT'] ?? null);

                    $dirty = false;
                    if ($phone !== null && ($emp->phone === null || trim((string) $emp->phone) === '')) {
                        $emp->phone = $phone;
                        $stats['phones_updated']++;
                        $dirty = true;
                    }
                    if ($joinDate !== null && $emp->join_date === null) {
                        $emp->join_date = $joinDate;
                        $stats['join_dates_updated']++;
                        $dirty = true;
                    }

                    if ($dirty && ! $dryRun) {
                        $emp->save();
                    }
                }
            }
        }

        // 3. RISIGN, MUTASI, PHK 2025 - 2026: strictly match on normalized NIK (never name)
        if ($resignSheet !== null) {
            $ws = $spreadsheet->getSheetByName($resignSheet);
            if ($ws instanceof Worksheet) {
                $rows = $this->readTableRows($ws, ['NAMA', 'NO. ID']);
                foreach ($rows as $r) {
                    $nik = $this->normalizeNik($r['NO. ID'] ?? null);
                    $name = trim((string) ($r['NAMA'] ?? ''));
                    if ($nik === null || $name === '') {
                        continue;
                    }

                    $station = strtoupper(trim((string) ($r['STATION'] ?? ''))) ?: null;
                    $jabatan = trim((string) ($r['JABATAN'] ?? '')) ?: null;
                    $rawResignDate = $r['TANGGAL RESIGN'] ?? null;
                    $resignDate = $this->parseDateValue($rawResignDate);
                    if ($rawResignDate !== null && trim((string) $rawResignDate) !== '' && $resignDate === null) {
                        $stats['separated_unparsed_dates']++;
                    }

                    $ket = trim((string) ($r['RESIGN\\MUTASI\\PHK'] ?? $this->firstMatchingColumn($r, 'RESIGN') ?? 'RESIGN'));
                    $ketUpper = strtoupper($ket);
                    $status = str_contains($ketUpper, 'MUTASI') ? 'Nonaktif' : 'Resign';

                    $existing = $employeesByNik[$nik] ?? null;
                    if ($existing instanceof Employee) {
                        $dirty = false;
                        if ($existing->status !== $status) {
                            $existing->status = $status;
                            $dirty = true;
                        }
                        if ($resignDate !== null && $existing->resign_date?->toDateString() !== $resignDate) {
                            $existing->resign_date = $resignDate;
                            $dirty = true;
                        }
                        if ($ket !== '' && $existing->resign_reason !== $ket) {
                            $existing->resign_reason = $ket;
                            $dirty = true;
                        }
                        if ($station !== null && ($existing->station === null || trim((string) $existing->station) === '')) {
                            $existing->station = $station;
                            $dirty = true;
                        }
                        if ($jabatan !== null && ($existing->job_title === null || trim((string) $existing->job_title) === '')) {
                            $existing->job_title = $jabatan;
                            $dirty = true;
                        }
                        if ($existing->trashed()) {
                            $existing->deleted_at = null;
                            $dirty = true;
                        }
                        if ($dirty) {
                            $stats['separated_updated']++;
                            if (! $dryRun) {
                                $existing->save();
                            }
                        }
                    } else {
                        $divisionId = $jabatan !== null ? $hrImporter->divisionFor($jabatan) : null;
                        $inferredCompany = TrainingCourse::normalizeCompanyCode(
                            EmployeeTraining::query()
                                ->whereRaw('UPPER(employee_nik) = ?', [$nik])
                                ->value('company')
                        );

                        $newEmp = new Employee([
                            'nik' => $nik,
                            'name' => $name,
                            'station' => $station,
                            'job_title' => $jabatan,
                            'division_id' => $divisionId,
                            'company' => $inferredCompany,
                            'directorate' => $inferredCompany,
                            'contract_type' => 'PKWT',
                            'status' => $status,
                            'resign_date' => $resignDate,
                            'resign_reason' => $ket !== '' ? $ket : 'RESIGN',
                        ]);

                        $stats['separated_created']++;
                        if (! $dryRun) {
                            $newEmp->save();
                            $employeesByNik[$nik] = $newEmp;
                        }
                    }
                }
            }
        }

        foreach ($stats as $key => $val) {
            $this->line(" - {$key}: {$val}");
        }

        return self::SUCCESS;
    }

    private function resolveWorkbookPath(string $option): ?string
    {
        if (trim($option) !== '') {
            return is_file($option) ? $option : base_path($option);
        }

        $preferred = base_path('files/DATABASE KARYAWAN CLUSTER CABIN MAINTENANCE OKTOBER  2026.xlsx');
        if (is_file($preferred)) {
            return $preferred;
        }

        $matches = glob(base_path('files/DATABASE KARYAWAN*.xlsx'));
        if (is_array($matches) && $matches !== []) {
            return $matches[0];
        }

        return null;
    }

    /**
     * @param  array<int, string>  $available
     * @param  array<int, string>  $candidates
     */
    private function findSheetName(array $available, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            foreach ($available as $name) {
                if (strcasecmp(trim($name), trim($candidate)) === 0) {
                    return $name;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $requiredHeaders
     * @return array<int, array<string, mixed>>
     */
    private function readTableRows(Worksheet $ws, array $requiredHeaders): array
    {
        $highestCol = Coordinate::columnIndexFromString($ws->getHighestDataColumn());
        $highestRow = $ws->getHighestDataRow();
        $requiredUpper = array_map(static fn (string $h): string => strtoupper(trim($h)), $requiredHeaders);

        for ($r = 1; $r <= min(12, $highestRow); $r++) {
            $headers = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $val = trim((string) $ws->getCell([$c, $r])->getValue());
                if ($val !== '') {
                    $headers[$c] = strtoupper($val);
                }
            }

            if (array_diff($requiredUpper, $headers) === []) {
                $rows = [];
                for ($row = $r + 1; $row <= $highestRow; $row++) {
                    $item = [];
                    $hasContent = false;
                    foreach ($headers as $c => $headerName) {
                        $cellVal = $ws->getCell([$c, $row])->getValue();
                        if ($cellVal !== null && trim((string) $cellVal) !== '') {
                            $hasContent = true;
                        }
                        $item[$headerName] = $cellVal;
                    }
                    if ($hasContent) {
                        $rows[] = $item;
                    }
                }

                return $rows;
            }
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function firstMatchingColumn(array $row, string $prefix): ?string
    {
        $upperPrefix = strtoupper($prefix);
        foreach ($row as $header => $value) {
            if (str_starts_with((string) $header, $upperPrefix)) {
                $str = trim((string) $value);
                if ($str !== '' && $str !== '-') {
                    return $str;
                }
            }
        }

        return null;
    }

    private function normalizeNik(mixed $value): ?string
    {
        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }

        $nik = strtoupper(trim((string) $value));
        $nik = preg_replace('/\s+/', '', $nik) ?? '';

        return $nik === '' ? null : $nik;
    }

    private function normalizePhone(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $raw = trim((string) $value);
        if ($raw === '' || $raw === '-' || $raw === '0') {
            return null;
        }

        $cleaned = preg_replace('/[^\d+]/', '', $raw) ?? '';
        if ($cleaned === '' || $cleaned === '0') {
            return null;
        }

        if (preg_match('/^8\d{7,}$/', $cleaned)) {
            $cleaned = '0'.$cleaned;
        }

        return $cleaned;
    }

    private function parseDateValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $num = (float) $value;
            if ($num > 20000 && $num < 80000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject($num))->toDateString();
                } catch (\Throwable) {
                    return null;
                }
            }

            return null;
        }

        $str = strtoupper(trim((string) $value));
        $str = str_replace(['-', '/'], ' ', $str);
        $str = preg_replace('/\s+/', ' ', $str) ?? '';
        if ($str === '' || $str === '-') {
            return null;
        }

        foreach (self::INDONESIAN_MONTHS as $idMonth => $enMonth) {
            $str = preg_replace('/\b'.preg_quote($idMonth, '/').'\b/u', $enMonth, $str) ?? $str;
        }

        // Handle month + year only strings such as "APRIL 2026"
        if (preg_match('/^[A-Za-z]+\s+\d{4}$/', $str)) {
            $str = '01 '.$str;
        }

        try {
            return Carbon::parse($str)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
