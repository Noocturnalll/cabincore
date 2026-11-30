<?php

namespace App\Services\Painting;

use App\Imports\NsrdiImport;
use App\Models\Aircraft;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use RuntimeException;
use XMLReader;
use ZipArchive;

class PaintingReportImporter
{
    /**
     * Normalize messy station codes found in field Excel reports.
     */
    public static function normalizeStation(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $sta = strtoupper(trim($raw));
        if ($sta === '' || $sta === '-' || is_numeric($sta)) {
            return null;
        }

        // Ignore accidental aircraft registrations entered into the station column
        if (preg_match('/^(PK|HS|9M)-[A-Z0-9]{3,4}$/', $sta)) {
            return null;
        }

        $aliases = [
            'HM-BTH' => 'BTH',
            'BM-SUB' => 'SUB',
            'KLIA' => 'KUL',
            'SOETTA' => 'CGK',
            'JUANDA' => 'SUB',
            'KUALANAMU' => 'KNO',
            'HALIM' => 'HLP',
            'DON MUEANG' => 'DMK',
        ];

        if (isset($aliases[$sta])) {
            return $aliases[$sta];
        }

        if (preg_match('/([A-Z]{3})$/', $sta, $m) && str_contains($sta, '-')) {
            return $m[1];
        }

        return mb_substr($sta, 0, 10);
    }

    /**
     * Map airline operator name or code to 2-letter AOC code while keeping full operator label.
     *
     * @return array{aoc: ?string, operator_name: ?string}
     */
    public static function resolveOperator(?string $rawOperator, ?string $acReg = null): array
    {
        $op = strtoupper(trim((string) $rawOperator));
        $reg = strtoupper(trim((string) $acReg));

        $map = [
            'LION AIR' => ['JT', 'LION AIR'],
            'JT' => ['JT', 'LION AIR'],
            'BATIK AIR' => ['ID', 'BATIK AIR'],
            'BATIK INDONESIA' => ['ID', 'BATIK AIR'],
            'ID' => ['ID', 'BATIK AIR'],
            'SUPER AIR JET' => ['IU', 'SUPER AIR JET'],
            'SAJ' => ['IU', 'SUPER AIR JET'],
            'IU' => ['IU', 'SUPER AIR JET'],
            'WINGS AIR' => ['IW', 'WINGS AIR'],
            'IW' => ['IW', 'WINGS AIR'],
            'THAI LION' => ['SL', 'THAI LION'],
            'THAI LION AIR' => ['SL', 'THAI LION'],
            'SL' => ['SL', 'THAI LION'],
            'BATIK MY' => ['OD', 'BATIK MY'],
            'BATIK AIR MALAYSIA' => ['OD', 'BATIK MY'],
            'MALINDO' => ['OD', 'BATIK MY'],
            'MALINDO AIR' => ['OD', 'BATIK MY'],
            'OD' => ['OD', 'BATIK MY'],
        ];

        if ($op !== '' && isset($map[$op])) {
            return ['aoc' => $map[$op][0], 'operator_name' => $map[$op][1]];
        }

        if ($op !== '') {
            foreach ($map as $needle => $pair) {
                if (strlen($needle) > 2 && str_contains($op, $needle)) {
                    return ['aoc' => $pair[0], 'operator_name' => $op];
                }
            }
        }

        if (str_starts_with($reg, 'HS-')) {
            return ['aoc' => 'SL', 'operator_name' => $op !== '' ? $op : 'THAI LION'];
        }
        if (str_starts_with($reg, '9M-')) {
            return ['aoc' => 'OD', 'operator_name' => $op !== '' ? $op : 'BATIK MY'];
        }

        return [
            'aoc' => $op !== '' ? mb_substr($op, 0, 20) : null,
            'operator_name' => $op !== '' ? $op : null,
        ];
    }

    /**
     * Import an Aircraft Painting Excel/CSV file.
     * Supports both the official "REPORT OF AIRCRAFT PAINTING" workbook (Id..MP 6) and legacy NSRDI sheets.
     *
     * @return array{imported: int, updated: int, skipped: int}
     */
    public function import(string $filePath, ?string $extensionHint = null): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException('File Excel Painting tidak ditemukan.');
        }

        $ext = strtolower($extensionHint ?: pathinfo($filePath, PATHINFO_EXTENSION));
        if (in_array($ext, ['xlsx', 'xlsm'], true)) {
            return $this->importXlsxStreaming($filePath);
        }

        if ($ext === 'csv' || $ext === 'txt') {
            return $this->importCsv($filePath);
        }

        Excel::import(new NsrdiImport('PAINTING'), $filePath);

        return ['imported' => 0, 'updated' => 0, 'skipped' => 0];
    }

    /**
     * @return array{imported: int, updated: int, skipped: int}
     */
    private function importXlsxStreaming(string $filePath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Gagal membuka arsip file XLSX Painting.');
        }

        $shared = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $xrSs = new XMLReader;
            $xrSs->XML($ssXml);
            while ($xrSs->read()) {
                if ($xrSs->nodeType === XMLReader::ELEMENT && $xrSs->name === 'si') {
                    $siNode = simplexml_load_string($xrSs->readOuterXML());
                    if ($siNode === false) {
                        $shared[] = '';

                        continue;
                    }
                    if (isset($siNode->t)) {
                        $shared[] = (string) $siNode->t;
                    } else {
                        $buf = '';
                        foreach ($siNode->r as $run) {
                            $buf .= (string) $run->t;
                        }
                        $shared[] = $buf;
                    }
                }
            }
            $xrSs->close();
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Worksheet pertama tidak ditemukan di dalam XLSX Painting.');
        }

        $aircraftMap = Aircraft::query()
            ->get(['registration', 'maskapai', 'tipe', 'fleet'])
            ->keyBy(fn (Aircraft $a): string => strtoupper(trim((string) $a->registration)));

        $xr = new XMLReader;
        $xr->XML($sheetXml);

        $headerMap = [];
        $batch = [];
        $stats = ['imported' => 0, 'updated' => 0, 'skipped' => 0];

        while ($xr->read()) {
            if ($xr->nodeType !== XMLReader::ELEMENT || $xr->name !== 'row') {
                continue;
            }

            $rowNode = simplexml_load_string($xr->readOuterXML());
            if ($rowNode === false) {
                continue;
            }

            $cells = [];
            foreach ($rowNode->c as $c) {
                $ref = (string) $c['r'];
                $col = preg_replace('/\d+/', '', $ref) ?: '';
                $type = (string) $c['t'];
                $val = '';

                if ($type === 'inlineStr') {
                    $val = (string) ($c->is->t ?? '');
                } elseif (isset($c->v)) {
                    $raw = (string) $c->v;
                    $val = $type === 's' ? ($shared[(int) $raw] ?? $raw) : $raw;
                }

                if ($col !== '' && trim($val) !== '') {
                    $cells[$col] = trim(str_replace("\xC2\xA0", ' ', $val));
                }
            }

            if ($cells === []) {
                continue;
            }

            if ($headerMap === []) {
                $normalized = array_map(
                    static fn (string $v): string => strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '_', trim($v))),
                    $cells
                );
                if (in_array('ac_reg', $normalized, true) || in_array('aircraft_registration', $normalized, true) || in_array('nsrdi_number', $normalized, true)) {
                    $headerMap = $normalized;
                }

                continue;
            }

            $assoc = [];
            foreach ($cells as $col => $v) {
                if (isset($headerMap[$col]) && $headerMap[$col] !== '') {
                    $assoc[$headerMap[$col]] = $v;
                }
            }

            $parsed = $this->mapAssocRow($assoc, $aircraftMap);
            if ($parsed === null) {
                $stats['skipped']++;

                continue;
            }

            $batch[] = $parsed;
            if (count($batch) >= 500) {
                $this->flushBatch($batch, $stats);
                $batch = [];
            }
        }

        $xr->close();

        if ($batch !== []) {
            $this->flushBatch($batch, $stats);
        }

        return $stats;
    }

    /**
     * @return array{imported: int, updated: int, skipped: int}
     */
    private function importCsv(string $filePath): array
    {
        $fh = fopen($filePath, 'rb');
        if ($fh === false) {
            throw new RuntimeException('Gagal membaca file CSV Painting.');
        }

        $aircraftMap = Aircraft::query()
            ->get(['registration', 'maskapai', 'tipe', 'fleet'])
            ->keyBy(fn (Aircraft $a): string => strtoupper(trim((string) $a->registration)));

        $headerMap = [];
        $batch = [];
        $stats = ['imported' => 0, 'updated' => 0, 'skipped' => 0];

        while (($row = fgetcsv($fh)) !== false) {
            $nonEmpty = array_filter($row, static fn ($v) => $v !== null && trim((string) $v) !== '');
            if ($nonEmpty === []) {
                continue;
            }

            if ($headerMap === []) {
                $normalized = array_map(
                    static fn ($v): string => strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '_', trim((string) $v))),
                    $row
                );
                if (in_array('ac_reg', $normalized, true) || in_array('aircraft_registration', $normalized, true) || in_array('nsrdi_number', $normalized, true)) {
                    $headerMap = $normalized;
                }

                continue;
            }

            $assoc = [];
            foreach ($row as $idx => $v) {
                $key = $headerMap[$idx] ?? '';
                if ($key !== '' && $v !== null && trim((string) $v) !== '') {
                    $assoc[$key] = trim(str_replace("\xC2\xA0", ' ', (string) $v));
                }
            }

            $parsed = $this->mapAssocRow($assoc, $aircraftMap);
            if ($parsed === null) {
                $stats['skipped']++;

                continue;
            }

            $batch[] = $parsed;
            if (count($batch) >= 500) {
                $this->flushBatch($batch, $stats);
                $batch = [];
            }
        }

        fclose($fh);

        if ($batch !== []) {
            $this->flushBatch($batch, $stats);
        }

        return $stats;
    }

    /**
     * @param  array<string, string>  $row
     * @param  Collection<string, Aircraft>  $aircraftMap
     * @return array<string, mixed>|null
     */
    private function mapAssocRow(array $row, $aircraftMap): ?array
    {
        $acReg = strtoupper(trim((string) ($row['ac_reg'] ?? $row['aircraft_registration'] ?? $row['reg'] ?? '')));
        $docNumber = strtoupper(trim((string) ($row['doc_number'] ?? $row['nsrdi_number'] ?? $row['nsrdi'] ?? $row['doc_no'] ?? '')));

        if ($acReg === '' && $docNumber === '') {
            return null;
        }

        $externalId = isset($row['id']) && ctype_digit((string) $row['id']) ? (int) $row['id'] : null;

        $dateStr = $this->parseReportDate(
            $row['date'] ?? $row['plan_date'] ?? $row['report_date'] ?? null,
            $row['start_time'] ?? $row['completion_time'] ?? null
        );

        $ac = $acReg !== '' ? $aircraftMap->get($acReg) : null;
        $opResolved = self::resolveOperator($row['operator'] ?? $row['aoc'] ?? $ac?->maskapai, $acReg);

        $acType = strtoupper(trim((string) ($row['ac_type'] ?? $row['type'] ?? $ac?->fleet ?? $ac?->tipe ?? '')));
        $acStatus = strtoupper(trim((string) ($row['ac_status'] ?? '')));
        if ($acStatus === 'STBY') {
            $acStatus = 'STANDBY';
        }

        $station = self::normalizeStation($row['station'] ?? $row['act_station'] ?? $row['plan_station'] ?? $row['sta'] ?? null);
        $shift = strtoupper(trim((string) ($row['shift'] ?? '')));
        $taskType = strtoupper(trim((string) ($row['task_type'] ?? '')));
        $docType = strtoupper(trim((string) ($row['doc_type'] ?? '')));
        if ($docType === 'JOB CARD') {
            $docType = 'JOBCARD';
        }

        $statusRaw = strtoupper(trim((string) ($row['status'] ?? 'CLOSED')));
        $status = str_contains($statusRaw, 'OPEN') ? 'Open' : 'Closed';

        $defectFinding = trim((string) ($row['defect_finding'] ?? $row['finding_description'] ?? $row['description'] ?? ''));
        $actionTaken = trim((string) ($row['action_taken'] ?? ''));

        if ($defectFinding === '' && $actionTaken !== '') {
            $defectFinding = $actionTaken;
        }

        $startTime = $this->normalizeTime($row['start'] ?? $row['start_'] ?? null);
        $finishTime = $this->normalizeTime($row['finish'] ?? null);

        $mps = [];
        for ($i = 1; $i <= 6; $i++) {
            $val = trim((string) ($row["mp_{$i}"] ?? $row["mp_{$i}_"] ?? $row["mp{$i}"] ?? ''));
            $mps[$i] = ($val !== '' && $val !== '-') ? mb_substr($val, 0, 40) : null;
        }

        $mpCount = count(array_filter($mps, static fn ($v): bool => $v !== null));
        if ($mpCount === 0 && isset($row['man_power']) && is_numeric($row['man_power'])) {
            $mpCount = max(1, (int) $row['man_power']);
        }

        $manHour = $this->computeManHours($startTime, $finishTime, max(1, $mpCount));
        $now = now()->format('Y-m-d H:i:s');

        return [
            'external_row_id' => $externalId,
            'dja_id' => null,
            'report_date' => $dateStr,
            'plan_date' => $dateStr,
            'refresh_date' => $dateStr,
            'close_date' => $status === 'Closed' ? $dateStr : null,
            'work_group' => 'PAINTING',
            'aircraft_registration' => $acReg !== '' ? $acReg : '-',
            'nsrdi_number' => $docNumber !== '' ? $docNumber : null,
            'description' => $defectFinding !== '' ? $defectFinding : null,
            'action_taken' => $actionTaken !== '' ? $actionTaken : null,
            'start_time' => $startTime,
            'finish_time' => $finishTime,
            'mp_1' => $mps[1],
            'mp_2' => $mps[2],
            'mp_3' => $mps[3],
            'mp_4' => $mps[4],
            'mp_5' => $mps[5],
            'mp_6' => $mps[6],
            'man_power' => $mpCount > 0 ? $mpCount : null,
            'man_hour' => $manHour,
            'category' => 'PAINTING',
            'aoc' => $opResolved['aoc'],
            'operator_name' => $opResolved['operator_name'],
            'type' => $acType !== '' ? $acType : null,
            'ac_status' => $acStatus !== '' ? $acStatus : null,
            'plan_station' => $station,
            'act_station' => $station,
            'shift' => $shift !== '' ? $shift : null,
            'task_type' => $taskType !== '' ? $taskType : 'UNSCHEDULE',
            'doc_type' => $docType !== '' ? $docType : null,
            'remarks' => trim((string) ($row['remarks'] ?? $row['reason_open'] ?? '')) ?: null,
            'status' => $status,
            'is_submitted' => true,
            'import_source' => 'painting_report',
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function parseReportDate(?string $rawDate, ?string $fallbackStartTimestamp): ?string
    {
        if ($rawDate !== null && trim($rawDate) !== '') {
            $trimmed = trim($rawDate);
            if (is_numeric($trimmed)) {
                $num = (float) $trimmed;
                // Valid Excel serial date between year ~2009 (40000) and ~2050 (55000)
                if ($num >= 38000 && $num <= 55000) {
                    try {
                        return ExcelDate::excelToDateTimeObject($num)->format('Y-m-d');
                    } catch (\Throwable) {
                    }
                }
            } else {
                try {
                    return Carbon::parse($trimmed)->format('Y-m-d');
                } catch (\Throwable) {
                }
            }
        }

        if ($fallbackStartTimestamp !== null && is_numeric(trim($fallbackStartTimestamp))) {
            $num = (float) trim($fallbackStartTimestamp);
            if ($num >= 38000 && $num <= 55000) {
                try {
                    return ExcelDate::excelToDateTimeObject($num)->format('Y-m-d');
                } catch (\Throwable) {
                }
            }
        }

        return null;
    }

    private function normalizeTime(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '' || trim($raw) === '-') {
            return null;
        }

        $t = trim($raw);
        if (is_numeric($t)) {
            $num = (float) $t;
            if ($num >= 0 && $num < 2) {
                $totalMinutes = (int) round(($num - floor($num)) * 1440);
                $h = intdiv($totalMinutes, 60) % 24;
                $m = $totalMinutes % 60;

                return sprintf('%02d:%02d', $h, $m);
            }
        }

        $t = str_replace('.', ':', $t);
        if (preg_match('/^(\d{1,2}):(\d{2})/', $t, $m)) {
            $h = ((int) $m[1]) % 24;
            $min = min(59, (int) $m[2]);

            return sprintf('%02d:%02d', $h, $min);
        }

        return mb_substr($t, 0, 16);
    }

    private function computeManHours(?string $start, ?string $finish, int $mpCount): ?float
    {
        if ($start === null || $finish === null) {
            return null;
        }

        if (! preg_match('/^(\d{2}):(\d{2})$/', $start, $sm) || ! preg_match('/^(\d{2}):(\d{2})$/', $finish, $fm)) {
            return null;
        }

        $startMin = ((int) $sm[1]) * 60 + (int) $sm[2];
        $finishMin = ((int) $fm[1]) * 60 + (int) $fm[2];
        $diffMin = $finishMin - $startMin;
        if ($diffMin < 0) {
            $diffMin += 1440; // Overnight shift (e.g., 23:00 -> 01:00)
        }
        if ($diffMin <= 0 || $diffMin > 960) {
            return null;
        }

        return round(($diffMin / 60) * max(1, $mpCount), 2);
    }

    /**
     * @param  array<int, array<string, mixed>>  $batch
     * @param  array{imported: int, updated: int, skipped: int}  $stats
     */
    private function flushBatch(array $batch, array &$stats): void
    {
        DB::transaction(function () use ($batch, &$stats): void {
            $externalIds = array_values(array_filter(array_column($batch, 'external_row_id')));
            $existingByExt = [];

            if ($externalIds !== []) {
                $existingByExt = DB::table('nsrdi_logs')
                    ->where('category', 'PAINTING')
                    ->whereIn('external_row_id', $externalIds)
                    ->pluck('id', 'external_row_id')
                    ->all();
            }

            $toInsert = [];
            foreach ($batch as $row) {
                $extId = $row['external_row_id'];
                if ($extId !== null && isset($existingByExt[$extId])) {
                    $updateData = $row;
                    unset($updateData['created_at']);
                    DB::table('nsrdi_logs')->where('id', $existingByExt[$extId])->update($updateData);
                    $stats['updated']++;
                } else {
                    $toInsert[] = $row;
                    $stats['imported']++;
                }
            }

            if ($toInsert !== []) {
                foreach (array_chunk($toInsert, 100) as $chunk) {
                    DB::table('nsrdi_logs')->insert($chunk);
                }
            }
        });
    }
}
