<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AircraftHistoryExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        protected array $payload,
    ) {}

    public function sheets(): array
    {
        /** @var Collection<int, array<string, mixed>> $records */
        $records = $this->payload['records'];
        $reg = (string) ($this->payload['reg'] ?? '-');
        $aircraft = $this->payload['aircraft'] ?? null;
        $acscSummary = $this->payload['acsc_summary'] ?? null;
        $stats = $this->payload['stats'] ?? [];

        $acType = $aircraft?->tipe ?: ($aircraft?->type_raw ?: ($acscSummary?->type ?: '-'));
        $acOperator = $aircraft?->maskapai ?: ($acscSummary?->operator ?: 'LION GROUP');
        $healthData = $this->payload['health_data'] ?? null;
        $hasSurveillance = is_array($healthData) && ($healthData['has_surveillance'] ?? false);
        $surveillanceLabel = $hasSurveillance
            ? sprintf(
                'Grade %s | Skor %s | %d Defect Open',
                (string) ($healthData['grade_letter'] ?? '-'),
                rtrim(rtrim(number_format((float) ($healthData['score'] ?? 0), 2, '.', ''), '0'), '.'),
                (int) ($healthData['open_findings'] ?? 0),
            )
            : 'Belum Disurvei';

        $pivotRows = $records->map(fn (array $item): array => [
            'module' => (string) ($item['module'] ?? '-'),
            'state' => ($item['state'] ?? '') === 'open' ? 'Open' : 'Closed',
            'station' => (string) ($item['station'] ?? '-'),
        ]);

        $metadata = [
            'Registrasi Pesawat' => $reg,
            'Tipe / Operator' => $acType.' / '.$acOperator,
            'Penilaian AC Surveillance' => $surveillanceLabel,
            'Periode' => (string) ($this->payload['window_label'] ?? 'Semua Riwayat'),
            'Filter Aktif' => implode(' | ', array_filter([
                'Tab: '.strtoupper((string) ($this->payload['active_tab'] ?? 'all')),
                ! empty($this->payload['module']) ? 'Modul: '.$this->payload['module'] : null,
                ! empty($this->payload['station']) ? 'Station: '.$this->payload['station'] : null,
            ])),
            'Ringkasan Status' => sprintf(
                'Total %d | Open %d | Closed %d | Findings %d (%d Open) | NSRDI Open %d | CML Open %d',
                (int) ($stats['all'] ?? 0),
                (int) ($stats['open'] ?? 0),
                (int) ($stats['closed'] ?? 0),
                (int) ($stats['findings'] ?? 0),
                (int) ($stats['open_findings'] ?? 0),
                (int) ($stats['nsrdi_open'] ?? 0),
                (int) ($stats['cml_open'] ?? 0),
            ),
            'Total Man Hours' => rtrim(rtrim(number_format((float) ($stats['total_man_hours'] ?? 0), 2, '.', ''), '0'), '.').' MH',
            'Waktu Ekspor' => now()->translatedFormat('d F Y H:i:s'),
        ];

        $matrixModule = PivotBuilder::buildMatrix(
            $pivotRows,
            'module',
            'state',
            ['Open', 'Closed'],
            'Modul / Sumber',
            '1. Rekapitulasi Pengerjaan & Defect per Modul'
        );

        $breakdownStation = PivotBuilder::buildBreakdown(
            $pivotRows,
            'station',
            'Station',
            '2. Distribusi Pengerjaan per Station'
        );

        $detailRows = $records->values()->map(function (array $item, int $idx): array {
            $performers = collect($item['performers'] ?? [])
                ->map(fn (array $p): string => trim(($p['name'] ?? '').(! empty($p['nik']) ? ' ('.$p['nik'].')' : '')))
                ->filter()
                ->implode(', ');

            $location = trim(implode(' - ', array_filter([
                ! empty($item['seat_no']) ? 'Seat '.$item['seat_no'] : null,
                $item['cabin_component_label'] ?? (($item['cabin_zone'] ?? 'general') !== 'general' ? ($item['cabin_zone_label'] ?? null) : null),
                $item['exterior_area_label'] ?? null,
            ])));

            return [
                $idx + 1,
                $item['date_display'] ?? '-',
                $item['source_label'] ?? '-',
                $item['module'] ?? '-',
                $item['doc_no'] ?? '-',
                $item['category'] ?? '-',
                $item['description'] ?? '-',
                $location !== '' ? $location : '-',
                $item['station'] ?? '-',
                $performers !== '' ? $performers : '-',
                $item['status'] ?? '-',
                ($item['man_hour'] ?? null) !== null ? round((float) $item['man_hour'], 2) : '-',
                $item['remarks'] ?? '-',
            ];
        });

        $headings = [
            'No',
            'Tanggal',
            'Sumber',
            'Modul',
            'No. Dokumen',
            'Kategori',
            'Deskripsi Defect / Pengerjaan',
            'Lokasi / Area',
            'Station',
            'Inspector / Technician',
            'Status',
            'Man Hour (MH)',
            'Catatan',
        ];

        return [
            new PivotRekapSheet('Rekapitulasi', 'RINGKASAN RIWAYAT PESAWAT - '.$reg, $metadata, [$matrixModule, $breakdownStation]),
            new DetailDataSheet($detailRows, $headings, 'Riwayat Pengerjaan'),
        ];
    }
}
