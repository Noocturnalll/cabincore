<?php

namespace App\Services\Hr;

use App\Models\Division;
use App\Models\Employee;
use App\Models\RegistryRecord;
use App\Services\Master\MasterSettings;
use Carbon\Carbon;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * One-off / repeatable imports from the HR Excel files.
 *
 *  employees  "DATABASE KARYAWAN ..." sheet "DATABASE": id, name, station, job title, gender, supervisor, start date.
 *             Only fields the app uses are read: ID card, family card, tax and insurance numbers are NOT imported.
 *  pasban     "Form Pendataan Pas Bandara (Responses)": the latest answer of each person becomes a PAS record;
 *             a passport number and expiry also go onto the employee.
 *
 * Re-running updates in place (matched on employee ID), so a refreshed file is safe to import again.
 */
class HrExcelImporter
{
    /** @var array<string, int|null> division name => id */
    private array $divisionIds = [];

    /** @return array{read: int, created: int, updated: int, skipped: int, no_division: array<string, int>} */
    public function importEmployees(string $path, bool $dryRun = false, bool $preserveExisting = false): array
    {
        $ws = $this->sheet($path, ['DATABASE', 'DATABASE ', 'EMPLOYEES', 'KARYAWAN']);
        $rows = null;
        foreach ([['NO ID', 'NAMA'], ['NIK', 'NAMA'], ['STAFF ID', 'NAMA'], ['STAFF ID', 'NAME'], ['ID', 'NAMA'], ['ID', 'NAME']] as $pair) {
            try {
                $rows = $this->table($ws, $pair);
                break;
            } catch (\RuntimeException) {
                continue;
            }
        }
        if ($rows === null) {
            throw new \RuntimeException('Header tabel karyawan tidak ditemukan.');
        }

        $stats = ['read' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'no_division' => []];
        foreach ($rows as $r) {
            $id = $this->id($r['no_id'] ?? $r['nik'] ?? $r['staff_id'] ?? $r['id'] ?? null);
            $name = trim((string) ($r['nama'] ?? $r['name'] ?? $r['employee_name'] ?? ''));
            if (! $id || $name === '') {
                continue;
            }
            $stats['read']++;

            $title = trim((string) ($r['jabatan'] ?? $r['job_title'] ?? $r['position'] ?? ''));
            $divisionId = $this->divisionFor($title);
            if (! $divisionId) {
                $stats['no_division'][$title ?: '(kosong)'] = ($stats['no_division'][$title ?: '(kosong)'] ?? 0) + 1;
            }

            $employee = Employee::withTrashed()->firstOrNew(['nik' => $id]);
            $isNew = ! $employee->exists;

            if (! $isNew && $preserveExisting) {
                $stats['skipped']++;

                continue;
            }

            $employee->fill([
                'name' => $name,
                'station' => strtoupper(trim((string) ($r['station'] ?? $r['sta'] ?? ''))) ?: null,
                'job_title' => $title ?: null,
                'gender' => in_array(strtoupper(trim((string) ($r['jenis_kelamin'] ?? $r['gender'] ?? ''))), ['L', 'P'], true) ? strtoupper(trim((string) ($r['jenis_kelamin'] ?? $r['gender']))) : null,
                'directorate' => trim((string) ($r['direktorat'] ?? $r['directorate'] ?? '')) ?: null,
                'supervisor_name' => trim((string) ($r['atasan_langsung_pic'] ?? $r['atasan_langsung'] ?? $r['supervisor'] ?? '')) ?: null,
                'join_date' => $this->date($r['tmt'] ?? $r['join_date'] ?? null),
                'division_id' => $divisionId ?? $employee->division_id,
                'status' => 'Aktif',
            ]);
            if ($isNew) {
                $employee->contract_type = 'PKWT';   // the file has no contract data: to be filled in
            }

            if (! $dryRun) {
                $employee->deleted_at = null;
                $employee->save();
            }
            $stats[$isNew ? 'created' : 'updated']++;
        }
        arsort($stats['no_division']);

        return $stats;
    }

    /** @return array{read: int, people: int, pas: int, passports: int, unknown_employees: int} */
    public function importPasban(string $path, bool $dryRun = false): array
    {
        $ws = $this->sheet($path, null);
        $rows = $this->table($ws, ['ID', 'NAMA']);

        // latest answer per person
        $latest = [];
        foreach ($rows as $r) {
            $id = $this->id($r['id'] ?? null);
            if (! $id) {
                continue;
            }
            $stamp = $this->timestamp($r['timestamp'] ?? null);
            if (! isset($latest[$id]) || $stamp >= $latest[$id]['stamp']) {
                $latest[$id] = ['stamp' => $stamp, 'row' => $r];
            }
        }

        $stats = ['read' => count($rows), 'people' => count($latest), 'pas' => 0, 'passports' => 0, 'unknown_employees' => 0];
        foreach ($latest as $id => ['row' => $r]) {
            $employee = Employee::where('nik', $id)->first();
            if (! $employee) {
                $stats['unknown_employees']++;
            }

            $codes = $this->pasCodes($r['kode_pas_bandara'] ?? null);
            $until = $this->date($r['tanggal_exp_pas_bandara'] ?? null);
            if ($codes || $until) {
                $stats['pas']++;
                if (! $dryRun) {
                    $this->savePas($id, $r, $codes, $until, $employee);
                }
            }

            // ID card: any column named like "nomor id card" / "tanggal exp id card" (masa berlaku)
            $idCardNo = null;
            $idCardExpiry = null;
            foreach ($r as $k => $v) {
                if (str_contains((string) $k, 'id_card')) {
                    if (preg_match('/exp|berlaku|valid/', (string) $k)) {
                        $idCardExpiry = $this->date($v);
                    } elseif (preg_match('/nomor|no_|number/', (string) $k) && trim((string) $v) !== '') {
                        $idCardNo = trim((string) $v);
                    }
                }
            }
            if ($employee && $idCardExpiry && ! $dryRun) {
                $employee->update(['id_card_expiry' => $idCardExpiry] + ($idCardNo ? ['id_card_no' => $idCardNo] : []));
            }

            $passportNo = trim((string) ($r['nomor_passport'] ?? ''));
            $passportExpiry = $this->date($r['tanggal_exp_passport'] ?? null);
            if ($employee && $passportNo !== '' && $passportExpiry) {
                $stats['passports']++;
                if (! $dryRun) {
                    $employee->update(['passport_no' => $passportNo, 'passport_expiry' => $passportExpiry]);
                }
            }
        }

        return $stats;
    }

    /**
     * Imports employee contract details from files like KONTRAK KARYAWAN.xlsx.
     * Updates contract_end, contract_type, station, supervisor, and notes for matched employees,
     * or creates new employee records if not found.
     *
     * @return array{read: int, created: int, updated: int, skipped: int}
     */
    public function importContracts(string $path, bool $dryRun = false): array
    {
        $ws = $this->sheet($path, null);
        $rows = $this->table($ws, ['Staff Id', 'Contract End']);

        $stats = ['read' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0];
        foreach ($rows as $r) {
            $id = $this->id($r['staff_id'] ?? $r['no_id'] ?? null);
            $name = trim((string) ($r['name'] ?? $r['nama'] ?? ''));
            if (! $id && $name === '') {
                continue;
            }
            $stats['read']++;

            $contractEnd = $this->parseContractDate($r['contract_end'] ?? null);
            $station = strtoupper(trim((string) ($r['station'] ?? ''))) ?: null;
            $supervisor = trim((string) ($r['under'] ?? $r['atasan_langsung'] ?? '')) ?: null;
            $statusLges = trim((string) ($r['status_lges'] ?? ''));
            $note = trim((string) ($r['note'] ?? ''));

            $notesParts = [];
            if ($statusLges !== '') {
                $notesParts[] = "LGES: {$statusLges}";
            }
            if ($note !== '') {
                $notesParts[] = $note;
            }
            $notesStr = ! empty($notesParts) ? implode(' | ', $notesParts) : null;

            $employee = Employee::withTrashed()->firstOrNew(['nik' => $id]);
            $isNew = ! $employee->exists;

            if ($isNew) {
                $employee->nik = $id;
                $employee->name = $name ?: "Karyawan {$id}";
                $employee->status = 'Aktif';
                $employee->contract_type = 'PKWT';
                $employee->station = $station;
                $employee->supervisor_name = $supervisor;
                $employee->division_id = 1; // Default to Cabin division
            }

            if ($contractEnd) {
                $employee->contract_end = $contractEnd;
                $employee->contract_type = 'PKWT';
            }

            if ($station && ! $employee->station) {
                $employee->station = $station;
            }

            if ($supervisor && ! $employee->supervisor_name) {
                $employee->supervisor_name = $supervisor;
            }

            if ($notesStr) {
                $employee->notes = $notesStr;
            }

            if (! $dryRun) {
                $employee->deleted_at = null;
                $employee->save();
            }

            $stats[$isNew ? 'created' : 'updated']++;
        }

        return $stats;
    }

    /**
     * Imports ID Card, Passport, and Airport Pass (PAS Bandara) updates from the bulk completion workbook.
     * Blank cells never clear previously saved data.
     *
     * @return array{read: int, updated: int, pas_updated: int, unknown_employees: int}
     */
    public function importIdCardPasTemplate(string $path, bool $dryRun = false): array
    {
        $ws = $this->sheet($path, ['ID Card & PAS Template']);
        $rows = $this->table($ws, ['ID CARD NO', 'ID CARD EXPIRY']);

        $stats = ['read' => 0, 'updated' => 0, 'pas_updated' => 0, 'unknown_employees' => 0];

        foreach ($rows as $r) {
            $id = $this->id($r['id_nik'] ?? $r['nik'] ?? $r['id'] ?? $r['no_id'] ?? $r['staff_id'] ?? null);
            if (! $id) {
                continue;
            }
            $stats['read']++;

            $employee = Employee::whereRaw('UPPER(nik) = ?', [$id])->first();
            if (! $employee) {
                $stats['unknown_employees']++;
            }

            $idCardNo = trim((string) ($r['id_card_no'] ?? ''));
            $idCardExp = $this->parseContractDate($r['id_card_expiry'] ?? null);
            $passportNo = trim((string) ($r['passport_no'] ?? ''));
            $passportExp = $this->parseContractDate($r['passport_expiry'] ?? null);

            if ($employee) {
                $empUpdate = [];
                if ($idCardNo !== '') {
                    $empUpdate['id_card_no'] = $idCardNo;
                }
                if ($idCardExp !== null) {
                    $empUpdate['id_card_expiry'] = $idCardExp;
                }
                if ($passportNo !== '') {
                    $empUpdate['passport_no'] = $passportNo;
                }
                if ($passportExp !== null) {
                    $empUpdate['passport_expiry'] = $passportExp;
                }

                if ($empUpdate !== []) {
                    $stats['updated']++;
                    if (! $dryRun) {
                        $employee->update($empUpdate);
                    }
                }
            }

            $pasNo = trim((string) ($r['airport_pass_no'] ?? $r['pas_no'] ?? ''));
            $pasAirport = strtoupper(trim((string) ($r['airport_code'] ?? $r['airport'] ?? $r['station'] ?? ($employee?->station ?? ''))));
            $pasCodes = $this->pasCodes($r['access_codes'] ?? $r['codes'] ?? null);
            $pasExp = $this->parseContractDate($r['airport_pass_expiry'] ?? $r['pas_valid_until'] ?? $r['valid_until'] ?? null);

            if ($pasNo !== '' || $pasCodes !== '' || $pasExp !== null) {
                $stats['pas_updated']++;
                if (! $dryRun) {
                    $canonicalNik = $employee?->nik ?? $id;
                    $record = RegistryRecord::query()
                        ->where('module', 'pas')
                        ->whereIn('data->nik', array_values(array_unique([$id, $canonicalNik, strtolower($id)])))
                        ->first()
                        ?? new RegistryRecord(['module' => 'pas']);

                    $existingData = is_array($record->data) ? $record->data : [];
                    $mergedData = array_merge($existingData, array_filter([
                        'nik' => $canonicalNik,
                        'holder' => $employee?->name ?: trim((string) ($r['employee_name'] ?? $r['nama'] ?? $canonicalNik)),
                        'airport' => $pasAirport !== '' ? $pasAirport : ($existingData['airport'] ?? ''),
                        'pas_no' => $pasNo !== '' ? $pasNo : ($existingData['pas_no'] ?? null),
                        'codes' => $pasCodes !== '' ? $pasCodes : ($existingData['codes'] ?? null),
                        'valid_until' => $pasExp ?? ($existingData['valid_until'] ?? $record->due_date?->toDateString()),
                    ], static fn ($v): bool => $v !== null && $v !== ''));

                    $record->fill([
                        'division_id' => $employee?->division_id ?? $record->division_id,
                        'title' => $mergedData['holder'] ?? ($record->title ?: $canonicalNik),
                        'due_date' => $pasExp ?? $record->due_date,
                        'data' => $mergedData,
                    ])->save();
                }
            }
        }

        return $stats;
    }

    /**
     * Automatically detects whether an uploaded Excel file is an employee master list,
     * an ID Card / PAS template, an airport pass response file, or a contract list, and runs the appropriate import.
     */
    public function autoImport(string $path, bool $dryRun = false, bool $preserveExisting = false): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $sheetNames = $reader->listWorksheetNames($path);

        foreach ($sheetNames as $sn) {
            if (in_array(strtoupper(trim((string) $sn)), ['DATABASE', 'EMPLOYEES', 'KARYAWAN'], true)) {
                $stats = $this->importEmployees($path, $dryRun, $preserveExisting);
                $stats['type'] = 'employees';

                return $stats;
            }
        }

        $ws = $this->sheet($path, null);
        $highestCol = Coordinate::columnIndexFromString($ws->getHighestDataColumn());

        $headers = [];
        for ($r = 1; $r <= min(10, $ws->getHighestDataRow()); $r++) {
            for ($c = 1; $c <= $highestCol; $c++) {
                $val = trim((string) $ws->getCell([$c, $r])->getValue());
                if ($val !== '') {
                    $headers[] = strtoupper($val);
                }
            }
        }

        $allHeaders = implode(' ', $headers);

        if (str_contains($allHeaders, 'ID CARD NO') && str_contains($allHeaders, 'ID CARD EXPIRY')) {
            $stats = $this->importIdCardPasTemplate($path, $dryRun);
            $stats['type'] = 'id_card_pas';

            return $stats;
        }

        if (str_contains($allHeaders, 'CONTRACT END') || str_contains($allHeaders, 'STATUS LGES')) {
            $stats = $this->importContracts($path, $dryRun);
            $stats['type'] = 'contracts';

            return $stats;
        }

        if (str_contains($allHeaders, 'PAS BANDARA') || str_contains($allHeaders, 'PASPOR')) {
            $stats = $this->importPasban($path, $dryRun);
            $stats['type'] = 'pasban';

            return $stats;
        }

        $stats = $this->importEmployees($path, $dryRun, $preserveExisting);
        $stats['type'] = 'employees';

        return $stats;
    }

    private function savePas(string $id, array $r, string $codes, ?string $until, ?Employee $employee): void
    {
        $note = trim((string) ($r['status_pasban'] ?? ''));
        $data = [
            'holder' => trim((string) ($r['nama'] ?? '')),
            'nik' => $id,
            'airport' => strtoupper(trim((string) ($r['sta'] ?? ''))),
            'codes' => $codes ?: null,
            'valid_until' => $until,
            'notes' => $note ?: null,
        ];

        $record = RegistryRecord::where('module', 'pas')->where('data->nik', $id)->first() ?? new RegistryRecord(['module' => 'pas']);
        $record->fill([
            'division_id' => $employee?->division_id ?? $record->division_id,
            'title' => $data['holder'],
            'due_date' => $until,
            'data' => array_merge($record->data ?? [], $data),
        ])->save();
    }

    /** "Ad,P" / "AdP" / "A, P" / "P U" -> "AD, P" / "AD, P" / "A, P" / "PU" */
    public function pasCodes(?string $raw): string
    {
        $text = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $raw));
        if ($text === '') {
            return '';
        }

        $codes = app(MasterSettings::class)->codes('pas_area_code', (array) config('hr.pasban_codes', []));
        usort($codes, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $found = [];
        $i = 0;
        while ($i < strlen($text)) {
            $matched = false;
            foreach ($codes as $code) {
                if (substr($text, $i, strlen($code)) === $code) {
                    $found[] = $code;
                    $i += strlen($code);
                    $matched = true;
                    break;
                }
            }
            if (! $matched) {
                return strtoupper(trim((string) $raw));   // unknown letters: keep what the person typed
            }
        }

        return implode(', ', array_values(array_unique($found)));
    }

    public function divisionFor(string $jobTitle): ?int
    {
        $title = strtoupper($jobTitle);
        foreach (config('hr.division_rules') as $division => $words) {
            foreach ($words as $word) {
                if (preg_match('/(?<![A-Z0-9])'.preg_quote($word, '/').'(?![A-Z0-9])/', $title)) {
                    return $this->divisionIds[$division] ??= Division::where('name', $division)->value('id');
                }
            }
        }

        return null;
    }

    private function sheet(string $path, ?array $names): Worksheet
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        if ($names) {
            $sheetNames = $reader->listWorksheetNames($path);
            $matching = array_values(array_intersect($names, $sheetNames));
            if (! empty($matching)) {
                $reader->setLoadSheetsOnly($matching);
            }
        }
        $book = $reader->load($path);

        return $book->getSheet(0);
    }

    /**
     * Parses contract end date handling both Excel numeric serial dates and text formats (d/m/Y, m/d/Y, Y-m-d).
     */
    public function parseContractDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
        }

        $str = trim((string) $value);
        // Fix typos like 18/012/2026 -> 18/12/2026
        $str = preg_replace('/\/0+(\d{2})\//', '/$1/', $str);

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $str, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];

            if ($mo > 12 && $d <= 12) {
                return Carbon::createFromDate($y, $d, $mo)->toDateString();
            }

            return Carbon::createFromDate($y, $mo, $d)->toDateString();
        }

        try {
            return Carbon::parse($str)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Rows as header-slug => value, using the first row (within the top 10) that holds all $mustHave headers.
     *
     * @param  array<int, string>  $mustHave
     * @return array<int, array<string, mixed>>
     */
    private function table(Worksheet $ws, array $mustHave): array
    {
        $highestCol = Coordinate::columnIndexFromString($ws->getHighestDataColumn());
        $need = array_map(fn ($h) => Str::slug($h, '_'), $mustHave);

        for ($r = 1; $r <= min(10, $ws->getHighestDataRow()); $r++) {
            $map = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $v = $ws->getCell([$c, $r])->getValue();
                if (is_string($v) && trim($v) !== '') {
                    $map[$c] = Str::slug(preg_replace('/\(.*$/', '', $v), '_');
                }
            }
            if (! array_diff($need, $map)) {
                $out = [];
                for ($row = $r + 1; $row <= $ws->getHighestDataRow(); $row++) {
                    $item = [];
                    foreach ($map as $c => $slug) {
                        $item[$slug] ??= $ws->getCell([$c, $row])->getValue();
                    }
                    $out[] = $item;
                }

                return $out;
            }
        }

        throw new \RuntimeException('Header tabel tidak ditemukan (dicari: '.implode(', ', $mustHave).').');
    }

    private function id(mixed $value): ?string
    {
        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }
        $id = strtoupper(trim((string) $value));

        return $id === '' ? null : $id;
    }

    private function date(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            if (is_numeric($value)) {
                return $value > 20000 ? Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString() : null;
            }

            return Carbon::parse((string) $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function timestamp(mixed $value): string
    {
        if (is_numeric($value)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateTimeString();
        }

        return (string) $value;
    }
}
