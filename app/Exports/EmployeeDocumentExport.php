<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\Employee;
use App\Models\RegistryRecord;
use App\Models\TrainingCourse;
use App\Support\ExpiryStatus;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class EmployeeDocumentExport implements Export, WithMultipleSheets
{
    /** @param array<int, int>|null $allowedDivisionIds */
    public function __construct(
        protected string $tab = 'pas',
        protected string $search = '',
        protected string $divisionFilter = '',
        protected string $stationFilter = '',
        protected string $companyFilter = '',
        protected string $urgencyFilter = '',
        protected ?array $allowedDivisionIds = null,
    ) {}

    public function sheets(): array
    {
        $tab = in_array($this->tab, ['pas', 'id_card', 'passport'], true) ? $this->tab : 'pas';
        $today = today()->startOfDay();

        $rows = match ($tab) {
            'id_card' => $this->collectEmployeeDocRows('id_card', $today),
            'passport' => $this->collectEmployeeDocRows('passport', $today),
            default => $this->collectPasRows($today),
        };

        $tabTitle = match ($tab) {
            'id_card' => 'ID Card',
            'passport' => 'Passport',
            default => 'Airport Pass',
        };

        $metadata = [
            'Document Module' => 'Dokumen & Pas — '.$tabTitle,
            'Total Exported' => number_format($rows->count()).' active records',
            'Company Filter' => $this->companyFilter !== '' ? $this->companyFilter : 'All Companies (BAT & AAS)',
            'Station Filter' => $this->stationFilter !== '' ? strtoupper($this->stationFilter) : 'All Stations',
            'Division Filter' => $this->divisionFilter !== '' ? 'Division #'.$this->divisionFilter : 'All Divisions',
            'Status Filter' => $this->urgencyFilter !== '' ? $this->urgencyFilter : 'All Statuses',
            'Exported At' => Carbon::now()->format('d M Y H:i'),
        ];

        $tables = [
            PivotBuilder::buildMatrix($rows, 'station', 'tier_label', ['Expired', 'Critical (<= 1 Mo)', 'Need Attention (2–1 Mo)', 'Early Notice (3–2 Mo)', 'Data Missing', 'Safe (> 3 Mo)'], 'Station', '1. Station vs Expiry Status'),
            PivotBuilder::buildMatrix($rows, 'company', 'tier_label', [], 'Company', '2. Company vs Expiry Status'),
            PivotBuilder::breakdown($rows, 'division_name', 'Division', '3. Breakdown by Division'),
        ];

        if ($tab === 'pas') {
            $headings = ['ID', 'EMPLOYEE NAME', 'COMPANY', 'DIVISION', 'STATION', 'POSITION', 'PAS NO', 'AIRPORT', 'ACCESS CODES', 'PAS TYPE', 'VALID UNTIL', 'STATUS', 'NOTES'];
            $detailRows = $rows->map(static fn (array $r): array => [
                $r['nik'],
                $r['name'],
                $r['company'],
                $r['division_name'],
                $r['station'],
                $r['position'],
                $r['doc_no'],
                $r['airport'],
                $r['codes'],
                $r['pas_type'],
                $r['expiry_iso'],
                $r['tier_label'],
                $r['notes'],
            ]);
        } else {
            $docLabel = $tab === 'passport' ? 'PASSPORT' : 'ID CARD';
            $headings = ['ID', 'EMPLOYEE NAME', 'COMPANY', 'DIVISION', 'STATION', 'POSITION', $docLabel.' NO', $docLabel.' EXPIRY', 'STATUS'];
            $detailRows = $rows->map(static fn (array $r): array => [
                $r['nik'],
                $r['name'],
                $r['company'],
                $r['division_name'],
                $r['station'],
                $r['position'],
                $r['doc_no'],
                $r['expiry_iso'],
                $r['tier_label'],
            ]);
        }

        return [
            new PivotRekapSheet('Summary Pivot', 'DOKUMEN & PAS: '.strtoupper($tabTitle), $metadata, $tables),
            new DetailDataSheet($tabTitle.' List', $headings, $detailRows),
        ];
    }

    private function collectPasRows(Carbon $today): Collection
    {
        $employees = Employee::query()
            ->with(['division:id,name', 'position:id,name'])
            ->get(['id', 'nik', 'name', 'division_id', 'position_id', 'station', 'job_title', 'company', 'directorate', 'status', 'resign_date']);

        $byNik = [];
        $byName = [];
        foreach ($employees as $e) {
            $nk = strtoupper(trim((string) $e->nik));
            if ($nk !== '') {
                $byNik[$nk] = $e;
            }
            $nm = strtoupper(trim((string) $e->name));
            if ($nm !== '' && ! isset($byName[$nm])) {
                $byName[$nm] = $e;
            }
        }

        $early = (int) config('registry.modules.pas.early', 3);
        $yellow = (int) config('registry.modules.pas.yellow', 2);
        $red = (int) config('registry.modules.pas.red', 1);

        return RegistryRecord::query()
            ->where('module', 'pas')
            ->with('division:id,name')
            ->latest('id')
            ->get()
            ->map(function (RegistryRecord $r) use ($byNik, $byName, $today, $early, $yellow, $red): ?array {
                $nk = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                $nm = strtoupper(trim((string) ($r->data['holder'] ?? $r->title ?? '')));
                /** @var Employee|null $emp */
                $emp = ($nk !== '' ? ($byNik[$nk] ?? null) : null) ?? ($nm !== '' ? ($byName[$nm] ?? null) : null);

                if ($emp && $emp->isSeparated()) {
                    return null;
                }

                $divId = $emp?->division_id ?? $r->division_id;
                if ($this->allowedDivisionIds !== null && ($divId === null || ! in_array((int) $divId, $this->allowedDivisionIds, true))) {
                    return null;
                }

                $due = $r->due_date?->copy()->startOfDay()
                    ?? (! empty($r->data['valid_until']) ? Carbon::parse((string) $r->data['valid_until'])->startOfDay() : null);
                $tier = ExpiryStatus::tier($due, $early, $yellow, $red, $today, treatNullAsMissing: true);
                $days = ExpiryStatus::daysRemaining($due, $today);
                $meta = ExpiryStatus::tierMeta($tier, $days);

                $row = [
                    'nik' => $nk !== '' ? $nk : ($emp?->nik ?: '-'),
                    'name' => trim((string) ($emp?->name ?? $r->data['holder'] ?? $r->title ?? '-')),
                    'company' => $emp?->resolvedCompany() ?: '-',
                    'division_id' => $divId,
                    'division_name' => $emp?->division?->name ?? $r->division?->name ?? 'Unassigned',
                    'station' => strtoupper(trim((string) ($r->data['airport'] ?? $emp?->station ?? '-'))) ?: '-',
                    'position' => trim((string) ($emp?->job_title ?: ($emp?->position?->name ?? '-'))) ?: '-',
                    'doc_no' => (string) ($r->data['pas_no'] ?? '-'),
                    'airport' => strtoupper(trim((string) ($r->data['airport'] ?? $emp?->station ?? '-'))) ?: '-',
                    'codes' => (string) ($r->data['codes'] ?? '-'),
                    'pas_type' => (string) ($r->data['pas_type'] ?? 'Tetap'),
                    'expiry_iso' => $due?->toDateString() ?? '-',
                    'tier' => $tier,
                    'tier_label' => $meta['label'],
                    'days' => $days,
                    'notes' => (string) ($r->data['notes'] ?? ''),
                ];

                return $this->passesFilters($row) ? $row : null;
            })
            ->filter()
            ->sortBy(static fn (array $r): array => [$r['days'] ?? 999999, strtolower($r['name'])])
            ->values();
    }

    private function collectEmployeeDocRows(string $type, Carbon $today): Collection
    {
        $early = $type === 'passport' ? (int) config('hr.passport.early', 6) : (int) config('hr.id_card.early', 3);
        $yellow = $type === 'passport' ? (int) config('hr.passport.yellow', 6) : (int) config('hr.id_card.yellow', 2);
        $red = $type === 'passport' ? (int) config('hr.passport.red', 3) : (int) config('hr.id_card.red', 1);

        return Employee::query()
            ->active()
            ->with(['division:id,name', 'position:id,name'])
            ->when($this->allowedDivisionIds !== null, fn ($q) => $q->whereIn('division_id', $this->allowedDivisionIds))
            ->orderBy('name')
            ->get()
            ->map(function (Employee $e) use ($type, $today, $early, $yellow, $red): ?array {
                $docNo = $type === 'passport' ? ($e->passport_no ?: '-') : ($e->id_card_no ?: '-');
                $due = ($type === 'passport' ? $e->passport_expiry : $e->id_card_expiry)?->copy()->startOfDay();

                $tier = ExpiryStatus::tier($due, $early, $yellow, $red, $today, treatNullAsMissing: true);
                $days = ExpiryStatus::daysRemaining($due, $today);
                $meta = ExpiryStatus::tierMeta($tier, $days);

                $row = [
                    'nik' => $e->nik ?: '-',
                    'name' => $e->name ?: '-',
                    'company' => $e->resolvedCompany() ?: '-',
                    'division_id' => $e->division_id,
                    'division_name' => $e->division?->name ?? 'Unassigned',
                    'station' => strtoupper(trim((string) ($e->station ?: '-'))) ?: '-',
                    'position' => trim((string) ($e->job_title ?: ($e->position?->name ?? '-'))) ?: '-',
                    'doc_no' => $docNo,
                    'expiry_iso' => $due?->toDateString() ?? '-',
                    'tier' => $tier,
                    'tier_label' => $meta['label'],
                    'days' => $days,
                ];

                return $this->passesFilters($row) ? $row : null;
            })
            ->filter()
            ->sortBy(static fn (array $r): array => [
                $r['tier'] === ExpiryStatus::TIER_MISSING ? 2 : ($r['tier'] === ExpiryStatus::TIER_SAFE ? 1 : 0),
                $r['days'] ?? 999999,
                strtolower($r['name']),
            ])
            ->values();
    }

    /** @param array<string, mixed> $row */
    private function passesFilters(array $row): bool
    {
        if ($this->search !== '') {
            $needle = mb_strtolower(trim($this->search));
            $hay = mb_strtolower(implode(' ', array_filter([
                $row['nik'],
                $row['name'],
                $row['division_name'],
                $row['station'],
                $row['position'],
                $row['doc_no'],
                $row['codes'] ?? '',
                $row['airport'] ?? '',
            ])));
            if (! str_contains($hay, $needle)) {
                return false;
            }
        }

        if ($this->divisionFilter !== '' && (string) ($row['division_id'] ?? '') !== (string) $this->divisionFilter) {
            return false;
        }

        if ($this->stationFilter !== '' && strcasecmp((string) $row['station'], $this->stationFilter) !== 0) {
            return false;
        }

        if ($this->companyFilter !== '') {
            $want = TrainingCourse::normalizeCompanyCode($this->companyFilter) ?? strtoupper(trim($this->companyFilter));
            if (strtoupper((string) $row['company']) !== $want) {
                return false;
            }
        }

        if ($this->urgencyFilter !== '') {
            $tier = $row['tier'];
            $ok = match ($this->urgencyFilter) {
                'urgent' => ExpiryStatus::isUrgentTier($tier),
                'expired' => $tier === ExpiryStatus::TIER_EXPIRED,
                'expiring' => in_array($tier, [ExpiryStatus::TIER_CRITICAL, ExpiryStatus::TIER_ATTENTION, ExpiryStatus::TIER_EARLY], true),
                'missing' => $tier === ExpiryStatus::TIER_MISSING,
                'safe' => $tier === ExpiryStatus::TIER_SAFE,
                default => true,
            };
            if (! $ok) {
                return false;
            }
        }

        return true;
    }
}
