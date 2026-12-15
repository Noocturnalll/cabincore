<?php

/**
 * Master data: daftar pilihan dan aturan dinamis yang dapat dikelola langsung dari menu Master Data.
 * Mengubah data di sini otomatis mengikuti di seluruh form, filter, dan perhitungan tanpa perlu ubah kode.
 *
 *  group    kelompok tampilan: operasional | inspeksi | hr | sistem
 *  label    judul halaman & menu
 *  subtitle keterangan singkat tempat data ini digunakan
 *  fields   attribute key => [label, type text|number|select, required, options]
 *  defaults data awal yang dibuat oleh MasterDataSeeder (code => [label, attrs])
 */
return [
    'groups' => [
        'operasional' => 'Operasional & Produksi',
        'inspeksi' => 'Inspeksi, Painting & Analitik',
        'hr' => 'HR, Roster & Workforce',
        'sistem' => 'Dokumen, Aset, Tools & Sistem',
    ],

    'types' => [
        // --- OPERASIONAL & PRODUKSI ---
        'hold_reason' => [
            'group' => 'operasional',
            'label' => 'Open Reason Codes (DJA / NSRDI / CML / DMI / WO)',
            'subtitle' => 'Daftar kode alasan wajib saat pekerjaan berstatus Open pada log DJA, NSRDI, CML, DMI, dan WO.',
            'fields' => [
                'description' => ['Keterangan singkat', 'text', false],
            ],
            'defaults' => [
                'AUTHOR' => ['Authorization / Approval', ['description' => 'Menunggu persetujuan / otorisasi']],
                'DEFFECT' => ['Defect / Technical Issue', ['description' => 'Temuan teknis / defect tambahan']],
                'GSE' => ['GSE Not Available', ['description' => 'Kendala ketersediaan GSE']],
                'IRR' => ['Irregularity / Ops Delay', ['description' => 'Perubahan jadwal / irregularity operasional']],
                'LT' => ['Limited Ground Time', ['description' => 'Waktu ground time tidak mencukupi']],
                'MP' => ['Manpower Limitation', ['description' => 'Keterbatasan personel / teknisi']],
                'NS' => ['No Spare / Material', ['description' => 'Material / suku cadang belum tersedia']],
                'NT' => ['No Tools / Equipment', ['description' => 'Peralatan kerja belum tersedia']],
                'OCT' => ['Aircraft Operational Change', ['description' => 'Perubahan rotasi / operasional pesawat']],
                'TC' => ['Technical / Task Card Pending', ['description' => 'Menunggu kelengkapan task card / teknis']],
                'WT' => ['Weather Condition', ['description' => 'Kendala cuaca di apron / lapangan']],
            ],
        ],

        'team' => [
            'group' => 'operasional',
            'label' => 'Work Teams',
            'subtitle' => 'Tim yang tampil di roster dan dashboard. "Hitung kapasitas" menentukan apakah tim masuk perhitungan man hours.',
            'fields' => [
                'capacity' => ['Hitung kapasitas', 'select', true, ['Ya', 'Tidak']],
                'division' => ['Divisi pemilik', 'text', false],
            ],
            'defaults' => [
                'CBM' => ['Cabin Maintenance', ['capacity' => 'Ya', 'division' => 'Cabin']],
                'AIEC' => ['Aircraft Interior Exterior Cleaning', ['capacity' => 'Ya', 'division' => 'AIEC']],
                'PAINTING' => ['Aircraft Painting', ['capacity' => 'Ya', 'division' => 'Painting']],
                'IRREG' => ['Team Irreg', ['capacity' => 'Ya', 'division' => 'Cabin']],
                'SUPPORTING' => ['Supporting', ['capacity' => 'Ya', 'division' => 'Supporting']],
                'PI' => ['Production Inspection', ['capacity' => 'Tidak', 'division' => '']],
                'COD' => ['Controller On Duty', ['capacity' => 'Tidak', 'division' => '']],
            ],
        ],

        'shift' => [
            'group' => 'operasional',
            'label' => 'Shifts & Effective Hours',
            'subtitle' => 'Daftar shift kerja dan jam efektif per teknisi per shift. Dipakai di Cleaning, Compliance, dan kapasitas man hours.',
            'fields' => [
                'effective_hours' => ['Jam efektif', 'number', true],
            ],
            'defaults' => [
                'PAGI' => ['Pagi', ['effective_hours' => 8]],
                'SIANG' => ['Siang', ['effective_hours' => 8]],
                'MALAM' => ['Malam', ['effective_hours' => 10]],
            ],
        ],

        'fumigation_chemical' => [
            'group' => 'operasional',
            'label' => 'Fumigation Chemicals & Vendors',
            'subtitle' => 'Pilihan bahan kimia / insektisida yang muncul di form input Fumigasi Pesawat.',
            'fields' => [
                'vendor' => ['Vendor / Supplier Default', 'text', false],
            ],
            'defaults' => [
                'PERMETHRIN_10' => ['Permethrin 10%', ['vendor' => '']],
                'DELTAMETHRIN' => ['Deltamethrin', ['vendor' => '']],
                'D_PHENOTHRIN' => ['d-Phenothrin 2% (Aerosol)', ['vendor' => '']],
                'CYPERMETHRIN' => ['Cypermethrin', ['vendor' => '']],
            ],
        ],

        'aircraft_type' => [
            'group' => 'operasional',
            'label' => 'Aircraft Types (Fleet Types)',
            'subtitle' => 'Daftar tipe armada pesawat untuk dropdown Manual Reference (AMM/IPC/CMM) dan filter armada.',
            'fields' => [],
            'defaults' => [
                'B737' => ['B737', []],
                'B737-7' => ['B737-7 / MAX 7', []],
                'B737-800' => ['B737-800', []],
                'B737-800NG' => ['B737-800NG', []],
                'B737-900ER' => ['B737-900ER', []],
                'B737-MAX' => ['B737-MAX', []],
                'B737-MAX-8' => ['B737-MAX 8', []],
                'B737-MAX-9' => ['B737-MAX 9', []],
                'A320' => ['A320', []],
                'A320-NEO' => ['A320 NEO', []],
                'A330' => ['A330', []],
                'A330-300' => ['A330-300', []],
                'A330-900NEO' => ['A330-900neo', []],
                'ATR72' => ['ATR 72-500/600', []],
                'C172' => ['Cessna 172', []],
                'BE58' => ['Beechcraft Baron 58', []],
                'GENERAL' => ['General / All Fleet', []],
            ],
        ],

        'cleaning_type' => [
            'group' => 'operasional',
            'label' => 'Aircraft Cleaning Types (AIEC)',
            'subtitle' => 'Pilihan jenis pekerjaan cleaning pada AC Healthy dan Daily Reporting AIEC.',
            'fields' => [],
            'defaults' => [
                'Transit' => ['Transit', []],
                'General' => ['General', []],
                'GCI' => ['GCI (General Interior)', []],
                'GCE' => ['GCE (General Exterior)', []],
                'DCI' => ['DCI (Deep Interior)', []],
                'DCE' => ['DCE (Deep Exterior)', []],
            ],
        ],

        'maintenance_doc_type' => [
            'group' => 'operasional',
            'label' => 'Maintenance Document Types (Log & Painting)',
            'subtitle' => 'Pilihan tipe dokumen referensi pada Painting Daily Report dan form Daily Reporting.',
            'fields' => [],
            'defaults' => [
                'CML' => ['CML', []],
                'NSRDIL' => ['NSRDIL', []],
                'AFML' => ['AFML', []],
                'WO' => ['WO', []],
                'DMI' => ['DMI', []],
                'MDDR' => ['MDDR', []],
                'JOBCARD' => ['JOBCARD', []],
            ],
        ],

        'aircraft_ops_status' => [
            'group' => 'operasional',
            'label' => 'Aircraft Operational Status (RON / AOG / Transit)',
            'subtitle' => 'Pilihan status pesawat saat pekerjaan di Daily Reporting Painting dan AIEC.',
            'fields' => [],
            'defaults' => [
                'RON' => ['RON', []],
                'STANDBY' => ['STANDBY', []],
                'AOG' => ['AOG', []],
                'TRANSIT' => ['TRANSIT', []],
                'MAINTENANCE' => ['MAINTENANCE', []],
            ],
        ],

        'ppo_slot' => [
            'group' => 'operasional',
            'label' => 'PPO Schedule Slots (Painting)',
            'subtitle' => 'Pilihan slot waktu pengerjaan jadwal Paint Peel Off (PPO).',
            'fields' => [],
            'defaults' => [
                'Night Transit' => ['Night Transit (RON)', []],
                'Day Ground Time' => ['Day Ground Time', []],
                'Hangar Check' => ['Hangar Check', []],
            ],
        ],

        'kpi_target' => [
            'group' => 'operasional',
            'label' => 'Daily Closed Targets',
            'subtitle' => 'Target NSRDI/WO closed per hari per station dan AOC. Kode: STATION-AOC, contoh CGK-JT.',
            'fields' => [
                'station' => ['Station', 'text', true],
                'aoc' => ['AOC', 'text', true],
                'target' => ['Target / hari', 'number', true],
            ],
            'defaults' => [],
        ],

        // --- INSPEKSI, PAINTING & ANALITIK ---
        'surveyor' => [
            'group' => 'inspeksi',
            'label' => 'Inspection Surveyors (ACSC)',
            'subtitle' => 'Daftar nama surveyor yang muncul pada form Aircraft Cabin Surveillance (ACSC). Tambah atau nonaktifkan langsung di sini.',
            'fields' => [
                'station' => ['Base Station', 'text', false],
            ],
            'defaults' => [
                'DILA' => ['Dila', ['station' => 'CGK']],
                'DINA' => ['Dina', ['station' => 'CGK']],
                'FAJAR' => ['Fajar', ['station' => 'CGK']],
                'DODI' => ['Dodi', ['station' => 'CGK']],
                'ARFI' => ['Arfi', ['station' => 'CGK']],
                'IQBAL' => ['Iqbal', ['station' => 'CGK']],
                'DENI' => ['Deni', ['station' => 'CGK']],
                'JIHAN' => ['Jihan', ['station' => 'CGK']],
            ],
        ],

        'painting_area' => [
            'group' => 'inspeksi',
            'label' => 'Painting Areas (PPO)',
            'subtitle' => 'Pilihan area eksterior pesawat pada modul jadwal Paint Peel Off (PPO).',
            'fields' => [],
            'defaults' => [
                'RADOME' => ['Radome', []],
                'ENGINE_COWLING' => ['Engine Cowling', []],
                'WING_TIP' => ['Wing Tip / Winglet', []],
                'LEADING_EDGE' => ['Leading Edge', []],
                'PAX_DOOR' => ['Passenger Door Surround', []],
                'CARGO_DOOR' => ['Cargo Door Surround', []],
                'VERTICAL_STAB' => ['Vertical Stabilizer / Rudder', []],
                'FUSELAGE_BELLY' => ['Fuselage / Belly Fairing', []],
                'OTHER' => ['Other / General', []],
            ],
        ],

        'painting_category' => [
            'group' => 'inspeksi',
            'label' => 'Painting Work Categories',
            'subtitle' => 'Kategori jenis pekerjaan painting yang muncul di form Daily Reporting.',
            'fields' => [],
            'defaults' => [
                'PPO' => ['Paint Peel Off (PPO)', []],
                'LIVERY' => ['Livery & Exterior Marking', []],
                'PLACARDS' => ['Placards & Signage', []],
                'TOUCH_UP' => ['Paint Touch Up', []],
                'INTERIOR_PAINT' => ['Interior Painting', []],
                'REPAINT' => ['Repaint / General Paint', []],
            ],
        ],

        'pn_issue_category' => [
            'group' => 'inspeksi',
            'label' => 'P/N Issue Categories (P/N Investigate)',
            'subtitle' => 'Pilihan jenis kendala Part Number pada modul Investigasi P/N.',
            'fields' => [],
            'defaults' => [
                'MISSING_EMRO' => ['Missing P/N on EMRO', []],
                'NOT_IN_INVENTORY' => ['P/N Not in EMRO Inventory Query', []],
                'PN_MISMATCH' => ['P/N Mismatch with Required Part', []],
                'NSRDI_INVESTIGATE' => ['NSRDI Status Investigate', []],
                'ALTERNATIVE_PN' => ['Alternative / Interchangeable P/N Validation', []],
            ],
        ],

        'defect_alias' => [
            'group' => 'inspeksi',
            'label' => 'Top Defect & Area Grouping Rules',
            'subtitle' => 'Kata kunci tambahan untuk mengelompokkan nama defect & bagian pesawat di grafik Top 10-15 Defects by AOC. Pisahkan kata kunci dengan koma.',
            'fields' => [
                'area' => ['Bagian / Area Pesawat', 'select', true, ['Seat', 'Window & Blind', 'Lavatory', 'Galley', 'Ceiling & Bin', 'Sidewall & Floor', 'Door & Slide', 'Lighting & PSU', 'Placard & Safety', 'IFE & Cabin Sys', 'Cockpit', 'Exterior & Paint', 'Lainnya']],
                'keywords' => ['Kata kunci (pisahkan koma)', 'text', true],
            ],
            'defaults' => [],
        ],

        'inspection_area_dept' => [
            'group' => 'inspeksi',
            'label' => 'Inspection Areas / Departments (Production Surveillance)',
            'subtitle' => 'Pilihan area / departemen temuan pada modul Production Surveillance.',
            'fields' => [],
            'defaults' => [
                'CABIN' => ['CABIN', []],
                'COCKPIT' => ['COCKPIT', []],
                'GALLEYS' => ['GALLEYS', []],
                'LAVATORIES' => ['LAVATORIES', []],
                'DOORS' => ['DOORS', []],
                'EXTERIOR' => ['EXTERIOR', []],
                'OTHERS' => ['OTHERS', []],
            ],
        ],

        'self_audit_objectivity' => [
            'group' => 'inspeksi',
            'label' => 'Inspection Objectivity (Self Audit)',
            'subtitle' => 'Pilihan tujuan / objektivitas pada form input Self Audit.',
            'fields' => [],
            'defaults' => [
                'BEAUTIFICATION_INSP' => ['BEAUTIFICATION_INSP', []],
                'SELF_AUDIT' => ['SELF_AUDIT', []],
                'PRE_FLIGHT' => ['PRE_FLIGHT', []],
                'SHIFT_CHECK' => ['SHIFT_CHECK', []],
            ],
        ],

        // --- HR, ROSTER & WORKFORCE ---
        'attendance_status' => [
            'group' => 'hr',
            'label' => 'Attendance Statuses',
            'subtitle' => 'Kode status yang dikenali impor presensi dan roster, beserta kelompoknya untuk perhitungan disiplin.',
            'fields' => [
                'group' => ['Kelompok', 'select', true, ['hadir', 'sakit', 'cuti', 'izin', 'alpa', 'libur', 'training']],
            ],
            'defaults' => [
                'H' => ['Hadir', ['group' => 'hadir']],
                'S' => ['Sakit', ['group' => 'sakit']],
                'C' => ['Cuti', ['group' => 'cuti']],
                'I' => ['Izin', ['group' => 'izin']],
                'A' => ['Alpa (tanpa keterangan)', ['group' => 'alpa']],
                'OFF' => ['Libur', ['group' => 'libur']],
                'P00' => ['Training', ['group' => 'training']],
                'ASM' => ['Assessment', ['group' => 'training']],
            ],
        ],

        'attendance_rule' => [
            'group' => 'hr',
            'label' => 'Discipline Rules',
            'subtitle' => 'Ambang batas penilaian presensi. Ubah nilai di sini tanpa mengubah program.',
            'fields' => [
                'value' => ['Nilai', 'number', true],
                'unit' => ['Satuan', 'text', false],
            ],
            'defaults' => [
                'LATE_TOLERANCE_MIN' => ['Toleransi terlambat', ['value' => 10, 'unit' => 'menit']],
                'LATE_MAX_PER_MONTH' => ['Terlambat dianggap sering bila lebih dari', ['value' => 3, 'unit' => 'kali / bulan']],
                'SICK_MAX_PER_MONTH' => ['Sakit dianggap terlalu banyak bila lebih dari', ['value' => 3, 'unit' => 'hari / bulan']],
                'LEAVE_MAX_PER_MONTH' => ['Cuti dianggap terlalu banyak bila lebih dari', ['value' => 5, 'unit' => 'hari / bulan']],
                'DILIGENT_MIN_PERCENT' => ['Rajin: hadir tepat waktu minimal', ['value' => 97, 'unit' => '% dari hari kerja']],
                'EARLY_LEAVE_TOLERANCE_MIN' => ['Toleransi pulang lebih awal', ['value' => 10, 'unit' => 'menit']],
            ],
        ],

        'hr_entity' => [
            'group' => 'hr',
            'label' => 'Employee Companies / Entities',
            'subtitle' => 'Pilihan entity perusahaan pada Data Pegawai dan Dokumen PAS.',
            'fields' => [],
            'defaults' => [
                'BAT' => ['BAT (Batam Aero Technic)', []],
                'AAS' => ['AAS (Angkasa Aviation Services)', []],
            ],
        ],

        'employment_type' => [
            'group' => 'hr',
            'label' => 'Employee Contract Types',
            'subtitle' => 'Pilihan jenis ikatan kerja pada Data Pegawai.',
            'fields' => [],
            'defaults' => [
                'PKWT' => ['PKWT (Kontrak)', []],
                'PKWTT' => ['PKWTT (Tetap)', []],
            ],
        ],

        'pas_area_code' => [
            'group' => 'hr',
            'label' => 'Airport Pass Area Codes',
            'subtitle' => 'Daftar kode area PAS Bandara untuk validasi dan pembacaan impor HR.',
            'fields' => [],
            'defaults' => [
                'PU' => ['PU - Publik / Umum', []],
                'AD' => ['AD - Apron / Airside Domestic', []],
                'BD' => ['BD - Baggage / Building Domestic', []],
                'A' => ['A - Area A (Apron)', []],
                'B' => ['B - Area B (Terminal)', []],
                'P' => ['P - Area P (Parkir / Perimeter)', []],
            ],
        ],

        'workforce_category' => [
            'group' => 'hr',
            'label' => 'Request Categories (SPD, Assessment & Training)',
            'subtitle' => 'Pilihan kategori saat membuat pengajuan SPD, Assessment, atau Training.',
            'fields' => [
                'module' => ['Modul', 'select', true, ['spd', 'assessment', 'training']],
            ],
            'defaults' => [
                'SPD_OPS' => ['Operational Support', ['module' => 'spd']],
                'SPD_AUDIT' => ['Station Audit', ['module' => 'spd']],
                'SPD_AOG' => ['AOG / Recovery', ['module' => 'spd']],
                'SPD_TRN' => ['Training Travel', ['module' => 'spd']],
                'SPD_MEET' => ['Coordination / Meeting', ['module' => 'spd']],
                'SPD_OTHER' => ['Other', ['module' => 'spd']],
                'ASM_INT' => ['Internal Assessment', ['module' => 'assessment']],
                'ASM_HC' => ['HC Assessment', ['module' => 'assessment']],
                'ASM_PRAC' => ['Practical Skill Test', ['module' => 'assessment']],
                'ASM_AUTH' => ['Authorization / License', ['module' => 'assessment']],
                'ASM_PROMO' => ['Promotion Evaluation', ['module' => 'assessment']],
                'ASM_OTHER' => ['Other', ['module' => 'assessment']],
                'TRN_MAND' => ['Mandatory Recurrent', ['module' => 'training']],
                'TRN_TECH' => ['Technical Qualification', ['module' => 'training']],
                'TRN_HF' => ['Human Factors & SMS', ['module' => 'training']],
                'TRN_LEAD' => ['Leadership & Management', ['module' => 'training']],
                'TRN_EXT' => ['External Certification', ['module' => 'training']],
                'TRN_OTHER' => ['Other', ['module' => 'training']],
            ],
        ],

        'spd_transport_mode' => [
            'group' => 'hr',
            'label' => 'SPD Transport Modes',
            'subtitle' => 'Pilihan transportasi saat mengajukan Surat Perjalanan Dinas (SPD).',
            'fields' => [],
            'defaults' => [
                'FLIGHT' => ['Flight', []],
                'COMPANY_CAR' => ['Company Car', []],
                'TRAIN' => ['Train', []],
                'BUS' => ['Bus', []],
                'FERRY' => ['Ferry', []],
                'OTHER' => ['Other', []],
            ],
        ],

        'resign_reason' => [
            'group' => 'hr',
            'label' => 'Employee Resignation Reasons',
            'subtitle' => 'Pilihan alasan pengunduran diri pada pencatatan HR & Attendance.',
            'fields' => [],
            'defaults' => [
                'NEW_JOB' => ['New employment opportunity', []],
                'RELOCATION' => ['Relocation', []],
                'EDUCATION' => ['Continuing education', []],
                'PERSONAL' => ['Personal / family reason', []],
                'HEALTH' => ['Health reason', []],
                'CONTRACT_END' => ['Contract ended', []],
                'RETIREMENT' => ['Retirement', []],
            ],
        ],

        'training_category' => [
            'group' => 'hr',
            'label' => 'Training Certificate Categories',
            'subtitle' => 'Pilihan kategori sertifikat pelatihan pada Employee Database dan modul Training.',
            'fields' => [],
            'defaults' => [
                'Mandatory Training' => ['Mandatory Training', []],
                'Type Rating & Systems' => ['Type Rating & Systems', []],
                'Additional Training' => ['Additional Training', []],
            ],
        ],

        'assessment_grade' => [
            'group' => 'hr',
            'label' => 'Assessment Grades',
            'subtitle' => 'Daftar pilihan grade penilaian pada modul Assessment dan Employee Database.',
            'fields' => [],
            'defaults' => [
                'A' => ['Grade A', []],
                'B' => ['Grade B', []],
                'C' => ['Grade C', []],
                'D' => ['Grade D', []],
                'E' => ['Grade E', []],
            ],
        ],

        // --- DOKUMEN, ASET, TOOLS & SISTEM ---
        'manual_doc_type' => [
            'group' => 'sistem',
            'label' => 'Manual Document Types (AMM / IPC / CMM)',
            'subtitle' => 'Pilihan jenis dokumen teknis PDF pada halaman Manual Reference.',
            'fields' => [],
            'defaults' => [
                'AMM' => ['AMM - Aircraft Maintenance Manual', []],
                'IPC' => ['IPC - Illustrated Parts Catalog', []],
                'CMM' => ['CMM - Component Maintenance Manual', []],
                'SRM' => ['SRM - Structural Repair Manual', []],
                'SB' => ['SB - Service Bulletin', []],
                'OTHER' => ['Other Technical Manual', []],
            ],
        ],

        'document_category' => [
            'group' => 'sistem',
            'label' => 'Document Center Categories (CMPM & SOP)',
            'subtitle' => 'Kategori dokumen pada menu CMPM & SOP Documents.',
            'fields' => [],
            'defaults' => [
                'TEMPLATE' => ['Template Excel', []],
                'SOP' => ['SOP & Panduan', []],
                'CMPM' => ['CMPM', []],
                'REGULASI' => ['Regulasi', []],
                'LAINNYA' => ['Lainnya', []],
            ],
        ],

        'tool_category' => [
            'group' => 'sistem',
            'label' => 'Tools & Equipment Categories',
            'subtitle' => 'Kategori peralatan kerja pada modul Tools & Equipment.',
            'fields' => [],
            'defaults' => [
                'HAND_TOOLS' => ['Hand Tools', []],
                'POWER_TOOLS' => ['Power Tools', []],
                'GSE' => ['GSE / Ground Support', []],
                'MEASURING' => ['Measuring & Calibration', []],
                'CONSUMABLE' => ['Consumable', []],
                'SAFETY' => ['Safety / PPE', []],
                'OTHER' => ['Other', []],
            ],
        ],

        'asset_category' => [
            'group' => 'sistem',
            'label' => 'Asset Categories',
            'subtitle' => 'Pengelompokan asset (Stretcher, GSE, Tools, APD, IT, ...).',
            'fields' => [],
            'defaults' => [
                'STRETCHER' => ['Stretcher (tandu pesawat)', []],
                'GSE' => ['Ground Support Equipment', []],
                'TOOLS' => ['Tools', []],
                'APD' => ['Alat Pelindung Diri', []],
                'CHEMICAL' => ['Chemical & Consumable', []],
                'IT' => ['Perangkat IT', []],
                'GENERAL' => ['General / Umum', []],
            ],
        ],

        'asset_condition' => [
            'group' => 'sistem',
            'label' => 'Asset Conditions',
            'subtitle' => 'Kondisi yang dipilih saat mendata asset. "Bisa dipinjamkan" menentukan apakah asset ikut dihitung tersedia.',
            'fields' => [
                'available' => ['Bisa dipinjamkan', 'select', true, ['Ya', 'Tidak']],
            ],
            'defaults' => [
                'GOOD' => ['Baik (Good)', ['available' => 'Ya']],
                'UNDER REPAIR' => ['Perlu Perbaikan (Under Repair)', ['available' => 'Tidak']],
                'BAD' => ['Rusak (Bad)', ['available' => 'Tidak']],
                'LOST' => ['Hilang (Lost)', ['available' => 'Tidak']],
            ],
        ],

        'asset_maintenance_type' => [
            'group' => 'sistem',
            'label' => 'Asset Maintenance Types',
            'subtitle' => 'Pilihan jenis pekerjaan pemeliharaan pada modul Asset Data & Asset Tracking.',
            'fields' => [],
            'defaults' => [
                'CORRECTIVE' => ['Corrective', []],
                'PREVENTIVE' => ['Preventive', []],
                'UPGRADE' => ['Upgrade', []],
                'CALIBRATION' => ['Kalibrasi', []],
            ],
        ],

        'ims_location_type' => [
            'group' => 'sistem',
            'label' => 'IMS Storage Location Types',
            'subtitle' => 'Pilihan tipe lokasi gudang / rak pada Master Lokasi IMS.',
            'fields' => [],
            'defaults' => [
                'warehouse' => ['Warehouse', []],
                'rack' => ['Rak', []],
                'shelf' => ['Shelf', []],
                'repair_area' => ['Repair Area', []],
                'quarantine' => ['Quarantine', []],
            ],
        ],

        'operational_rule' => [
            'group' => 'sistem',
            'label' => 'Operational Scoring & Threshold Rules',
            'subtitle' => 'Parameter angka sistem (penalti defect ACSC, batas grade A/B/C, threshold pencocokan ICT, dan peringatan masa berlaku HR).',
            'fields' => [
                'value' => ['Nilai', 'number', true],
                'unit' => ['Satuan', 'text', false],
            ],
            'defaults' => [
                'ACSC_DEFECT_PENALTY' => ['ACSC: Pengurangan nilai per open defect', ['value' => 2, 'unit' => 'poin']],
                'ACSC_MAX_PHOTOS' => ['ACSC: Maksimal foto per defect', ['value' => 3, 'unit' => 'foto']],
                'ACSC_GRADE_A' => ['ACSC: Batas minimal Grade A', ['value' => 90, 'unit' => 'skor']],
                'ACSC_GRADE_B' => ['ACSC: Batas minimal Grade B', ['value' => 80, 'unit' => 'skor']],
                'ACSC_GRADE_C' => ['ACSC: Batas minimal Grade C', ['value' => 60, 'unit' => 'skor']],
                'ICT_MATCH_THRESHOLD' => ['ICT PI: Kemiripan minimal dianggap cocok', ['value' => 85, 'unit' => '%']],
                'ICT_HINT_THRESHOLD' => ['ICT PI: Kemiripan minimal tampil petunjuk', ['value' => 70, 'unit' => '%']],
                'ICT_LOOKBACK_DAYS' => ['ICT PI: Rentang hari cek dokumen mundur', ['value' => 3, 'unit' => 'hari']],
                'KPI_MAX_JOB_HOURS' => ['KPI Man Hours: Batas jam maksimal 1 pekerjaan', ['value' => 14, 'unit' => 'jam']],
                'HR_PASSPORT_WARN_MONTHS' => ['HR: Peringatan masa berlaku Paspor', ['value' => 6, 'unit' => 'bulan']],
                'HR_DEFAULT_WARN_MONTHS' => ['HR: Peringatan Kontrak / ID / Training / Assessment', ['value' => 3, 'unit' => 'bulan']],
            ],
        ],

        'integration' => [
            'group' => 'sistem',
            'label' => 'Integration Settings',
            'subtitle' => 'Saklar sinkronisasi otomatis. "Ya" = hasil sheet langsung diterapkan; "Tidak" = menunggu konfirmasi di Laporan Leader.',
            'fields' => [
                'value' => ['Nilai', 'select', true, ['Ya', 'Tidak']],
            ],
            'defaults' => [
                'AUTO_APPLY_CBM_CLOSING' => ['Terapkan otomatis closing CBM dari sheet', ['value' => 'Tidak']],
            ],
        ],
    ],
];
