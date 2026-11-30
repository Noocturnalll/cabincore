# Rencana Implementasi: Modul Self Audit (Standar Form LG-CL-CBM-01) Terintegrasi Finding ICT & Riwayat Detail

Berdasarkan format dokumen resmi Lion Group **`LG-CL-CBM-01`** dan antarmuka sistem *CBM Surveillance & Inspection* yang dilampirkan oleh pengguna, dokumen ini memuat rencana spesifikasi teknis dan implementasi lengkap modul Self Audit.

---

## 1. Spesifikasi Format & Struktur Data (Form LG-CL-CBM-01)

### A. Header Metadata Audit (Sesuai Form CBM Surveillance)
Setiap sesi audit mencatat field-field standar operasional:
- **`no_rec`** : Nomor record audit (auto-generated sequential number, e.g. `20955` atau `SA-202611-001`).
- **`schedule_type`** : Tipe jadwal inspeksi (default: `CBM`).
- **`objectivity`** : Tujuan inspeksi (dropdown: `BEAUTIFICATION_INSP`, `SELF_AUDIT`, `PRE_FLIGHT`, `SHIFT_CHECK`).
- **`insp_svr_no`** : Nomor surat/referensi surveillance inspector (opsional).
- **`date` / `plan_date`** : Tanggal pelaksanaan audit (`YYYY-MM-DD`).
- **`periode`** : Periode bulan/tahun audit (e.g. `202611` / Q4).
- **`provider`** : Operator / AOC penerbangan (`JT` Lion Air, `ID` Batik Air, `IU` Super Air Jet, `IW` Wings Air).
- **`ac_reg`** : Registrasi pesawat (`PK-LUY`, `PK-SJC`, dll).
- **`station`** : Stasiun bandara pangkalan audit (`CGK`, `SUB`, `DPS`, `BTH`, `KNO`, dll).
- **`inspector_name`** : Nama teknisi / auditor pemeriksa (e.g. `Jihan Dwi Tamira`).
- **`inspector_id`** : ID karyawan / nomor lisensi teknisi (e.g. `241924`).
- **`auditee_contact`** : Kontak auditee / lead lapangan yang disurvei.
- **`checklist_no`** : Nomor standar dokumen: **`LG-CL-CBM-01`**.
- **`score`** : Persentase skor kepatuhan (perhitungan rasio SAT terhadap total checkpoint aktif).
- **`total_findings`** : Total temuan defect / unsatisfied (`UN`) yang dipublikasikan ke ICT.
- **`owner` / `performed_by`** : Akun pengguna / personel yang menginput.

---

### B. Master 23 Checkpoint Checklist (5 Kategori Resmi)

Sesuai dokumen PDF resmi `LG-CL-CBM-01`, daftar item checklist terdiri dari **23 item** terbagi dalam 5 kategori:

| Kategori | No | Detail Activity / Item Pemeriksaan | Nilai Evaluasi |
|---|:---:|---|:---:|
| **A. GENERAL EXTERIOR AREA** | 1 | Ensure the Placard and Marking are readable. | `SAT` / `UN` / `N/A` / `NP` |
| | 2 | Ensure the Aircraft Fuselage Area is clean and satisfied. | `SAT` / `UN` / `N/A` / `NP` |
| | 3 | Ensure the Nose Landing Gear Door and Main Landing Gear Door are clean and satisfied. | `SAT` / `UN` / `N/A` / `NP` |
| **B. COCKPIT AREA** | 1 | Ensure the cockpit area is clean and satisfied. | `SAT` / `UN` / `N/A` / `NP` |
| | 2 | Ensure the Placard and Marking are readable. | `SAT` / `UN` / `N/A` / `NP` |
| | 3 | Ensure the seat belt, seat cover, cockpit sun shade and table (if any) are clean and satisfied. | `SAT` / `UN` / `N/A` / `NP` |
| | 4 | Ensure that Cockpit Emergency Equipment are Available and valid such as: oxygen, axe, fire extinguisher, live vest, flashlight, gloves, cockpit medical kit. | `SAT` / `UN` / `N/A` / `NP` |
| **C. GALLEY AREA** | 1 | Ensure the galley area is clean and satisfied. | `SAT` / `UN` / `N/A` / `NP` |
| | 2 | Ensure the Placard and Marking are readable. | `SAT` / `UN` / `N/A` / `NP` |
| | 3 | Ensure all cabinet galley can latch properly. | `SAT` / `UN` / `N/A` / `NP` |
| | 4 | Ensure all trolley can movement satisfy. | `SAT` / `UN` / `N/A` / `NP` |
| **D. LAVATORY AREA** | 1 | Ensure the lavatory area is clean, has a good smell and is satisfied. | `SAT` / `UN` / `N/A` / `NP` |
| | 2 | Ensure the Placard and Marking are readable. | `SAT` / `UN` / `N/A` / `NP` |
| | 3 | Ensure the Wastafel is clean and not clog. | `SAT` / `UN` / `N/A` / `NP` |
| | 4 | Ensure the toilet including the flapper is clean and satisfied. | `SAT` / `UN` / `N/A` / `NP` |
| **E. CABIN AREA** | 1 | Ensure the cabin area are clean and satisfied. | `SAT` / `UN` / `N/A` / `NP` |
| | 2 | Ensure the All Safety Instruction, Placard and Marking are readable. | `SAT` / `UN` / `N/A` / `NP` |
| | 3 | Ensure the lighting cabin area is satisfied. | `SAT` / `UN` / `N/A` / `NP` |
| | 4 | Ensure of Flight Attendant's Seat, and seat belt are clean and can work properly. | `SAT` / `UN` / `N/A` / `NP` |
| | 5 | Ensure the cabin floor, carpet, and emergency line are clean and satisfied. | `SAT` / `UN` / `N/A` / `NP` |
| | 6 | Ensure Passenger seats for conditions such as seat belt harness, armrest, table, fasten seat belt sign & light, cabin lighting, and window screen shade are clean and work properly. | `SAT` / `UN` / `N/A` / `NP` |
| | 7 | Ensure the passenger overhead baggage compartment has a readable Weight Limitation Placard (if any) and door can proper Latching. | `SAT` / `UN` / `N/A` / `NP` |
| | 8 | Do check of Cabin emergency Equipment such as flashlight, first aid kit, portable oxygen bottle, megaphone (VUT & Ops), fire extinguisher, safety briefing card, emergency exit sign & light, adult life vest, infant life vest, spare life vest, spare seat belt, Portable Breathing Equipment (PBE), Portable ELT, and Emergency Escape Slide Pressure Bottle. | `SAT` / `UN` / `N/A` / `NP` |

---

## 2. Mekanisme Evaluasi & Integrasi Otomatis ke Finding ICT

### A. Skema Penilaian Checkpoint
Tiap item checklist dapat diisi salah satu dari 4 opsi status:
1. **SAT (Satisfied / YES)** &rarr; Memenuhi standar (Badge Hijau).
2. **UN (Unsatisfied / NO)** &rarr; Tidak memenuhi standar / Ditemukan Defect (Badge Merah).
3. **N/A (Not Applicable)** &rarr; Tidak berlaku untuk armada/tipe tersebut.
4. **NP (Not Performed)** &rarr; Tidak dapat diperiksa (misal terhalang akses/ground time sempit).

### B. Summary Category Pill Bar (Sesuai Gambar 1)
Di bagian ringkasan audit terdapat tabel rekapitulasi kategori:
- Kolom: `NO`, `CATEGORY`, `SAT` (Badge Hijau lonjong berisi angka SAT), `UN` (Badge Merah lonjong berisi angka UN), `N/A`, `NP`.
- Menghitung secara otomatis dan *real-time* distribusi kepatuhan per kategori A sampai E.

### C. Alur Pembentukan Finding ICT (`ict_findings`)
Ketika item ditandai **`UN` (Unsatisfied / NO)**:
1. Form input defect terbuka untuk item tersebut:
   - **Deskripsi Defect / Non-Compliance**: Uraian spesifik apa yang rusak/kotor/hilang (misal: *Armrest seat 14A crack*, *Flashlight cockpit expired*, *Lavatory A wastafel clog*).
   - **Nomor Finding ICT**: Sistem otomatis membuat nomor temuan `ICT-SA-YYYYMM-XXXX` (atau pengguna bisa mengisi nomor finding).
   - **Tingkat Keparahan (Severity)**: `Minor`, `Major`, `Critical`.
   - **Foto Bukti**: Unggah foto temuan (disimpan ke storage dan thumbnail dapat di-preview).
   - **Tindakan Perbaikan Langsung (Action/Remarks)**: Catatan penanganan di lapangan.
2. Saat audit disubmit, sistem secara otomatis mengeksekusi sinkronisasi:
   - Memasukkan record ke tabel **`ict_findings`** dengan:
     - `category` = `'SELF_AUDIT'`
     - `date` = tanggal audit
     - `no_finding` = nomor finding
     - `operator` = provider/AOC pesawat (`JT`, `ID`, `IU`, `IW`)
     - `aircraft_registration` = `ac_reg`
     - `station` = station audit
     - `inspector_name` = nama teknisi
     - `inspector_id` = ID teknisi
     - `area_dept` = Kategori area (e.g. `CABIN AREA`, `COCKPIT AREA`)
     - `defect_description` = deskripsi defect
     - `status` = `'Open'`
     - `no_doc` = `no_rec` (referensi nomor audit)
     - `doc_source` = `'Self Audit (LG-CL-CBM-01)'`
3. Nilai **`Total Published Findings`** pada header audit secara otomatis menampilkan jumlah item `UN`.

---

## 3. Desain Basis Data (ERD & Migrasi)

```mermaid
erDiagram
    SELF_AUDITS ||--o{ SELF_AUDIT_ITEMS : "has 23 items"
    SELF_AUDITS ||--o{ SELF_AUDIT_DEFECTS : "has defect findings"
    SELF_AUDIT_DEFECTS ||--o| ICT_FINDINGS : "syncs to"

    SELF_AUDITS {
        bigint id PK
        string no_rec UK "e.g. 20955 / SA-202611-001"
        string schedule_type "CBM"
        string objectivity "BEAUTIFICATION_INSP"
        string insp_svr_no "Nullable"
        date plan_date "Date of check"
        string periode "202611"
        string provider "JT / ID / IU / IW"
        string ac_reg "PK-LUY, PK-SJC"
        string station "CGK, SUB, etc"
        string inspector_name
        string inspector_id
        string auditee_contact "Nullable"
        string checklist_no "LG-CL-CBM-01"
        int total_sat "Total Satisfied"
        int total_un "Total Unsatisfied"
        int total_na "Total N/A"
        int total_np "Total Not Performed"
        decimal score "Rasio kepatuhan"
        int total_published_findings
        string status "Passed / Defect Found / Closed"
        string owner "User login"
        timestamps created_at_updated_at
    }

    SELF_AUDIT_ITEMS {
        bigint id PK
        bigint self_audit_id FK
        string category_code "A / B / C / D / E"
        string category_name "GENERAL EXTERIOR / COCKPIT / etc"
        int item_no "1 .. 8"
        text detail_activity "Isi checkpoint standar"
        string implementation "SAT / UN / NA / NP"
        text remarks "Catatan keterangan"
        timestamps created_at_updated_at
    }

    SELF_AUDIT_DEFECTS {
        bigint id PK
        bigint self_audit_id FK
        bigint ict_finding_id FK "Nullable FK to ict_findings"
        string no_finding UK "ICT-SA-YYYYMM-XXXX"
        string category_code "A / B / C / D / E"
        int item_no
        text checkpoint_title
        text defect_description
        string severity "Minor / Major / Critical"
        string photo_path "Nullable path"
        text corrective_action
        string status "Open / In Progress / Closed"
        timestamps created_at_updated_at
    }

    ICT_FINDINGS {
        bigint id PK
        string category "SELF_AUDIT"
        string no_finding
        string operator
        string aircraft_registration
        string station
        string inspector_name
        text defect_description
        string status "Open / Closed"
        string doc_source "Self Audit (LG-CL-CBM-01)"
        string no_doc
        timestamps created_at_updated_at
    }
```

---

## 4. Rencana Antarmuka & Riwayat (Kapan, Di Mana, Defect Apa Saja)

### A. Navigasi 3 Tab Modul Self Audit
1. **Tab 1: Riwayat Self Audit (Audit History)**
   - Menampilkan tabel riwayat audit yang sudah pernah dilakukan.
   - Filter lengkap: Tanggal / Periode, Shift, Provider (AOC), Registrasi Pesawat, Station, dan Status Temuan.
   - Kolom tabel:
     1. `NO`
     2. `NO REC / TANGGAL` (Kapan: Tanggal & Shift)
     3. `PROVIDER & REG` (Pesawat: AOC & PK-xxx)
     4. `STATION` (Di mana: CGK, SUB, dll)
     5. `INSPECTOR` (Siapa: Nama & ID teknisi)
     6. `HASIL (SAT / UN)` (Ringkasan badge hijau & merah)
     7. `FINDINGS ICT` (Jumlah defect yang terbit)
     8. `SKOR` (%)
     9. `AKSI` (Tombol Detail & Cetak PDF)
2. **Tab 2: Log Finding ICT Terkait Self Audit**
   - Monitoring khusus seluruh defect yang berstatus `Open` hasil Self Audit.
   - Link langsung untuk menutup / update resolusi temuan.
3. **Tab 3: Form Input Self Audit Baru (LG-CL-CBM-01)**
   - Input header metadata (Kapan, Di mana, Siapa, Pesawat apa).
   - Matrix Checklist 23 item dengan toggle interaktif SAT / UN / N/A / NP.
   - Box ringkasan kategori (SAT vs UN).
   - Form input defect otomatis terbuka jika ada item UN.

---

### B. Modal Detail Riwayat (Menjawab: Kapan, Di Mana, Defect Apa Saja)
Saat salah satu baris audit di Tab Riwayat diklik, modal detail terbuka menampilkan:
1. **Header**:
   - `Check List No: LG-CL-CBM-01` &bull; `No Rec: 20955`
   - Total Published Findings: **X Finding**
   - Tombol **Cetak / PDF** (menghasilkan dokumen PDF 3 halaman persis seperti lampiran resmi Lion Group).
2. **Kapan?**:
   - Tanggal Check: `26/10/2026`
   - Periode: `202610`
   - Jadwal / Shift Kerja
3. **Di Mana?**:
   - Operator / Provider: `Batik Air (ID)` / `Lion Air (JT)` / `Super Air Jet (IU)` / `Wings Air (IW)`
   - Registrasi Pesawat: `PK-LUY`
   - Station / Location: `CGK`
   - Area: `Line Maintenance / Hangar / QC`
4. **Siapa?**:
   - Inspector Name: `Jihan Dwi Tamira`
   - Inspector ID: `241924`
   - Owner / Submitter: `deniezer`
5. **Ringkasan Skor Kategori (Category Summary)**:
   - Tabel 5 kategori (A, B, C, D, E) dengan pill SAT hijau dan UN merah persis gambar 1.
6. **Defect Apa Saja? (Finding ICT List)**:
   - Jika terdapat defect (`UN > 0`):
     - Tabel daftar temuan:
       - No Finding ICT (misal: `ICT-SA-202610-0012`)
       - Area & Item Checkpoint (misal: `E. CABIN AREA - Item 6 (Passenger Seats)`)
       - Deskripsi Defect: *Armrest seat 12B crack and loose*
       - Severity: *Minor / Major*
       - Foto Bukti Temuan (bisa diklik untuk memperbesar)
       - Rekomendasi / Tindakan Awal
       - Status Finding di ICT (`Open` / `Closed`)
   - Jika `UN = 0`: Menampilkan banner hijau **"Zero Defect - All Items Satisfied (100% Pass)"**.

---

## 5. Rencana Cetak / Ekspor PDF (LG-CL-CBM-01)
Modul dilengkapi dengan template cetak PDF menggunakan format persis 3 halaman Lion Group:
- Halaman 1 & 2: Header Lion Group, Check list No `LG-CL-CBM-01`, Station, Ac reg, Operator, Area, tabel checklist 23 item dengan checkbox implementasi YES/NO/N/A dan Total Score.
- Halaman 3: Bagian `Performed by :` dan `Document Attachment :` (lampiran foto defect temuan).

---

## 6. Rencana Tahapan Eksekusi

1. **Migrasi Database**:
   - Tabel `self_audits`, `self_audit_items`, dan `self_audit_defects`.
2. **Eloquent Models & Service**:
   - Model `SelfAudit`, `SelfAuditItem`, `SelfAuditDefect`.
   - `SelfAuditService` untuk kalkulasi skor, pembentukan 23 template item default, dan auto-sinkronisasi ke `IctFinding`.
3. **Livewire Component (`SelfAudit.php`)**:
   - Menggantikan mock dummy dengan query Eloquent sesungguhnya.
   - Form input audit interaktif, kalkulator real-time SAT/UN pill bar, upload foto defect.
   - Modal detail riwayat (Kapan, Di Mana, Defect Apa Saja).
   - Fitur Filter dan Export/Print PDF.
4. **Blade View (`self-audit.blade.php`)**:
   - Styling terintegrasi CBM design tokens (mendukung dark mode dan light mode murni).
   - Tampilan form dan summary pill bar sesuai gambar pengguna.
5. **Seeder & Testing**:
   - Seeder data riwayat realistis (contoh record PK-LUY, PK-SJC, dll).
   - Unit/Feature test untuk validasi form, kalkulasi skor, auto-insert ICT finding, dan riwayat modal.
