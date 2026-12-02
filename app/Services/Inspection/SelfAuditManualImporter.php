<?php

namespace App\Services\Inspection;

use App\Models\Aircraft;
use App\Models\SelfAuditPlan;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Imports manual / Google Form Self Audit records (Excel or CSV) for CBM, PAINTING, AIEC, and PI.
 * Rows sharing the same (date, division, aircraft registration, station) are grouped into one
 * Self Audit session and automatically synchronized into ICT Findings and QAA overlap matching.
 */
class SelfAuditManualImporter
{
    public function __construct(
        private SelfAuditService $selfAuditService,
        private SelfAuditPlanService $planService
    ) {}

    /**
     * @return array{audits_created: int, findings_created: int, skipped_rows: int}
     */
    public function import(string $filePath, string $defaultDivision = 'CBM'): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        if (count($rows) < 2) {
            throw new \RuntimeException('File kosong atau hanya berisi header. Pastikan minimal ada 1 baris data.');
        }

        $headerRow = array_shift($rows);
        $colMap = $this->mapHeaders($headerRow);

        if ($colMap['ac_reg'] === null) {
            throw new \RuntimeException('Kolom Registrasi Pesawat (AC Reg / Registrasi) tidak ditemukan pada header file.');
        }

        $aircraftProviderMap = Aircraft::query()
            ->pluck('maskapai', 'registration')
            ->mapWithKeys(fn ($maskapai, $reg) => [
                SelfAuditPlan::normalizeRegistration((string) $reg) => $this->maskapaiToAoc((string) $maskapai),
            ])
            ->all();

        $groups = [];
        $skipped = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rawReg = $this->cell($row, $colMap['ac_reg']);
            $acReg = SelfAuditPlan::normalizeRegistration($rawReg);
            if ($acReg === '') {
                $skipped++;

                continue;
            }

            $planDate = $this->parseDate($this->cell($row, $colMap['date']));
            $rawDivision = $this->cell($row, $colMap['division']);
            $division = $this->planService->normalizeDivision($rawDivision !== '' ? $rawDivision : $defaultDivision);
            $station = strtoupper(trim($this->cell($row, $colMap['station']))) ?: 'CGK';
            $rawProvider = strtoupper(trim($this->cell($row, $colMap['provider'])));
            $provider = $rawProvider !== ''
                ? $this->maskapaiToAoc($rawProvider)
                : ($aircraftProviderMap[$acReg] ?? 'JT');
            $inspector = trim($this->cell($row, $colMap['inspector'])) ?: (auth()->user()?->name ?? 'GForm Auditor');
            $areaCode = $this->resolveCategoryCode($this->cell($row, $colMap['area']));
            $defectDesc = trim($this->cell($row, $colMap['defect']));
            $partCategory = trim($this->cell($row, $colMap['part_category']));
            $severity = $this->normalizeSeverity($this->cell($row, $colMap['severity']));
            $corrective = trim($this->cell($row, $colMap['corrective']));
            $remarks = trim($this->cell($row, $colMap['remarks']));

            $groupKey = "{$planDate}|{$division}|{$acReg}|{$station}";
            if (! isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'plan_date' => $planDate,
                    'division' => $division,
                    'ac_reg' => $acReg,
                    'provider' => $provider,
                    'station' => $station,
                    'inspector' => $inspector,
                    'remarks' => $remarks,
                    'defects_by_area' => [],
                ];
            }

            if ($defectDesc !== '' && ! in_array(strtoupper($defectDesc), ['-', 'NIL', 'NONE', 'N/A', 'SAT', 'SATISFIED', 'NO DEFECT', 'TIDAK ADA'], true)) {
                $groups[$groupKey]['defects_by_area'][$areaCode][] = [
                    'defect_description' => $defectDesc,
                    'severity' => $severity,
                    'corrective_action' => $corrective,
                    'part_category' => $partCategory,
                ];
            }
        }

        if ($groups === []) {
            throw new \RuntimeException('Tidak ada baris dengan registrasi pesawat yang valid untuk diimpor.');
        }

        $masterChecklist = SelfAuditService::getMasterChecklist();
        $auditsCreated = 0;
        $findingsCreated = 0;

        foreach ($groups as $group) {
            $evaluatedItems = [];
            $defectsData = [];
            $usedAreaItem = [];

            foreach ($masterChecklist as $m) {
                $catCode = strtoupper((string) $m['category_code']);
                $key = "{$catCode}_{$m['item_no']}";
                $impl = 'SAT';

                if (! isset($usedAreaItem[$catCode]) && ! empty($group['defects_by_area'][$catCode])) {
                    $impl = 'UN';
                    $defectsData[$key] = $group['defects_by_area'][$catCode];
                    $usedAreaItem[$catCode] = true;
                }

                $evaluatedItems[] = [
                    'key' => $key,
                    'category_code' => $catCode,
                    'category_name' => $m['category_name'],
                    'item_no' => $m['item_no'],
                    'detail_activity' => $m['detail_activity'],
                    'implementation' => $impl,
                    'remarks' => '',
                ];
            }

            $audit = $this->selfAuditService->storeAudit([
                'schedule_type' => $group['division'],
                'objectivity' => 'SELF_AUDIT',
                'plan_date' => $group['plan_date'],
                'provider' => $group['provider'],
                'ac_reg' => $group['ac_reg'],
                'station' => $group['station'],
                'inspector_name' => $group['inspector'],
                'checklist_no' => 'GFORM-SELF-AUDIT',
                'remarks' => $group['remarks'] ?: 'Imported from Manual / GForm Self Audit',
            ], $evaluatedItems, $defectsData);

            $auditsCreated++;
            $findingsCreated += (int) $audit->total_published_findings;
        }

        return [
            'audits_created' => $auditsCreated,
            'findings_created' => $findingsCreated,
            'skipped_rows' => $skipped,
        ];
    }

    public static function templateCsvContent(): string
    {
        $lines = [
            ['Tanggal', 'Divisi', 'Registrasi', 'AOC', 'Station', 'Inspector', 'Area', 'Defect Description', 'Part Category', 'Severity', 'Corrective Action', 'Remarks'],
            [now()->toDateString(), 'CBM', 'PK-LQP', 'JT', 'CGK', 'Nama Auditor', 'E. CABIN AREA', 'Seat cover 12A sobek', 'SEAT', 'Minor', 'Replace seat cover', 'GForm Self Audit'],
            [now()->toDateString(), 'PAINTING', 'PK-BKM', 'ID', 'CGK', 'Nama Auditor', 'A. GENERAL EXTERIOR AREA', 'Paint peel off di fuselage kiri', 'EXTERIOR', 'Major', 'Touch up painting', 'GForm Self Audit'],
            [now()->toDateString(), 'AIEC', 'PK-SAW', 'IU', 'SUB', 'Nama Auditor', 'D. LAVATORY AREA', 'Wastafel lavatory aft kotor', 'LAVATORY', 'Minor', 'Deep cleaning lavatory', 'GForm Self Audit'],
        ];

        $out = '';
        foreach ($lines as $row) {
            $out .= implode(',', array_map(fn (string $v) => '"'.str_replace('"', '""', $v).'"', $row))."\r\n";
        }

        return $out;
    }

    /**
     * @param  array<int, mixed>  $headers
     * @return array<string, int|null>
     */
    private function mapHeaders(array $headers): array
    {
        $map = [
            'date' => null,
            'division' => null,
            'ac_reg' => null,
            'provider' => null,
            'station' => null,
            'inspector' => null,
            'area' => null,
            'defect' => null,
            'part_category' => null,
            'severity' => null,
            'corrective' => null,
            'remarks' => null,
        ];

        foreach ($headers as $idx => $raw) {
            $h = strtolower(trim((string) $raw));
            $h = preg_replace('/[^a-z0-9]+/', ' ', $h) ?? $h;
            $h = trim($h);

            if ($h === '') {
                continue;
            }

            if ($map['date'] === null && preg_match('/^(tanggal|date|plan date|timestamp|tgl|audit date)/', $h)) {
                $map['date'] = (int) $idx;
            } elseif ($map['division'] === null && preg_match('/(divisi|division|unit|schedule type|tim|team)/', $h)) {
                $map['division'] = (int) $idx;
            } elseif ($map['ac_reg'] === null && preg_match('/(reg|registrasi|ac reg|aircraft|pk)/', $h)) {
                $map['ac_reg'] = (int) $idx;
            } elseif ($map['provider'] === null && preg_match('/(aoc|maskapai|airline|provider|operator)/', $h)) {
                $map['provider'] = (int) $idx;
            } elseif ($map['station'] === null && preg_match('/^(sta|station|base|bandara)/', $h)) {
                $map['station'] = (int) $idx;
            } elseif ($map['inspector'] === null && preg_match('/(inspector|auditor|pic|nama|teknisi|pelapor)/', $h)) {
                $map['inspector'] = (int) $idx;
            } elseif ($map['area'] === null && preg_match('/^(area|kategori|category|zona|zone)/', $h)) {
                $map['area'] = (int) $idx;
            } elseif ($map['defect'] === null && preg_match('/(defect|finding|temuan|deskripsi|description|masalah|kerusakan)/', $h)) {
                $map['defect'] = (int) $idx;
            } elseif ($map['part_category'] === null && preg_match('/(part|komponen|component|item)/', $h)) {
                $map['part_category'] = (int) $idx;
            } elseif ($map['severity'] === null && preg_match('/(severity|prioritas|level|tingkat)/', $h)) {
                $map['severity'] = (int) $idx;
            } elseif ($map['corrective'] === null && preg_match('/(corrective|action|tindakan|perbaikan|follow up)/', $h)) {
                $map['corrective'] = (int) $idx;
            } elseif ($map['remarks'] === null && preg_match('/(remark|catatan|note|keterangan)/', $h)) {
                $map['remarks'] = (int) $idx;
            }
        }

        return $map;
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function cell(array $row, ?int $index): string
    {
        if ($index === null || ! array_key_exists($index, $row) || $row[$index] === null) {
            return '';
        }

        $val = $row[$index];
        if (is_numeric($val) && $index === 0) {
            return (string) $val;
        }

        return trim((string) $val);
    }

    private function parseDate(string $value): string
    {
        if ($value === '') {
            return now()->toDateString();
        }

        if (is_numeric($value) && (float) $value > 25000 && (float) $value < 70000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
            } catch (\Throwable) {
                return now()->toDateString();
            }
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return now()->toDateString();
        }
    }

    private function resolveCategoryCode(string $area): string
    {
        $u = strtoupper(trim($area));
        if ($u === '') {
            return 'E';
        }
        if (preg_match('/^([A-E])\b/', $u, $m)) {
            return $m[1];
        }
        if (str_contains($u, 'EXTERIOR') || str_contains($u, 'FUSELAGE') || str_contains($u, 'PAINT')) {
            return 'A';
        }
        if (str_contains($u, 'COCKPIT')) {
            return 'B';
        }
        if (str_contains($u, 'GALLEY')) {
            return 'C';
        }
        if (str_contains($u, 'LAVATORY') || str_contains($u, 'TOILET')) {
            return 'D';
        }

        return 'E';
    }

    private function normalizeSeverity(string $severity): string
    {
        $u = strtoupper(trim($severity));
        if (str_contains($u, 'CRIT')) {
            return 'Critical';
        }
        if (str_contains($u, 'MAJ')) {
            return 'Major';
        }

        return 'Minor';
    }

    private function maskapaiToAoc(string $value): string
    {
        $u = strtoupper(trim($value));
        if (in_array($u, ['JT', 'ID', 'IU', 'IW', 'SL', 'OD'], true)) {
            return $u;
        }
        if (str_contains($u, 'BATIK')) {
            return 'ID';
        }
        if (str_contains($u, 'SUPER')) {
            return 'IU';
        }
        if (str_contains($u, 'WINGS')) {
            return 'IW';
        }
        if (str_contains($u, 'THAI')) {
            return 'SL';
        }
        if (str_contains($u, 'MALAYSIA') || str_contains($u, 'MALINDO')) {
            return 'OD';
        }

        return 'JT';
    }
}
