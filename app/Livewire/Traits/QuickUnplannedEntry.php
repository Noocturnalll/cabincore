<?php

namespace App\Livewire\Traits;

use App\Models\Aircraft;
use App\Models\CbmStation;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\StandardDefectCode;
use App\Models\WoLog;
use App\Services\Audit\AocResolver;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Dja\DjaPersister;
use App\Services\Dja\UnplannedSheetPusher;
use App\Services\Leader\LeaderReportParser;

/**
 * Fast entry of unplanned work: paste several lines (straight from Excel / the Google Sheet, tab separated), one line
 * per document. Unplanned work is always Closed. WG, operator and fleet come from the aircraft master. Each saved
 * row is written to the Unplanned tab of the Google Sheet; a failed write is only logged and retried.
 */
trait QuickUnplannedEntry
{
    public bool $isQuickOpen = false;

    public string $quickText = '';

    /** @return array<int, string> column order of a pasted line */
    public function quickColumns(): array
    {
        return match ($this->statusLogModel()) {
            DmiLog::class => ['REG', 'DMI NO', 'CATEGORY', 'DESCRIPTION', 'REMARK', 'ACT STA', 'PN REQUIRED'],
            NsrdiLog::class => ['REG', 'NSRDI NO', 'CATEGORY', 'DESCRIPTION', 'ACT STA'],
            default => ['REG', 'WO NO', 'WO CAT', 'DESCRIPTION', 'ACT STA', 'MAN HOUR'],
        };
    }

    public function saveQuick(): void
    {
        RbacTierService::authorizeWrite();

        $cols = $this->quickColumns();
        $model = $this->statusLogModel();
        $numberCol = match ($model) {
            DmiLog::class => 'dmi_number',
            NsrdiLog::class => 'nsrdi_number',
            default => 'wo_number',
        };
        $created = 0;
        $skipped = 0;

        $lines = array_slice(preg_split('/\r\n|\r|\n/', $this->quickText) ?: [], 0, 100);
        $activeCols = $cols;
        $headerAliases = [
            'REG' => 'REG', 'AC REG' => 'REG', 'A/C REG' => 'REG', 'REGISTRATION' => 'REG',
            'WO NO' => 'WO NO', 'WO' => 'WO NO', 'NO WO' => 'WO NO', 'WO NUMBER' => 'WO NO',
            'WO CAT' => 'WO CAT', 'WO CATEGORY' => 'WO CAT',
            'DMI NO' => 'DMI NO', 'DMI' => 'DMI NO', 'NO DMI' => 'DMI NO', 'DMI NUMBER' => 'DMI NO',
            'NSRDI NO' => 'NSRDI NO', 'NSRDI' => 'NSRDI NO', 'NO NSRDI' => 'NSRDI NO', 'NSRDI NUMBER' => 'NSRDI NO',
            'CATEGORY' => 'CATEGORY', 'CAT' => 'CATEGORY',
            'DESCRIPTION' => 'DESCRIPTION', 'DESC' => 'DESCRIPTION',
            'REMARK' => 'REMARK', 'REMARKS' => 'REMARK',
            'ACT STA' => 'ACT STA', 'STA' => 'ACT STA', 'STATION' => 'ACT STA', 'ACT STATION' => 'ACT STA',
            'MAN HOUR' => 'MAN HOUR', 'MAN HOURS' => 'MAN HOUR', 'MH' => 'MAN HOUR',
            'PN REQUIRED' => 'PN REQUIRED', 'PN' => 'PN REQUIRED', 'PART NUMBER' => 'PN REQUIRED',
        ];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = str_contains($line, "\t") ? explode("\t", $line) : preg_split('/\s*[;|]\s*|\s{2,}/', $line);
            $cells = array_map('trim', $cells);
            $firstUpper = strtoupper($cells[0] ?? '');
            if (in_array($firstUpper, ['REG', 'AC REG', 'A/C REG', 'REGISTRATION'], true)) {
                $mappedHeader = [];
                foreach ($cells as $idx => $hdrCell) {
                    $hdrKey = preg_replace('/\s+/', ' ', strtoupper(trim($hdrCell)));
                    $mappedHeader[$idx] = $headerAliases[$hdrKey] ?? $hdrKey;
                }
                if (count($mappedHeader) >= 2) {
                    $activeCols = array_values($mappedHeader);
                }

                continue; // pasted header line
            }
            $r = array_fill_keys($cols, '');
            foreach ($activeCols as $idx => $colName) {
                $r[$colName] = $cells[$idx] ?? '';
            }
            $doc = LeaderReportParser::normalizeDocNo($r[$cols[1]]);
            $reg = strtoupper($r['REG']);
            if ($doc === null || $reg === '') {
                $skipped++;

                continue;
            }
            if ($model::whereRaw("UPPER(TRIM({$numberCol})) = ?", [$doc])->exists()) {
                $skipped++; // one document = one record

                continue;
            }

            $ac = Aircraft::where('registration', $reg)->first();
            $sta = strtoupper($r['ACT STA']) ?: null;
            $allowedStations = auth()->check() ? CbmStation::writableStationsForUser(auth()->user()) : null;
            if ($allowedStations !== null) {
                if ($sta === null && count($allowedStations) === 1) {
                    $sta = $allowedStations[0];
                }
                abort_unless($sta !== null && in_array($sta, $allowedStations, true), 403, 'Station pada baris Quick Entry berada di luar kewenangan station Anda.');
            }
            $date = DjaPersister::activeDate();

            // Auto-resolve defect description if standard defect code is supplied
            $desc = $r['DESCRIPTION'] ?: null;
            if ($desc) {
                $trimmedDesc = trim($desc);
                $firstToken = strtoupper(trim(str_replace(['[', ']', ';', ','], '', explode(' ', $trimmedDesc)[0])));
                $matchedDefect = StandardDefectCode::where('code', $firstToken)->first();
                if ($matchedDefect) {
                    $desc = "[{$matchedDefect->code}] {$matchedDefect->defect_title}";
                }
            }

            $base = [
                'dja_id' => null, 'aircraft_registration' => $reg, $numberCol => $doc,
                'description' => $desc, 'act_station' => $sta, 'plan_station' => $sta,
                'status' => 'Closed', 'work_group' => $ac?->wg, 'close_date' => $date,
            ];

            $log = match ($model) {
                DmiLog::class => DmiLog::create($base + [
                    'date' => $date, 'category' => $r['CATEGORY'] ?: null, 'dmi_category' => $r['CATEGORY'] ?: null,
                    'remarks' => $r['REMARK'] ?: null, 'pn_required' => $r['PN REQUIRED'] ?: null,
                ]),
                NsrdiLog::class => NsrdiLog::create($base + [
                    'plan_date' => $date, 'report_date' => $date, 'refresh_date' => $date,
                    'category' => $r['CATEGORY'] ?: null, 'import_source' => 'web_unplanned',
                ]),
                default => WoLog::create($base + [
                    'date' => $date, 'operator' => app(AocResolver::class)->resolve($reg, null)?->code, 'type' => $ac?->fleet,
                    'wo_category' => ($r['WO CAT'] ?? '') !== '' ? strtoupper($r['WO CAT']) : null,
                    'man_hour' => is_numeric($r['MAN HOUR'] ?? null) ? (float) $r['MAN HOUR'] : null,
                ]),
            };

            app(UnplannedSheetPusher::class)->push($log);   // silent on failure
            $created++;
        }

        if ($created > 0) {
            app(DashboardSummarySyncService::class)->invalidateAll();
        }

        $this->quickText = '';
        $this->isQuickOpen = false;
        $this->dispatch('notify', [
            'icon' => $created > 0 ? 'success' : 'warning',
            'message' => "{$created} unplanned tersimpan (Closed)".($skipped ? ", {$skipped} dilewati (kosong / sudah ada)." : '.'),
        ]);
    }
}
