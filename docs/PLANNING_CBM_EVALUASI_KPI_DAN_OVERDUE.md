# Rencana Kerja & Panduan Penyesuaian CBM Dashboard & NSRDI Overdue
**Berdasarkan Acuan Data Operasional Lion Group / Batam Aero Technic (BAT)**
*Dokumen Acuan: PDF KPI September 2026, SUMMARY DJA R01 CABIN ON-DUTY.xlsx, NSRDI WEEK 2 OCT.xlsx*

---

## 1. Eksekutif Ringkasan Acuan Data

Berdasarkan hasil pembacaan seluruh *sheet* pada file Excel dan dokumen presentasi KPI September 2026 (47 halaman), sistem CBM memiliki 3 pilar acuan evaluasi utama:

```
┌──────────────────────────────────────────────────────────────────────────────┐
│                           ACUAN DATA OPERASIONAL CBM                         │
├──────────────────────────┬──────────────────────────┬────────────────────────┤
│   PDF KPI SEPTEMBER      │   SUMMARY DJA R01 EXCEL  │   NSRDI WEEK 2 EXCEL   │
│   (Batam Aero Technic)   │  (Realisasi vs Kapasitas)│   (NSRDI Overdue Table)│
├──────────────────────────┼──────────────────────────┼────────────────────────┤
│ • Benchmark Target Resmi │ • Sheet AOC: JT,ID,IU,IW │ • Sheet Detail1: Kolom │
│ • 18 Station Standar     │ • Sheet Station per Maskapai │   tabel overdue standar│
│ • Formula & Threshold    │ • Target Kapasitas Harian│ • Sheet Sheet1: Matriks│
│   (WO >95%, DMI >95%,    │ • Pemisahan Defer CBM vs │   Pivot Month-Due &    │
│    NSRDI >90%)           │   Painting & Irreg (IRR) │   Status Final Holding │
└──────────────────────────┴──────────────────────────┴────────────────────────┘
```

---

## 2. Analisis File 1: `NSRDI WEEK 2 OCT.xlsx` (NSRDI Overdue)

### A. Struktur Kolom Tabel (`Detail1` & `NSRDIL`)
User meminta: *"nsrdi week dua adalah nsrdi overdue samakan tabelnya"*.

| No | Kolom di Excel (`Detail1`) | Mapping Database CBM (`nsrdi_overdues`) | Keterangan & Tampilan UI |
|:--:|:---|:---|:---|
| 1 | **PROVIDER** | `operator` | Kode AOC (`JT`, `ID`, `IU`, `IW`) dengan badge warna resmi maskapai |
| 2 | **A/C** | `aircraft_registration` | Registrasi pesawat (e.g. `PK-STI`, `PK-LJQ`) |
| 3 | **STATUS A/C** | `ac_status` | Status operasional pesawat (`OPERATE`, `MAINT`, `RON`) |
| 4 | **DEFECT** | `nsrdi_number` | Nomor defect kabin / NSRDI (e.g. `NSAJ022586`, `NLA087482`) |
| 5 | **MDDR** | `mddr` | Nomor logbook MDDR terkait |
| 6 | **STATUS** | `status` | Status penyelesaian (`OPEN`, `CLOSED`, `OVERDUE`) |
| 7 | **AREA** | `area` | Bagian kerja (`CBM`, `PAINTING`, `AIEC`) |
| 8 | **REPORTED_DATE** | `report_date` | Tanggal pertama kali temuan dilaporkan |
| 9 | **DUE-DATE** | `due_date` | Tanggal batas toleransi jatuh tempo |
| 10 | **MONTH-DUE** | `month_due` | Periode bulan jatuh tempo (`10. OCT`, `11. NOV`, `12. DEC`, `X1. JAN`) |
| 11 | **STATUS FINAL TMM** | `status_final` | Kategori penahan holding: `WAITING PARTS PMA`, `WAITING PARTS PO/RO`, `WAITING PERFORM` |
| 12 | **DEFECT DESCRIPTION** | `description` | Uraian temuan kerusakan fisik kabin |
| 13 | **REMARKS** | `remarks` | Keterangan tindakan teknis / tindak lanjut planner |

### B. Matriks Pivot Overdue (`Sheet1` di Excel)
Di Excel terdapat 2 tabel pivot rekapitulasi yang sangat penting untuk dievaluasi oleh planner sebelum melihat ribuan baris:
1. **Pivot 1: Distribusi Overdue per AOC vs Bulan Jatuh Tempo**:
   - Baris: `ID` (Batik), `IU` (Super Air Jet), `IW` (Wings), `JT` (Lion Air), `Grand Total`.
   - Kolom: `10. OCT`, `11. NOV`, `12. DEC`, `X1. JAN`, `Grand Total`.
2. **Pivot 2: Rekap Status Penahan (Holding Category)**:
   - Kolom: `WAITING PARTS PMA`, `WAITING PARTS PO/RO`, `WAITING PERFORM`, `Grand Total`.

---

## 3. Analisis File 2: `SUMMARY DJA R01 CABIN ON-DUTY.xlsx`

User meminta: *"di sheet aoc, jt, id iu adalah data yang sebisa mungkin show di dashboard atau dalam bentuk diagram chart senyaman kamu saja klo takut kebanyakan di buat tab."*

### A. Struktur Sheet yang Teranalisis
1. **Sheet `TARGET`**:
   - Memuat target kapasitas penutupan harian per station (18 station) per maskapai:
     - **JT (Lion Air)**: CGK (2), SUB (1), KNO (1), UPG (1), SRG (1), DPS (1), KOE (1), SOC (1), PDG (1), Total = 10 task/hari.
     - **ID (Batik Air)**: CGK (7), HLP (2), SUB (2), KNO (1), UPG (1), PLM (1), SOC (1), Total = 15 task/hari.
     - **IU (Super Air Jet)**: CGK (7), SUB (2), KNO (1), UPG (1), MDC (1), BPN (1), SRG (1), PLM (1), DPS (1), BTH (1), Total = 17 task/hari.
     - **IW (Wings Air)**: KNO (3), UPG (3), AMQ (2), KOE (1), LOP (2), MDC (1), Total = 12 task/hari.
2. **Sheet `AOC`**:
   - Rekap total Deploy dan Closed untuk masing-masing maskapai (`JT`, `ID`, `IU`, `IW`) per hari dan total periode.
   - Terbagi 2 kategori pengerjaan: `CBM` (Kabin Interior) dan `PAINTING`.
3. **Sheet `JT`, `ID`, `IU`, `IW`**:
   - Breakdown performa per station (18 station) spesifik untuk masing-masing maskapai:
     - Kolom: `Actual Station`, `Target Capacity`, `Defer Type (CBM/Painting)`, lalu per tanggal: `Deploy` dan `Closed`.
     - Filter khusus: Pada rumus Excel tertulis `<>IRR`, artinya tiket dengan status *Irregularity (pembatalan jadwal terbang)* dipisahkan agar tidak merusak hitungan close rate murni operasional.

### B. Konsep UI Dashboard yang Ramping (*Tabbed Card*)
Agar tidak membuat dashboard bertumpuk dan berat, data ini akan disajikan dalam **1 Card Interaktif Modern dengan Tab Switcher**:

```
┌─────────────────────────────────────────────────────────────────────────────┐
│  AOC WORKLOAD & AIRLINE PERFORMANCE (DJA R01 & UNPLANNED)                    │
├─────────────────────────────────────────────────────────────────────────────┤
│  [ All Airlines ]   [ Lion Air (JT) ]   [ Batik Air (ID) ]   [ Super Air Jet (IU) ]   [ Wings Air (IW) ]
├─────────────────────────────────────────────────────────────────────────────┤
│  TAB [ All Airlines ]:                                                      │
│  • Chart Batang Komparasi 4 Maskapai: Deploy vs Closed vs Target Kapasitas   │
│  • Tabel Ringkasan: Deploy, Closed, Open, Close Rate %, Kapasitas Harian   │
│                                                                             │
│  TAB [ Maskapai Spesifik: JT / ID / IU / IW ]:                              │
│  • Grid Performa 18 Station khusus maskapai tersebut                        │
│  • Indikator Station: Deploy, Closed, Open, dan pencapaian vs Target STA    │
└─────────────────────────────────────────────────────────────────────────────┘
```

---

## 4. Analisis File 3: PDF KPI September 2026 (Batam Aero Technic)

PDF ini memberikan acuan baku angka target (*thresholds*) yang digunakan manajemen Lion Group:

| Key Performance Indicator | PIC Penanggung Jawab | Target / Standar Baku | Realisasi Sep 2026 | Status |
|:---|:---|:---:|:---:|:---:|
| **Cabin Dispatch Reliability** | Pembina CBM | **> 95.0%** | **99.4%** (12 delay CBM dari 1205 delay) | **HITS** |
| **DCI & DCE Inspection** | Pembina CBM | **> 93.0%** | DCI 98%, DCE 93% | **HITS** |
| **Manpower Utilization** | Deputy CBM | **> 80.0%** | 100% (25,897 / 25,768 Mhrs) | **HITS** |
| **Aircraft Healthy Project (AHP)** | Deputy CBM | **4 AC/Bulan (98%)** | 21 AC / 104 Defect | **HITS** |
| **NSRDI Investigation (< 72 jam)** | Deputy CBM | **150 Finding/Bulan** | 184 Finding (0 Overdue) | **HITS** |
| **DJA WO Closure** | PIC CBM On-Duty | **900/Bulan (> 95%)** | 1019 Closed (95%) | **HITS** |
| **DJA DMI Closure** | PIC CBM On-Duty | **240/Bulan (> 95%)** | 260 Closed (108%) | **HITS** |
| **DJA NSRDI Closure** | PIC CBM On-Duty | **1650/Bulan (> 90%)** | 1358 Closed (82%) | **MISSES** |
| **Stretcher Case Handling** | PIC CBM On-Duty | **Max Delay ≤ 3 (90%)** | 38 Kasus, 2 Delay (95%) | **HITS** |
| **ICT Finding Closure** | PIC CBM On-Duty | **300/Bulan (10/hari)** | 307 Closed (102%) | **HITS** |
| **Beautification Inspection** | PIC Inspection | **70 AC/Bulan (98%)** | 28 AC (40%) | **MISSES** |
| **Document Accuracy (CML & NSRDI)**| PIC Supporting | **100%** | 13,106 items (100%) | **HITS** |
| **Part Requisition (RQ Create)** | PIC Station | **> 85.0%** | 96% (802 RQ issued dari 832) | **HITS** |

*Catatan Penting*: Data di dashboard CBM saat ini sudah selaras dengan target di atas (WO 95%, DMI 95%, NSRDI 90%).

---

## 5. Rencana Eksekusi Bertahap (Execution Roadmap)

### Fase 1: Standarisasi Modul NSRDI Overdue (`nsrdi-overdue`)
1. **Penyesuaian Header & Kolom Tabel**:
   - Sesuaikan urutan kolom tabel di `resources/views/livewire/modules/nsrdi-overdue/index.blade.php`:
     `PROVIDER` | `A/C` | `STATUS A/C` | `DEFECT (NSRDI NO)` | `MDDR` | `STATUS` | `AREA` | `REPORT DATE` | `DUE DATE` | `MONTH DUE` | `STATUS FINAL TMM` | `DEFECT DESCRIPTION` | `REMARKS` | `AKSI`.
2. **Penambahan Card Matriks Pivot Overdue** (seperti `Sheet1` Excel):
   - Pivot tabel ringkas di atas tabel utama:
     - Matriks `AOC` vs `Month Due` (`10. OCT`, `11. NOV`, `12. DEC`, `X1. JAN`).
     - Matriks `Holding Category` (`Waiting Parts PMA`, `Waiting Parts PO/RO`, `Waiting Perform`).
3. **Filter Tambahan Cepat**:
   - Filter dropdown cepat untuk `Month Due` dan `Status Final TMM`.

### Fase 2: Integrasi Sheet `AOC`, `JT`, `ID`, `IU` ke Dashboard
1. **Perhitungan Backend (`app/Livewire/Dashboard.php`)**:
   - Hitung rekap Deploy, Closed, Open, dan Close Rate terpartisi per operator/AOC (`JT`, `ID`, `IU`, `IW`).
   - Ambil target kapasitas harian per station dari referensi master target.
2. **Implementasi UI Tabbed Card di Blade (`resources/views/livewire/dashboard.blade.php`)**:
   - Tempatkan card **AOC Workload Matrix** dengan tab:
     `[ All AOC ]` | `[ Lion Air (JT) ]` | `[ Batik Air (ID) ]` | `[ Super Air Jet (IU) ]` | `[ Wings Air (IW) ]`.
   - Menggunakan Alpine.js untuk pergantian instan tanpa lag.
   - Pada tab `[ All AOC ]`: tampilkan kartu perbandingan 4 maskapai dan bar chart performa maskapai.
   - Pada tab maskapai: tampilkan tabel performa 18 station maskapai bersangkutan.

### Fase 3: Verifikasi, Formatter & Uji Otomasi
1. Format kode PHP dengan Laravel Pint: `vendor/bin/pint --dirty --format agent`.
2. Jalankan test suite:
   - `php artisan test --filter=DashboardOverdueTest`
   - `php artisan test --filter=Phase3Test`
   - Buat test baru jika diperlukan untuk validasi tabel NSRDI Overdue dan tab AOC.
