<?php

namespace Database\Seeders;

use App\Models\JobCategory;
use Illuminate\Database\Seeder;

class JobCategorySeeder extends Seeder
{
    /**
     * Seed job categories for all active divisions.
     */
    public function run(): void
    {
        $categories = [
            // Cabin Division
            ['kode' => 'CBM-SEAT', 'nama' => 'Seat & Upholstery Maintenance', 'divisi' => 'Cabin', 'aktif' => true],
            ['kode' => 'CBM-LAV',  'nama' => 'Lavatory System & Module', 'divisi' => 'Cabin', 'aktif' => true],
            ['kode' => 'CBM-GAL',  'nama' => 'Galley System & Compartment', 'divisi' => 'Cabin', 'aktif' => true],
            ['kode' => 'CBM-EMG',  'nama' => 'Emergency Equipment & Life Vest', 'divisi' => 'Cabin', 'aktif' => true],
            ['kode' => 'CBM-LIN',  'nama' => 'Sidewall & Ceiling Lining', 'divisi' => 'Cabin', 'aktif' => true],
            ['kode' => 'CBM-FLR',  'nama' => 'Flooring & Carpet Replacement', 'divisi' => 'Cabin', 'aktif' => true],
            ['kode' => 'CBM-OVR',  'nama' => 'Overhead Bin & PSU Inspection', 'divisi' => 'Cabin', 'aktif' => true],
            ['kode' => 'CBM-WND',  'nama' => 'Cabin Window & Shade Repair', 'divisi' => 'Cabin', 'aktif' => true],

            // AIEC Division
            ['kode' => 'AIC-DCI',  'nama' => 'Deep Cleaning Interior', 'divisi' => 'AIEC', 'aktif' => true],
            ['kode' => 'AIC-DCE',  'nama' => 'Deep Cleaning Exterior', 'divisi' => 'AIEC', 'aktif' => true],
            ['kode' => 'AIC-GCI',  'nama' => 'General Cleaning Interior', 'divisi' => 'AIEC', 'aktif' => true],
            ['kode' => 'AIC-GCE',  'nama' => 'General Cleaning Exterior', 'divisi' => 'AIEC', 'aktif' => true],
            ['kode' => 'AIC-TRN',  'nama' => 'Transit Cleaning', 'divisi' => 'AIEC', 'aktif' => true],
            ['kode' => 'AIC-DBI',  'nama' => 'Disinfection & Bug Treatment', 'divisi' => 'AIEC', 'aktif' => true],

            // Painting Division
            ['kode' => 'PNT-EXT',  'nama' => 'Exterior Touch-Up & Stencil', 'divisi' => 'Painting', 'aktif' => true],
            ['kode' => 'PNT-COR',  'nama' => 'Corrosion Treatment & Primer', 'divisi' => 'Painting', 'aktif' => true],
            ['kode' => 'PNT-DEC',  'nama' => 'Aircraft Decal & Livery Application', 'divisi' => 'Painting', 'aktif' => true],
            ['kode' => 'PNT-SEA',  'nama' => 'Aerodynamic Sealant Application', 'divisi' => 'Painting', 'aktif' => true],

            // Finishing Division
            ['kode' => 'FIN-PLT',  'nama' => 'Placard Replacement & Marking', 'divisi' => 'Finishing', 'aktif' => true],
            ['kode' => 'FIN-POL',  'nama' => 'Brightwork & Metal Polishing', 'divisi' => 'Finishing', 'aktif' => true],
            ['kode' => 'FIN-DET',  'nama' => 'Final Detailing & Cabin Clearance', 'divisi' => 'Finishing', 'aktif' => true],

            // Supporting Division
            ['kode' => 'SUP-LOG',  'nama' => 'Spare Parts & Consumable Dispatch', 'divisi' => 'Supporting', 'aktif' => true],
            ['kode' => 'SUP-STR',  'nama' => 'Stretcher Unit Installation & Handling', 'divisi' => 'Supporting', 'aktif' => true],
            ['kode' => 'SUP-GSE',  'nama' => 'Ground Support Equipment Readiness', 'divisi' => 'Supporting', 'aktif' => true],
        ];

        foreach ($categories as $cat) {
            JobCategory::updateOrCreate(
                ['kode' => $cat['kode']],
                $cat
            );
        }
    }
}
