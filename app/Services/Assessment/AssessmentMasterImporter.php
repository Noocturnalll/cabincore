<?php

namespace App\Services\Assessment;

use App\Models\Employee;
use App\Models\RegistryRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class AssessmentMasterImporter
{
    public const DEFAULT_FILE_PATH = 'C:/Users/achai/Downloads/MASTER HASIL ASSESMENT SUMMARY.xlsx';

    /**
     * Ingest assessment results into RegistryRecord (`assess_internal`).
     *
     * @return array<string, int>
     */
    public function import(?string $filePath = null): array
    {
        $path = $filePath ?: self::DEFAULT_FILE_PATH;

        if (! file_exists($path)) {
            throw new \RuntimeException("Assessment master file not found at: {$path}");
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $wb = $reader->load($path);

        $s = $wb->getSheetByName('DATA');
        if (! $s) {
            throw new \RuntimeException("Sheet 'DATA' not found in assessment workbook: {$path}");
        }

        $highestRow = $s->getHighestRow();
        $processed = 0;
        $created = 0;
        $updated = 0;

        // Preload employee lookup maps
        $allEmployees = Employee::query()->get(['id', 'nik', 'name', 'station', 'division_id']);
        $empByNik = [];
        $empByName = [];
        foreach ($allEmployees as $emp) {
            $cleanNik = strtoupper(trim((string) $emp->nik));
            if ($cleanNik !== '') {
                $empByNik[$cleanNik] = $emp;
            }
            $cleanName = strtoupper(trim((string) $emp->name));
            if ($cleanName !== '') {
                $empByName[$cleanName] = $emp;
            }
        }

        DB::beginTransaction();
        try {
            for ($r = 3; $r <= $highestRow; $r++) {
                $rawName = trim((string) $s->getCell('B'.$r)->getValue());
                $rawNik = trim((string) $s->getCell('C'.$r)->getValue());

                if ($rawName === '' && $rawNik === '') {
                    continue;
                }

                $nik = preg_replace('/[^0-9A-Za-z]/', '', $rawNik);
                $cleanNik = strtoupper($nik);
                $cleanName = strtoupper($rawName);

                $emp = ($cleanNik !== '' && isset($empByNik[$cleanNik]))
                    ? $empByNik[$cleanNik]
                    : ($empByName[$cleanName] ?? null);

                $resolvedNik = $emp ? $emp->nik : $nik;
                $resolvedName = $emp ? $emp->name : $rawName;
                $sta = trim((string) $s->getCell('D'.$r)->getCalculatedValue());
                $resolvedSta = $emp ? ($emp->station ?: $sta) : $sta;
                $divId = $emp ? $emp->division_id : null;

                $jabatan = trim((string) $s->getCell('E'.$r)->getCalculatedValue());
                $tujuan = trim((string) $s->getCell('F'.$r)->getCalculatedValue());

                // Parse dates
                $rawTgl = $s->getCell('G'.$r)->getCalculatedValue();
                $rawExp = $s->getCell('H'.$r)->getCalculatedValue();

                $tglStr = null;
                if (is_numeric($rawTgl) && $rawTgl > 20000) {
                    $tglStr = ExcelDate::excelToDateTimeObject($rawTgl)->format('Y-m-d');
                }

                $expStr = null;
                if (is_numeric($rawExp) && $rawExp > 20000) {
                    $expStr = ExcelDate::excelToDateTimeObject($rawExp)->format('Y-m-d');
                } elseif ($tglStr) {
                    $expStr = Carbon::parse($tglStr)->addMonths(6)->toDateString();
                }

                $iqRaw = $s->getCell('J'.$r)->getCalculatedValue();
                $iq = is_numeric($iqRaw) ? (float) $iqRaw : null;
                $rekomendasi = trim((string) $s->getCell('Y'.$r)->getCalculatedValue());

                $subScores = [
                    'iq' => $iq,
                    'berpikir_analitis' => $s->getCell('K'.$r)->getCalculatedValue(),
                    'pengelola_perubahan' => $s->getCell('L'.$r)->getCalculatedValue(),
                    'stabilitas_emosi' => $s->getCell('M'.$r)->getCalculatedValue(),
                    'kerja_sama' => $s->getCell('N'.$r)->getCalculatedValue(),
                    'komunikasi' => $s->getCell('O'.$r)->getCalculatedValue(),
                    'daya_tahan' => $s->getCell('P'.$r)->getCalculatedValue(),
                    'motivasi' => $s->getCell('Q'.$r)->getCalculatedValue(),
                    'ketelitian' => $s->getCell('R'.$r)->getCalculatedValue(),
                    'kepatuhan' => $s->getCell('S'.$r)->getCalculatedValue(),
                    'tanggung_jawab' => $s->getCell('T'.$r)->getCalculatedValue(),
                    'perencanaan' => $s->getCell('U'.$r)->getCalculatedValue(),
                    'pengambilan_keputusan' => $s->getCell('V'.$r)->getCalculatedValue(),
                    'pemecahan_masalah' => $s->getCell('W'.$r)->getCalculatedValue(),
                    'kepemimpinan' => $s->getCell('X'.$r)->getCalculatedValue(),
                ];

                $period = $tglStr ? Carbon::parse($tglStr)->format('Y-m') : '2026-08';

                $dataPayload = [
                    'nik' => $resolvedNik,
                    'employee' => $resolvedName,
                    'station' => $resolvedSta !== '' ? $resolvedSta : null,
                    'position' => $jabatan !== '' ? $jabatan : null,
                    'tujuan' => $tujuan !== '' ? $tujuan : null,
                    'period' => $period,
                    'assessment_date' => $tglStr,
                    'valid_until' => $expStr,
                    'score' => $iq,
                    'grade' => $rekomendasi !== '' ? $rekomendasi : null,
                    'rekomendasi' => $rekomendasi,
                    'assessor' => 'Assessment Center',
                    'notes' => $tujuan !== '' ? "Tujuan: {$tujuan}" : null,
                    'sub_scores' => $subScores,
                ];

                // Check existing record by NIK or name in assess_internal
                $existing = RegistryRecord::query()
                    ->where('module', 'assess_internal')
                    ->where(function ($q) use ($resolvedNik, $resolvedName): void {
                        if ($resolvedNik !== '') {
                            $q->where('data->nik', $resolvedNik);
                        }
                        if ($resolvedName !== '') {
                            $q->orWhere('title', $resolvedName);
                        }
                    })
                    ->first();

                if ($existing) {
                    $existing->update([
                        'division_id' => $divId ?: $existing->division_id,
                        'title' => $resolvedName,
                        'due_date' => $expStr,
                        'data' => array_merge((array) $existing->data, $dataPayload),
                    ]);
                    $updated++;
                } else {
                    RegistryRecord::create([
                        'module' => 'assess_internal',
                        'division_id' => $divId,
                        'title' => $resolvedName,
                        'due_date' => $expStr,
                        'data' => $dataPayload,
                        'created_by' => 1,
                    ]);
                    $created++;
                }

                $processed++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return [
            'processed' => $processed,
            'created' => $created,
            'updated' => $updated,
        ];
    }
}
