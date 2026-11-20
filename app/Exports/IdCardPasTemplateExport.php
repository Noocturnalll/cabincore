<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use App\Models\Employee;
use App\Models\RegistryRecord;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Generates an All-Station bulk completion Excel workbook for ID Card & Airport Pass (PAS Bandara),
 * pre-populated with active employees so HR Admins only fill missing card numbers and expiry dates.
 */
class IdCardPasTemplateExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<int, int>|null  $allowedDivisionIds
     * @param  array<int, string>|null  $allowedStations
     */
    public function __construct(
        protected ?array $allowedDivisionIds = null,
        protected string $divisionFilter = '',
        protected string $stationFilter = '',
        protected ?array $allowedStations = null,
    ) {}

    public function sheets(): array
    {
        $employees = Employee::query()
            ->with('division:id,name')
            ->active()
            ->when($this->allowedDivisionIds !== null, fn ($q) => $q->whereIn('division_id', $this->allowedDivisionIds))
            ->when($this->allowedStations !== null, function ($q): void {
                if ($this->allowedStations === []) {
                    $q->whereRaw('1 = 0');

                    return;
                }
                $placeholders = implode(', ', array_fill(0, count($this->allowedStations), '?'));
                $q->whereRaw("UPPER(TRIM(COALESCE(station, ''))) IN ({$placeholders})", $this->allowedStations);
            })
            ->when($this->divisionFilter !== '', fn ($q) => $q->where('division_id', $this->divisionFilter))
            ->when($this->stationFilter !== '', fn ($q) => $q->whereRaw('UPPER(station) = ?', [strtoupper(trim($this->stationFilter))]))
            ->orderBy('station')
            ->orderBy('name')
            ->get();

        $niks = $employees->pluck('nik')->filter()->map(static fn ($n): string => strtoupper(trim((string) $n)))->unique()->values()->all();
        $pasByNik = [];

        $rawNiks = $employees->pluck('nik')->filter()->map(static fn ($n): string => trim((string) $n))->all();
        $lookupNiks = array_values(array_unique(array_merge($rawNiks, $niks)));
        $pasByNik = [];

        foreach (array_chunk($lookupNiks, 400) as $chunk) {
            RegistryRecord::query()
                ->where('module', 'pas')
                ->whereIn('data->nik', $chunk)
                ->get()
                ->each(function (RegistryRecord $r) use (&$pasByNik): void {
                    $k = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                    if ($k !== '' && ! isset($pasByNik[$k])) {
                        $pasByNik[$k] = $r;
                    }
                });
        }

        $rows = $employees->map(function (Employee $e) use ($pasByNik): array {
            $k = strtoupper(trim((string) $e->nik));
            $pas = $pasByNik[$k] ?? null;

            return [
                $e->nik,
                $e->name,
                $e->station ?: '-',
                $e->division?->name ?: '-',
                $e->id_card_no ?: '',
                $e->id_card_expiry?->format('Y-m-d') ?? '',
                $e->passport_no ?: '',
                $e->passport_expiry?->format('Y-m-d') ?? '',
                $pas?->data['pas_no'] ?? '',
                $pas?->data['airport'] ?? ($e->station ?: ''),
                $pas?->data['codes'] ?? '',
                $pas?->due_date?->format('Y-m-d') ?? '',
            ];
        });

        $headings = [
            'ID',
            'EMPLOYEE NAME',
            'STATION',
            'DIVISION',
            'ID CARD NO',
            'ID CARD EXPIRY (YYYY-MM-DD)',
            'PASSPORT NO',
            'PASSPORT EXPIRY (YYYY-MM-DD)',
            'AIRPORT PASS NO',
            'AIRPORT CODE',
            'ACCESS CODES',
            'AIRPORT PASS EXPIRY (YYYY-MM-DD)',
        ];

        $guideRows = collect([
            ['ID', 'Employee matching key. Keep existing ID values unchanged.'],
            ['ID CARD NO & EXPIRY', 'Enter the Company ID Card number and expiry date in YYYY-MM-DD format (e.g. 2027-08-31). Blank cells preserve existing values.'],
            ['AIRPORT PASS (PAS BANDARA)', 'Enter AIRPORT PASS NO, AIRPORT CODE (e.g. CGK/SUB/KUL), ACCESS CODES (e.g. AD, P / PU), and AIRPORT PASS EXPIRY (YYYY-MM-DD).'],
            ['PASSPORT NO & EXPIRY', 'Optional for international duty assignments. Expiry notice triggers 6 months before due date.'],
            ['UPLOAD RE-IMPORT', 'Upload the completed workbook via Import Excel in Employee Database or Dokumen & Pas.'],
        ]);

        return [
            new DetailDataSheet('ID Card & PAS Template', $headings, $rows),
            new DetailDataSheet('Instructions', ['COLUMN / SECTION', 'NOTES'], $guideRows),
        ];
    }
}
