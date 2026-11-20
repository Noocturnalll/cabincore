<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\RegistryRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmployeeFormSeeder extends Seeder
{
    /**
     * Seed controlled working forms into registry_records (module = form).
     */
    public function run(): void
    {
        $creatorId = User::first()?->id ?? null;

        $forms = [
            [
                'form_name' => 'Form Permohonan Cuti Tahunan & Izin Karyawan',
                'form_no' => 'FM-CBM-HR-001',
                'revision' => 'Rev. 02',
                'divisi' => 'Supporting',
                'link' => '/storage/forms/FM-CBM-HR-001-Form-Cuti.pdf',
                'notes' => 'Formulir resmi pengajuan cuti tahunan, cuti khusus/alasan penting, dan izin ketidakhadiran karyawan.',
            ],
            [
                'form_name' => 'Form Pengajuan & Perpanjangan Pas Bandara',
                'form_no' => 'FM-CBM-HR-002',
                'revision' => 'Rev. 03',
                'divisi' => 'Supporting',
                'link' => '/storage/forms/FM-CBM-HR-002-Pengajuan-Pas.pdf',
                'notes' => 'Formulir permohonan surat pengantar, security clearance, dan perpanjangan pas bandara tetap maupun sementara.',
            ],
            [
                'form_name' => 'Form Surat Perintah Perjalanan Dinas (SPD)',
                'form_no' => 'FM-CBM-HR-003',
                'revision' => 'Rev. 02',
                'divisi' => 'Supporting',
                'link' => '/storage/forms/FM-CBM-HR-003-Surat-Perjalanan-Dinas.pdf',
                'notes' => 'Formulir otorisasi tugas dinas luar stasiun (outstation support), estimasi akomodasi, dan uang harian.',
            ],
            [
                'form_name' => 'Form Evaluasi & Penilaian Asesmen Teknisi',
                'form_no' => 'FM-CBM-HR-004',
                'revision' => 'Rev. 01',
                'divisi' => 'Cabin',
                'link' => '/storage/forms/FM-CBM-HR-004-Evaluasi-Asesmen-Teknisi.pdf',
                'notes' => 'Lembar kerja penilaian kompetensi teknikal internal mencakup ujian teori, observasi praktik, dan wawancara.',
            ],
            [
                'form_name' => 'Form Usulan & Pendaftaran Training Mandatori',
                'form_no' => 'FM-CBM-HR-005',
                'revision' => 'Rev. 01',
                'divisi' => 'Supporting',
                'link' => '/storage/forms/FM-CBM-HR-005-Pendaftaran-Training.pdf',
                'notes' => 'Formulir pendaftaran dan persetujuan keikutsertaan pelatihan reguler, perpanjangan sertifikat, dan kursus wajib.',
            ],
            [
                'form_name' => 'Form Permohonan Mutasi & Rotasi Stasiun Kerja',
                'form_no' => 'FM-CBM-HR-006',
                'revision' => 'Rev. 01',
                'divisi' => 'Supporting',
                'link' => '/storage/forms/FM-CBM-HR-006-Permohonan-Mutasi-Stasiun.pdf',
                'notes' => 'Pengajuan perpindahan homebase kerja atau rotasi penempatan antar-stasiun bandara.',
            ],
            [
                'form_name' => 'Form Berita Acara Serah Terima APD & Alat Kerja',
                'form_no' => 'FM-CBM-HR-007',
                'revision' => 'Rev. 02',
                'divisi' => 'Supporting',
                'link' => '/storage/forms/FM-CBM-HR-007-Serah-Terima-APD.pdf',
                'notes' => 'Berita acara pendistribusian alat pelindung diri (safety shoes, vest, ear protector) dan tool kit teknisi.',
            ],
            [
                'form_name' => 'Form Pernyataan Kepatuhan Disiplin, Safety & 5R',
                'form_no' => 'FM-CBM-HR-008',
                'revision' => 'Rev. 01',
                'divisi' => 'Cabin',
                'link' => '/storage/forms/FM-CBM-HR-008-Pakta-Integritas-5R.pdf',
                'notes' => 'Pakta integritas kepatuhan keselamatan kerja di apron/hangar, jam kerja, serta standar kebersihan 5R.',
            ],
            [
                'form_name' => 'Form Checklist Inspeksi Deep Cleaning Interior',
                'form_no' => 'FM-CBM-AIC-001',
                'revision' => 'Rev. 02',
                'divisi' => 'AIEC',
                'link' => '/storage/forms/FM-CBM-AIC-001-Checklist-Deep-Cleaning.pdf',
                'notes' => 'Lembar kendali mutu dan verifikasi pekerjaan deep cleaning interior (kursi, karpet, lavatory, galley, cockpit).',
            ],
            [
                'form_name' => 'Form Work Order & Surface Prep Aircraft Painting',
                'form_no' => 'FM-CBM-PNT-001',
                'revision' => 'Rev. 01',
                'divisi' => 'Painting',
                'link' => '/storage/forms/FM-CBM-PNT-001-Work-Order-Painting.pdf',
                'notes' => 'Perintah kerja persiapan permukaan, primer, aplikasi cat bodi pesawat, dan penempelan decal livery.',
            ],
        ];

        foreach ($forms as $item) {
            $division = Division::firstOrCreate(
                ['name' => $item['divisi']],
                ['status' => 'Aktif']
            );

            $data = [
                'form_name' => $item['form_name'],
                'form_no' => $item['form_no'],
                'revision' => $item['revision'],
                'link' => $item['link'],
                'notes' => $item['notes'],
            ];

            RegistryRecord::updateOrCreate(
                [
                    'module' => 'form',
                    'title' => $item['form_name'],
                ],
                [
                    'division_id' => $division->id,
                    'data' => $data,
                    'created_by' => $creatorId,
                ]
            );
        }
    }
}
