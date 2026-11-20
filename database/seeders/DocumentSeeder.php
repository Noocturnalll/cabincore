<?php

namespace Database\Seeders;

use App\Models\Document;
use Illuminate\Database\Seeder;

class DocumentSeeder extends Seeder
{
    /**
     * Seed technical documents and manuals.
     */
    public function run(): void
    {
        $docs = [
            [
                'title' => 'Cabin Maintenance Procedures Manual (CMPM) Revision 16',
                'category' => 'cmpm',
                'file_path' => 'documents/CMPM-Rev-16-Cabin-Procedures.pdf',
                'file_size' => 1024 * 1024 * 8, // 8 MB
                'file_extension' => 'pdf',
            ],
            [
                'title' => 'Standard Operating Procedure - Passenger Seat Refurbishment & Re-pitch',
                'category' => 'sop',
                'file_path' => 'documents/SOP-CBM-001-Seat-Refurbishment.pdf',
                'file_size' => 1024 * 1024 * 3, // 3 MB
                'file_extension' => 'pdf',
            ],
            [
                'title' => 'Standard Operating Procedure - Deep Cleaning Interior Aircraft Sanitization',
                'category' => 'sop',
                'file_path' => 'documents/SOP-AIC-002-Deep-Cleaning-Interior.pdf',
                'file_size' => 1024 * 1024 * 4, // 4 MB
                'file_extension' => 'pdf',
            ],
            [
                'title' => 'Standard Operating Procedure - Aircraft Exterior Painting Surface Preparation',
                'category' => 'sop',
                'file_path' => 'documents/SOP-PNT-003-Surface-Prep-Painting.pdf',
                'file_size' => 1024 * 1024 * 5, // 5 MB
                'file_extension' => 'pdf',
            ],
            [
                'title' => 'Standard Operating Procedure - Emergency Stretcher Kit Installation Protocol',
                'category' => 'sop',
                'file_path' => 'documents/SOP-SUP-004-Stretcher-Installation.pdf',
                'file_size' => 1024 * 1024 * 2, // 2 MB
                'file_extension' => 'pdf',
            ],
            [
                'title' => 'Template Master Roster & Manpower Planning Excel',
                'category' => 'template',
                'file_path' => 'documents/Template-Master-Roster-Manpower.xlsx',
                'file_size' => 1024 * 450, // 450 KB
                'file_extension' => 'xlsx',
            ],
            [
                'title' => 'Template Log Harian Laporan Leader Produksi CBM',
                'category' => 'template',
                'file_path' => 'documents/Template-Laporan-Leader-Produksi.xlsx',
                'file_size' => 1024 * 380, // 380 KB
                'file_extension' => 'xlsx',
            ],
            [
                'title' => 'Civil Aviation Safety Regulations (CASR) Part 145 - Approved Maintenance Organizations',
                'category' => 'regulasi',
                'file_path' => 'documents/CASR-Part-145-Maintenance-Org.pdf',
                'file_size' => 1024 * 1024 * 6, // 6 MB
                'file_extension' => 'pdf',
            ],
            [
                'title' => 'DKPPU Staff Instruction - Airworthiness Directive Cabin Interior Safety Standards',
                'category' => 'regulasi',
                'file_path' => 'documents/DKPPU-Cabin-Interior-Standards.pdf',
                'file_size' => 1024 * 1024 * 3, // 3 MB
                'file_extension' => 'pdf',
            ],
            [
                'title' => 'Panduan Keselamatan Kerja di Apron dan Penggunaan Alat Pelindung Diri (APD)',
                'category' => 'lainnya',
                'file_path' => 'documents/Panduan-K3-Apron-APD.pdf',
                'file_size' => 1024 * 1024 * 2, // 2 MB
                'file_extension' => 'pdf',
            ],
        ];

        foreach ($docs as $doc) {
            Document::firstOrCreate(
                ['title' => $doc['title']],
                $doc
            );
        }
    }
}
