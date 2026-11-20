<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\Employee;
use App\Models\RegistryRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RegistryExport implements Export, FromCollection, WithHeadings, WithMultipleSheets
{
    public function __construct(
        protected string $module,
        protected string $search = '',
        protected string $divisionFilter = '',
        protected bool $onlyDue = false,
        protected string $stationFilter = ''
    ) {}

    private function cfg(): array
    {
        return config("registry.modules.{$this->module}", []);
    }

    private function isEmployeeRegistry(): bool
    {
        return in_array($this->module, ['pas', 'assess_internal', 'assess_hc'], true);
    }

    /**
     * @param  array<string, mixed>  $cfg
     * @return array<int, string>
     */
    private function detailCols(array $cfg): array
    {
        $cols = $cfg['columns'] ?? [];

        return $this->isEmployeeRegistry()
            ? array_values(array_diff($cols, ['nik', 'holder', 'employee', 'station']))
            : $cols;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $cfg
     * @return array<string, mixed>
     */
    private function mapExportRow(array $item, array $cfg): array
    {
        if ($this->isEmployeeRegistry()) {
            $out = [
                'id' => $item['id'],
                'nik' => $item['nik'] ?? '-',
                'name' => $item['name'] ?? '-',
                'division_name' => $item['division_name'] ?? '-',
                'station' => $item['station'] ?? '-',
                'position' => $item['position'] ?? '-',
            ];
        } else {
            $out = [
                'id' => $item['id'],
                'division_name' => $item['division_name'],
                'title' => $item['title'],
            ];
        }

        foreach ($this->detailCols($cfg) as $col) {
            $out[$col] = $item[$col] ?? null;
        }

        if (! empty($cfg['due'])) {
            $out['due_date'] = $item['due_date'] ?? null;
            $out['expiry_status'] = $item['expiry_status'] ?? 'Valid';
        }

        return $out;
    }

    public function sheets(): array
    {
        $cfg = $this->cfg();
        $label = $cfg['label'] ?? strtoupper($this->module);
        $enriched = $this->enrichedCollection();

        $metadata = [
            'Registry Module' => $label,
            'Description' => $cfg['subtitle'] ?? '-',
            'Total Records' => number_format($enriched->count()).' rows',
            'Division Filter' => $this->divisionFilter !== '' ? ('Division ID: '.$this->divisionFilter) : 'All Divisions',
            'Station Filter' => $this->stationFilter !== '' ? strtoupper($this->stationFilter) : 'All Stations',
            'Expiry Filter' => $this->onlyDue ? 'Expiring Soon / Expired Only' : 'All Records',
            'Search' => $this->search ?: 'All Data',
            'Exported At' => now()->format('d M Y H:i:s'),
        ];

        $tables = [];

        if ($this->module === 'training') {
            $tables[] = PivotBuilder::buildMatrix(
                $enriched,
                'division_name',
                'attendance_status',
                ['Hadir', 'Tidak Hadir', 'Terjadwal'],
                'Division',
                '1. Matrix Summary: Division vs Training Attendance Status'
            );

            $nonAttendees = $enriched->filter(fn ($item) => ($item['attendance_status'] ?? '') === 'Tidak Hadir');
            if ($nonAttendees->isNotEmpty()) {
                $tables[] = PivotBuilder::buildBreakdown(
                    $nonAttendees,
                    'absence_reason',
                    'Absence Reason',
                    '2. Absence Reason Breakdown'
                );
            }
        } elseif (! empty($cfg['due'])) {
            $tables[] = PivotBuilder::buildMatrix(
                $enriched,
                'division_name',
                'expiry_status',
                ['Valid', 'Expiring Soon', 'Critical / Expired'],
                'Division',
                '1. Matrix Summary: Division vs Expiry Status ('.($cfg['fields'][$cfg['due']][0] ?? 'Valid Until').')'
            );
        } else {
            $tables[] = PivotBuilder::buildBreakdown(
                $enriched,
                'division_name',
                'Division',
                '1. Record Count Breakdown by Division'
            );
        }

        $detailRows = $enriched->map(fn (array $item): array => $this->mapExportRow($item, $cfg));

        return [
            new PivotRekapSheet('Summary Pivot', 'SUMMARY & PIVOT: '.strtoupper($label), $metadata, $tables),
            new DetailDataSheet('Detail '.substr($label, 0, 22), $this->headings(), $detailRows),
        ];
    }

    public function collection(): Collection
    {
        $cfg = $this->cfg();

        return $this->enrichedCollection()->map(fn (array $item): array => $this->mapExportRow($item, $cfg));
    }

    public function headings(): array
    {
        $cfg = $this->cfg();
        $fields = $cfg['fields'] ?? [];
        $detailCols = $this->detailCols($cfg);

        if ($this->isEmployeeRegistry()) {
            $headers = ['RECORD ID', 'ID', 'EMPLOYEE NAME', 'DIVISION', 'STATION', 'POSITION'];
        } else {
            $headers = ['ID', 'DIVISION', 'TITLE'];
        }

        foreach ($detailCols as $c) {
            $headers[] = strtoupper($fields[$c][0] ?? $c);
        }

        if (! empty($cfg['due'])) {
            $headers[] = strtoupper($fields[$cfg['due']][0] ?? 'VALID UNTIL');
            $headers[] = 'EXPIRY STATUS';
        }

        return $headers;
    }

    private function enrichedCollection(): Collection
    {
        $cfg = $this->cfg();
        $hasDue = ! empty($cfg['due']);
        $user = auth()->user();
        $seesAll = $user ? $user->can('registry.view_all') : true;

        $query = RegistryRecord::query()
            ->where('module', $this->module)
            ->with('division')
            ->when($user && ! $seesAll, fn ($q) => $q->where('division_id', $user->division_id))
            ->when($this->divisionFilter !== '' && $seesAll, fn ($q) => $q->where('division_id', $this->divisionFilter))
            ->when($this->stationFilter !== '', function ($q): void {
                $st = strtoupper(trim($this->stationFilter));
                $q->where(function ($sub) use ($st): void {
                    $sub->where('data', 'like', '%"station":"'.$st.'"%')
                        ->orWhere('data', 'like', '%"station": "'.$st.'"%')
                        ->orWhere('data', 'like', '%"airport":"'.$st.'"%')
                        ->orWhere('data', 'like', '%"airport": "'.$st.'"%')
                        ->orWhereIn(
                            DB::raw('UPPER(TRIM(title))'),
                            Employee::whereRaw('UPPER(TRIM(station)) = ?', [$st])->selectRaw('UPPER(TRIM(name))')
                        )
                        ->orWhereIn(
                            'data->nik',
                            Employee::whereRaw('UPPER(TRIM(station)) = ?', [$st])->selectRaw('UPPER(TRIM(nik))')
                        )
                        ->orWhereIn(
                            'data->nik',
                            Employee::whereRaw('UPPER(TRIM(station)) = ?', [$st])->select('nik')
                        );
                });
            })
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('title', 'like', $term)
                        ->orWhere('data', 'like', $term);
                });
            });

        if ($this->onlyDue && $hasDue) {
            $cutoff = now()->addMonths((int) ($cfg['yellow'] ?? 2))->toDateString();
            $query->whereNotNull('due_date')->where('due_date', '<=', $cutoff);
        }

        $records = $query->latest('id')->get();

        // Batch resolve NIK/Station/Division/Position fallback from Employee master for score/pas modules
        $byNik = collect();
        $byName = collect();
        if ($this->isEmployeeRegistry() && $records->isNotEmpty()) {
            $nikKeys = $records->map(fn ($r) => strtoupper(trim((string) ($r->data['nik'] ?? ''))))->filter()->unique()->values()->all();
            $nameKeys = $records->map(fn ($r) => strtoupper(trim((string) ($r->data['employee'] ?? $r->data['holder'] ?? $r->title ?? ''))))->filter()->unique()->values()->all();

            if ($nikKeys !== []) {
                $byNik = Employee::with(['division:id,name', 'position:id,name'])
                    ->whereIn(DB::raw('UPPER(TRIM(nik))'), $nikKeys)
                    ->get(['id', 'nik', 'name', 'station', 'division_id', 'position_id', 'job_title'])
                    ->keyBy(fn ($e) => strtoupper(trim((string) $e->nik)));
            }
            if ($nameKeys !== []) {
                $byName = Employee::with(['division:id,name', 'position:id,name'])
                    ->whereIn(DB::raw('UPPER(TRIM(name))'), $nameKeys)
                    ->get(['id', 'nik', 'name', 'station', 'division_id', 'position_id', 'job_title'])
                    ->keyBy(fn ($e) => strtoupper(trim((string) $e->name)));
            }
        }

        return $records->map(function ($record) use ($cfg, $hasDue, $byNik, $byName): array {
            $state = $record->expiryStatus();
            $stateLabel = match ($state) {
                'yellow' => 'Expiring Soon',
                'red', 'expired' => 'Critical / Expired',
                default => 'Valid',
            };

            $nk = strtoupper(trim((string) ($record->data['nik'] ?? '')));
            $nm = strtoupper(trim((string) ($record->data['employee'] ?? $record->data['holder'] ?? $record->title ?? '')));
            $empMatch = ($nk !== '' ? $byNik->get($nk) : null) ?? ($nm !== '' ? $byName->get($nm) : null);

            $resolvedNik = $nk !== '' ? $nk : ($empMatch?->nik ? strtoupper(trim((string) $empMatch->nik)) : '-');
            $resolvedName = trim((string) ($record->data['employee'] ?? $record->data['holder'] ?? $record->title ?? ($empMatch?->name ?? '')));
            $resolvedStation = strtoupper(trim((string) ($record->data['station'] ?? $record->data['airport'] ?? ($empMatch?->station ?? ''))));
            $resolvedDivision = $record->division?->name ?? ($empMatch?->division?->name ?? 'N/A');
            $resolvedPosition = trim((string) ($record->data['position'] ?? ($empMatch?->job_title ?: ($empMatch?->position?->name ?? ''))));

            $row = [
                'id' => $record->id,
                'division_name' => $resolvedDivision,
                'nik' => $resolvedNik,
                'name' => $resolvedName !== '' ? $resolvedName : '-',
                'station' => $resolvedStation !== '' ? $resolvedStation : '-',
                'position' => $resolvedPosition !== '' ? $resolvedPosition : '-',
                'title' => $record->title,
            ];

            foreach ($cfg['columns'] ?? [] as $col) {
                $val = $record->data[$col] ?? null;
                $row[$col] = is_array($val) ? json_encode($val) : $val;
            }

            if ($hasDue) {
                $row['due_date'] = $record->due_date ? $record->due_date->format('Y-m-d') : null;
                $row['expiry_status'] = $stateLabel;
            }

            $row['attendance_status'] = $record->data['attendance_status'] ?? 'Terjadwal';
            $row['absence_reason'] = $record->data['absence_reason'] ?? 'None';

            return $row;
        });
    }
}
