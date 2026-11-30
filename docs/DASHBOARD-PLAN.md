# Dashboard & KPI Plan

Sumber analisis:
- `Cabin Maintenance KPI - September 2026.pdf`: laporan kinerja bulanan Manager ke Direksi.
- `SUMMARY DJA R01 CABIN ON-DUTY.xlsx`: laporan mingguan untuk meeting (sheet AOC, JT, ID, IU, IW, TARGET).

Aturan tampilan yang dipakai di seluruh rencana ini:
- Judul, header tabel, label tombol, sidebar, nama KPI: **bahasa Inggris**.
- Subjudul dan kalimat penjelasan: **bahasa Indonesia**.
- Tanpa hiasan gaya AI: tidak ada label "AI", ikon bintang/sparkle, emoji, atau kalimat pembuka yang berbunga. Teks insight ditulis seperti catatan atasan: singkat, berisi angka, dan arahan.

---

## 1. Meeting report (Excel) → Weekly Production view

### Cara kerja file sekarang
| Sheet | Isi | Logika |
|---|---|---|
| `TARGET` | Kapasitas closed **per hari** per station × AOC (JT, ID, IU, IW), terpisah untuk NSRDI, DMI, WO | Angka tetap, diisi manual |
| `JT`, `ID`, `IU`, `IW` | Per **actual station**, per hari (7 hari), DEPLOY dan CLOSED untuk NSRDI (dipisah CBM / PAINTING), WO, DMI | `COUNTIFS` dari DJA + UNPLAN, **mengecualikan reason IRR** |
| `AOC` | Ringkasan per AOC dari keempat sheet di atas, kapasitas per hari dan per minggu (×7) | Penjumlahan |

### Pemetaan ke sistem
| Kebutuhan | Di sistem | Status |
|---|---|---|
| DEPLOY / CLOSED per hari, per actual station, per AOC | `wo_logs`, `dmi_logs`, `nsrdi_logs` (DJA + unplanned), kolom `aoc`/`operator`, `act_station` | Ada |
| NSRDI dipisah CBM / PAINTING | `nsrdi_logs.category` | Ada |
| Kecualikan IRR | `hold_reason_category` | Ada |
| Kapasitas per hari per station × AOC | Belum ada tabel; `capacity_targets` hanya per AOC | **Perlu tabel baru** (salin isi sheet TARGET) |

### Tampilan yang diusulkan: `Weekly Production`
- Filter: minggu (7 hari), AOC (All / JT / ID / IU / IW), dokumen (NSRDI / WO / DMI).
- Tabel persis seperti sheet AOC/JT: station × hari, Deploy/Closed, total minggu, kapasitas minggu, pencapaian %.
- Grafik:
  - Closed vs Capacity per AOC (bar berdampingan, garis kapasitas).
  - Tren harian Deploy vs Closed 7 hari (garis).
  - Achievement per station (bar horizontal, diurutkan, warna hijau/kuning/merah).
- Export Excel dengan susunan sama seperti file meeting.

---

## 2. Monthly KPI report (PDF) → KPI Scorecard

Format PDF tiap KPI: target, nilai Jan–Des, kuartal, status **HITS / MISSES**. Pemetaan ke data sistem:

| Section (PDF) | KPI | Target | Data di sistem | Status |
|---|---|---|---|---|
| Pembina CBM | Cabin Dispatch Reliability | > 95% | Data delay tidak ada di sistem | **Input manual bulanan** |
| Pembina CBM | DCI & DCE rate per AOC | > 93% | `aircraft_cleanings` DCI/DCE + capability | Ada |
| Deputy CBM | Manpower Utilization | > 80% | Roster (MHrs avail) + man-hour log (used) | Ada, man-hour CML/NSRDI baru terisi setelah Closing CBM diterapkan |
| Deputy CBM | Routine Surveillance | per bulan | Modul Inspection (Production Surveillance) | Perlu dicek kelengkapan data |
| Deputy CBM | Aircraft Healthy Project | 4 AC/bulan | Modul AC Healthy | Perlu dicek |
| Deputy CBM | NSRDI PN Investigation | < 3 hari | Modul PN Investigate | Perlu dicek |
| PIC Production Inspection | Aircraft Beautification (DBI) per AOC | 70 AC/bulan | `cml_logs` kind DBI | Ada |
| PIC CBM On-Duty | WO Closure | 900/bulan | `wo_logs` | Ada |
| PIC CBM On-Duty | DMI Closure | 240/bulan | `dmi_logs` | Ada |
| PIC CBM On-Duty | NSRDI Closure | 1.650/bulan | `nsrdi_logs` | Ada |
| PIC CBM On-Duty | ICT Finding Closure per AOC | 300/bulan | `ict_findings` | Ada |
| PIC CBM On-Duty | Stretcher Case (delay < 3) | 90% | Modul Stretcher | Perlu dicek kolom delay |
| PIC CBM Supporting | Mandatory Training (SMS, HF) | 10/bulan | `employee_trainings` | Ada |
| PIC CBM Supporting | Type Rating CBM | 15 MP/bulan | `employee_trainings` | Ada (perlu nama course baku) |
| PIC CBM Supporting | Document Accuracy (CML & NSRDI) | 100% | Laporan Document Accuracy | Ada |
| PIC CBM Station | NSRDI / WO Closure per station | > 95% | Log per station | Ada |
| PIC CBM Station | Daily Check & Rectification | – | Transit Check / CML | Perlu dicek |
| PIC CBM Station | Accuracy Part Requisition (RQ) | > 85% | Tidak ada data RQ | **Input manual / belum ada** |
| PIC CBM Station | Daily Briefing, Daily 5R | 4 event/kuartal | Modul Compliance | Ada |
| PIC Painting | Engine Cowling, Lavatory Shroud, PPO | target per AOC | Modul PPO / Specialist Project | Perlu dicek |
| PIC Aircraft Cleaning | General Cleaning, Oven Rack & Tray, Long GT | target per bulan | `aircraft_cleanings` (+ proyek) | Sebagian |

Tampilan yang diusulkan: **KPI Scorecard**
- Satu kartu per KPI: nama (Inggris), target, nilai bulan ini, status HITS/MISSES, sparkline Jan–Des.
- Dikelompokkan sesuai section PDF (per penanggung jawab).
- Export PDF/Excel dengan susunan mirip laporan Direksi.
- KPI tanpa data sistem diberi form input bulanan sederhana (Dispatch Reliability, RQ Accuracy).

---

## 3. Role-based dashboard

Prinsip: satu halaman Dashboard, isi ditentukan peran. Cakupan station memakai `CbmStation::stationsForUser()` yang sudah ada (PIC Out Sta A / B melihat station di areanya).

| Role | Station | Isi utama |
|---|---|---|
| Super Admin, Manager | Semua | KPI Scorecard lengkap, Weekly Production semua AOC, insight lintas divisi |
| Deputy | Semua | Manpower utilization, surveillance, AHP, PN investigation |
| COD, Admin COD | Semua | WO/DMI/NSRDI/ICT closure, Weekly Production, pekerjaan Open + reason |
| PIC CBM | Semua (base) | Closure per station, DBI, document accuracy, open aging |
| PIC Out Sta A / B | Station di areanya | Closure station sendiri, Weekly Production terfilter, open + reason, 5R/briefing station |
| PIC Painting | Semua | NSRDI Painting, PPO, cowling, lavatory shroud |
| PIC AIEC | Semua | DCI/DCE vs capability, general cleaning, oven, LGT |
| PIC Supporting | Semua | Training compliance, type rating, document accuracy |
| PIC Finishing | Semua | (perlu konfirmasi KPI) |

---

## 4. Insight → arahan

Bentuk tiap butir: **apa yang terjadi (angka) → dampak → arahan**, maksimal 3 butir, hanya muncul bila ada pemicu.

Contoh:
- `NSRDI Closure` 56% (target 95%). Station SUB dan KNO menyumbang 41% item Open, mayoritas reason NS. Arahan: koordinasi material ke SUB/KNO sebelum slot RON.
- `Weekly Production` JT: closed 42 dari kapasitas 49 (86%). CGK di bawah kapasitas 3 hari berturut-turut. Arahan: cek alokasi MP malam CGK.

Pemicu yang dipakai: selisih dari target, perubahan vs periode lalu, konsentrasi per station (Pareto), umur Open, reason dominan, kualitas data (mis. man-hour belum terisi).

---

## 5. Tahapan

| Tahap | Isi | Catatan |
|---|---|---|
| 0 | Commit perubahan yang sedang berjalan | Saat ini ada 71 file belum di-commit |
| 1 | Konvensi bahasa: sidebar, judul halaman, header tabel ke bahasa Inggris; hapus elemen bergaya AI | Mekanis, dites per halaman |
| 2 | Tabel kapasitas station × AOC (dari sheet TARGET) + halaman **Weekly Production** + export | Inti laporan meeting |
| 3 | **KPI Scorecard** bulanan + input manual untuk KPI tanpa data | Inti laporan Direksi |
| 4 | Dashboard per role + insight berbentuk arahan | Memakai hasil tahap 2–3 |
| 5 | Uji UI per role (desktop + mobile), smoke test, tes penuh | Sebelum deploy |
