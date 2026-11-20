<?php

namespace App\Imports;

use App\Models\IctFinding;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * Membaca dua format file temuan:
 * - format export inspeksi (FINDING_NO, DATE_FINDING, AC, FINDING_DESCRIPTION, ...), kolom dicari lewat nama header sehingga
 *   urutan kolom bebas dan kolom lain diabaikan;
 * - format lama (no_finding, date, aircraft_registration, ...).
 */
class IctFindingImport implements ToModel, WithHeadingRow
{
    private const DATE_FORMATS = ['Y-m-d', 'Y-m-d H:i:s', 'Y/m/d', 'd/m/Y', 'd/m/Y H:i', 'd/m/Y H:i:s', 'd-m-Y', 'd-m-Y H:i', 'd-M-Y', 'd-M-y', 'd M Y', 'd/m/y'];

    public int $imported = 0;

    public int $skipped = 0;

    /** @var array<int, int> */
    public array $ids = [];

    /** Halaman asal impor: 'PI' atau 'QAA'. Temuan dengan nomor yang sama di dua halaman dianggap terpisah. */
    public function __construct(private string $category = 'PI') {}

    public function model(array $row): Model|array|null
    {
        $isInspection = array_key_exists('finding_no', $row);

        $noFinding = $this->text($isInspection ? ($row['finding_no'] ?? null) : ($row['no_finding'] ?? null));
        $date = $this->parseDate($isInspection ? ($row['date_finding'] ?? $row['perform_date'] ?? null) : ($row['date'] ?? null));

        if ($noFinding === null || $date === null) {
            $this->skipped++;

            return null;
        }

        $finding = $isInspection
            ? $this->saveInspectionRow($row, $noFinding, $date)
            : $this->saveLegacyRow($row, $noFinding, $date);

        $this->imported++;
        $this->ids[] = $finding->id;

        return null;
    }

    private function saveInspectionRow(array $row, string $noFinding, string $date): IctFinding
    {
        $finding = IctFinding::firstOrNew([
            'category' => $this->category,
            'no_finding' => $noFinding,
            'aircraft_registration' => $this->text($row['ac'] ?? $row['aircraft_registration'] ?? null) ?? '',
            'date' => $date,
        ]);

        $provider = $this->text($row['provider'] ?? null);
        $finding->fill([
            'operator' => $provider ?? $finding->operator,
            'provider' => $provider,
            'defect_description' => $this->text($row['finding_description'] ?? null),
            'nomor' => $this->text($row['nomor'] ?? null),
            'periode' => $this->text($row['periode'] ?? null),
            'perform_date' => $this->parseDate($row['perform_date'] ?? null),
            'schedule_type' => $this->text($row['schedule_type'] ?? null),
            'station' => $this->text($row['station'] ?? null),
            'inspector_name' => $this->text($row['inspector_name'] ?? null),
            'inspector_id' => $this->text($row['inspector_id'] ?? null),
            'area_dept' => $this->text($row['area_dept'] ?? null),
            'responsible_dept' => $this->text($row['responsible_dept'] ?? null),
            'scope' => $this->text($row['scope'] ?? null),
            'due_date' => $this->parseDate($row['due_date'] ?? null),
        ]);

        // Temuan yang sudah punya dokumen tetap Closed walaupun file baru masih menulis Open
        $incomingStatus = $this->normalizeStatus($row['status'] ?? null);
        $keepsClosed = $finding->exists && $finding->no_doc && $incomingStatus === 'Open';
        $finding->status = $keepsClosed ? 'Closed' : $incomingStatus;

        $closedDate = $this->parseDate($row['closed_date'] ?? null);
        if ($closedDate !== null) {
            $finding->closed_date = $closedDate;
        }

        $finding->save();

        return $finding;
    }

    private function saveLegacyRow(array $row, string $noFinding, string $date): IctFinding
    {
        return IctFinding::updateOrCreate(
            [
                'category' => $this->category,
                'no_finding' => $noFinding,
                'aircraft_registration' => $this->text($row['aircraft_registration'] ?? $row['ac_reg'] ?? $row['a_c_reg'] ?? null) ?? '',
                'date' => $date,
            ],
            [
                'operator' => $row['operator'] ?? null,
                'defect_description' => $row['defect_description'] ?? null,
                'remarks' => $row['remarks'] ?? null,
                'status' => $row['status'] ?? 'Open',
            ]
        );
    }

    private function normalizeStatus(mixed $value): string
    {
        $status = strtolower(trim((string) $value));

        return in_array($status, ['closed', 'close'], true) ? 'Closed' : 'Open';
    }

    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->toDateString();
        }
        if (is_numeric($value)) {
            return Carbon::instance(Date::excelToDateTimeObject((float) $value))->toDateString();
        }

        $text = trim((string) $value);
        foreach (self::DATE_FORMATS as $format) {
            if (Carbon::hasFormat($text, $format)) {
                return Carbon::createFromFormat($format, $text)->toDateString();
            }
        }

        try {
            return Carbon::parse($text)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
