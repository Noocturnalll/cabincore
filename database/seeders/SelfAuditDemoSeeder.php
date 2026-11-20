<?php

namespace Database\Seeders;

use App\Models\SelfAudit;
use App\Models\User;
use App\Services\Inspection\SelfAuditService;
use Illuminate\Database\Seeder;

class SelfAuditDemoSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(SelfAuditService::class);
        $user = User::first();
        $userId = $user?->id ?? 1;

        // Jangan duplicate jika sudah ada data
        if (SelfAudit::count() > 0) {
            return;
        }

        $masterItems = SelfAuditService::getMasterChecklist();

        // ─────────────────────────────────────────────────────────────
        // 1. Audit PK-LUY (Batik Air - ID) - Sesuai Screenshot User
        // ─────────────────────────────────────────────────────────────
        $evaluated1 = [];
        $defects1 = [];

        foreach ($masterItems as $item) {
            $isUn = false;
            // Jadikan beberapa checkpoint UN agar menghasilkan finding seperti di screenshot
            if (
                ($item['category_code'] === 'A' && $item['item_no'] === 2) ||
                ($item['category_code'] === 'B' && $item['item_no'] === 3) ||
                ($item['category_code'] === 'C' && $item['item_no'] === 1) ||
                ($item['category_code'] === 'E' && $item['item_no'] === 5)
            ) {
                $isUn = true;
            }

            $evaluated1[] = array_merge($item, [
                'implementation' => $isUn ? 'UN' : 'SAT',
                'remarks' => $isUn ? "Temuan defect pada {$item['category_name']}" : null,
            ]);

            if ($isUn) {
                $key = "{$item['category_code']}_{$item['item_no']}";
                $defects1[$key] = [
                    'defect_description' => match ($key) {
                        'A_2' => 'Fuselage kotor pada section 41 dan ada bekas grease di lower skin',
                        'B_3' => 'Cockpit sun shade macet di sisi First Officer dan seat cover sedikit sobek',
                        'C_1' => 'Galley 2 floor mat basah dan kotor berdebu di corner latch',
                        'E_5' => 'Carpet row 12-14 kotor noda kopi dan emergency floor escape line redup',
                        default => 'Defect inspeksi berkala',
                    },
                    'severity' => match ($key) {
                        'B_3' => 'Major',
                        'E_5' => 'Major',
                        default => 'Minor',
                    },
                    'corrective_action' => 'Lakukan cleaning menyeluruh dan penggantian item bila diperlukan sebelum departure',
                    'photo_path' => null,
                ];
            }
        }

        $service->storeAudit([
            'no_rec' => '20955',
            'schedule_type' => 'CBM',
            'objectivity' => 'BEAUTIFICATION_INSP',
            'insp_svr_no' => null,
            'plan_date' => '2026-10-26',
            'periode' => 'ID-CBM-CGK-261072',
            'provider' => 'ID',
            'ac_reg' => 'PK-LUY',
            'station' => 'CGK',
            'inspector_name' => 'deniezer',
            'inspector_id' => '240188',
            'checklist_no' => 'LG-CL-CBM-01',
            'remarks' => 'Audit beautification berkala armada Batik Air di CGK.',
            'created_by' => $userId,
        ], $evaluated1, $defects1);

        // ─────────────────────────────────────────────────────────────
        // 2. Audit PK-SJC (Super Air Jet - IU) - Sesuai Screenshot User
        // ─────────────────────────────────────────────────────────────
        $evaluated2 = [];
        foreach ($masterItems as $item) {
            $evaluated2[] = array_merge($item, [
                'implementation' => 'SAT',
                'remarks' => 'Good condition & clean',
            ]);
        }

        $service->storeAudit([
            'no_rec' => '20956',
            'schedule_type' => 'CBM',
            'objectivity' => 'BEAUTIFICATION_INSP',
            'insp_svr_no' => null,
            'plan_date' => '2026-11-02',
            'periode' => 'IU-CBM-CGK-261102',
            'provider' => 'IU',
            'ac_reg' => 'PK-SJC',
            'station' => 'CGK',
            'inspector_name' => 'Jihan Dwi Tamira',
            'inspector_id' => '241924',
            'checklist_no' => 'LG-CL-CBM-01',
            'remarks' => 'Hasil inspeksi CBM seluruh area memuaskan dan bersih tanpa defect.',
            'created_by' => $userId,
        ], $evaluated2, []);

        // ─────────────────────────────────────────────────────────────
        // 3. Audit PK-LEF (Lion Air - JT) di SUB
        // ─────────────────────────────────────────────────────────────
        $evaluated3 = [];
        $defects3 = [];

        foreach ($masterItems as $item) {
            $isUn = false;
            if ($item['category_code'] === 'D' && $item['item_no'] === 3) {
                $isUn = true;
            } elseif ($item['category_code'] === 'E' && $item['item_no'] === 6) {
                $isUn = true;
            }

            $evaluated3[] = array_merge($item, [
                'implementation' => $isUn ? 'UN' : 'SAT',
                'remarks' => $isUn ? 'Temuan defect perlu penanganan' : 'Normal',
            ]);

            if ($isUn) {
                $key = "{$item['category_code']}_{$item['item_no']}";
                $defects3[$key] = [
                    'defect_description' => match ($key) {
                        'D_3' => 'Wastafel drainase lambat dan ada kerak di sekitar keran air',
                        'E_6' => 'Armrest seat 18B kendur dan table latch seat 19C aus',
                        default => 'Defect inspeksi',
                    },
                    'severity' => 'Minor',
                    'corrective_action' => 'Unclog wastafel dan kencangkan baut armrest',
                    'photo_path' => null,
                ];
            }
        }

        $audit3 = $service->storeAudit([
            'no_rec' => '20957',
            'schedule_type' => 'CBM',
            'objectivity' => 'BEAUTIFICATION_INSP',
            'insp_svr_no' => null,
            'plan_date' => '2026-11-04',
            'periode' => 'JT-CBM-SUB-261104',
            'provider' => 'JT',
            'ac_reg' => 'PK-LEF',
            'station' => 'SUB',
            'inspector_name' => 'Budi Santoso',
            'inspector_id' => '230512',
            'checklist_no' => 'LG-CL-CBM-01',
            'remarks' => 'Surveillance berkala di Station Juanda Surabaya.',
            'created_by' => $userId,
        ], $evaluated3, $defects3);

        // Tutup 1 defect pada audit 3 sebagai contoh defect yang sudah Resolved/Closed
        $firstDefect = $audit3->defects()->first();
        if ($firstDefect) {
            $service->updateDefectStatus($firstDefect->id, 'Closed', 'Budi Santoso');
        }
    }
}
