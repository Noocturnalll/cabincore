# 📋 Planning Revisi Sidebar & Arsitektur Menu CBM

Dokumen ini berisi hasil revisi dan catatan penting dari Anda untuk navigasi sidebar Cluster Cabin Maintenance (CBM), arsitektur halaman, integrasi data, dan standar kualitas sistem.

---

## 1. Pemetaan Menu Revisi User

Berikut adalah pemetaan dari daftar revisi yang Anda berikan terhadap kondisi sistem saat ini:

| No | Menu / Submenu | Kategori di Revisi | Status di Sistem Saat Ini | Rekomendasi Teknis & Catatan User |
|:---|:---|:---|:---|:---|
| 1 | **CML** | Production | ✅ Sudah Ada (`/modules/cml`) | Menggunakan permission `menu.production` |
| 2 | **NSRDI** | Production | ✅ Sudah Ada (`/modules/nsrdi`) | Menggunakan permission `menu.production` |
| 3 | **WO** | Production | ✅ Sudah Ada (`/modules/wo`) | Menggunakan permission `menu.production` |
| 4 | **DMI** | Production | ✅ Sudah Ada (`/modules/dmi`) | Menggunakan permission `menu.production` |
| 5 | **STRETCHER CASE** | Production | ✅ Sudah Ada (`/modules/stretcher`) | Tracking pemasangan & pelepasan stretcher |
| 6 | **DBI** | Production | ✅ Sudah Ada (`/modules/dbi`) | Daily Beautification Interior |
| 7 | **LGT** | Production | ✅ Sudah Ada (`/modules/lgt`) | Long Ground Time Tracking |
| 8 | **DCE** | Production | 🔄 Mandiri (`/modules/aircraft-cleaning/dce`) | Deep Cleaning Exterior (dijadikan rute mandiri) |
| 9 | **DCI** | Production | 🔄 Mandiri (`/modules/aircraft-cleaning/dci`) | Deep Cleaning Interior (dijadikan rute mandiri) |
| 10 | **GCI** | Production | ✅ Sudah Ada (`/modules/aircraft-cleaning/gci`) | General Cleaning Interior |
| 11 | **GCE** | Production | ✅ Sudah Ada (`/modules/aircraft-cleaning/gce`) | General Cleaning Exterior |
| 12 | **PPO** | Production | 🆕 **MODUL BARU** | Paint Peel Off (untuk pengerjaan painting cat mengelupas) |
| 13 | **TRANSIT CHECK** | Production | 🆕 **MODUL BARU** | Data transit untuk CBM dan AIEC dengan tab terpisah |
| 14 | **AC HEALTHY** | Production | 🆕 **MODUL BARU** | Health index & kesiapan armada khusus AIEC / kabin |
| 15 | **PROJECT SPESIALIS** | Production | 🆕 **MODUL BARU** | Pekerjaan modifikasi / proyek khusus kabin |
| 16 | **AC SURVEILLANCE** | Inspection | 🆕 **MODUL BARU** | Pengawasan kondisi fisik kabin & audit pesawat |
| 17 | **PRODUCTION SURVEILLANCE** | Inspection | 🆕 **MODUL BARU** | Pengawasan proses pengerjaan di lini produksi |
| 18 | **SELF AUDIT** | Inspection | 🆕 **MODUL BARU** | Audit kepatuhan teknisi, alat, dan safety |
| 19 | **PN INVESTIGATE** | Inspection | 🆕 **MODUL BARU** | Investigasi part number / part problem kabin |
| 20 | **FINDINGS ICT & IFE** | Inspection | 🔄 Pindah dari Supporting | Temuan defect IFE & ICT (PI & TBD) dimasukkan ke Inspection |
| 21 | **MENU HC (Human Capital)** | Development | ✅ Sudah Ada 7 Sub-menu | Database Karyawan, Presensi, Training, PAS, dll. |
| 22 | **CAPACITY** | Development | ✅ Sudah Ada 3 Sub-menu | Capacity Station & Target (ada tab CBM, AIEC, Painting), Rotation, Movement |
| 23 | **DATA ASSET** | Supporting | ✅ Sudah Ada (`/assets`) | Manajemen aset & inventaris fasilitas |
| 24 | **TOOLS EQUIPMENT** | Supporting | ✅ Sudah Ada (`/tools/equipment`) | Peminjaman & kelaikan tools kerja |
| 25 | **REFF MANUAL** | Supporting | ✅ Sudah Ada (`/manual`) | Referensi dokumen manual teknis (CMM/AMM) |
| 26 | **BRIEFING 5R** | Supporting | ✅ Sudah Ada (`/compliance/daily`) | Briefing harian, absensi kehadiran, dan 5R |
| 27 | **INVENTORY (IMS)** | Supporting | 🔄 Dipersimpel jadi 1 Menu Tab | Masuk ke Supporting, disederhanakan dengan tab internal |

---

## 2. Keputusan Modul Tambahan dari User

### A. Navigasi Inti & Monitoring
| Modul | Route Saat Ini | Fungsi | Keputusan User |
|:---|:---|:---|:---|
| **Dashboard Hub** | `/dashboard` | Halaman utama ringkasan KPI, pergerakan, dan alert cepat | **Simpan di Utama**. Dilengkapi live report Production (AIEC, CBM, Painting), tab/gulir lengkap (DJA, CML, NSRDI, WO, DMI, Stretcher, DBI, LGT, DCE, DCI, GCI, GCE, PPO), visualisasi kaya (stacked bar, donut, sparkline, heatmap, radar, dll. dengan baseline 0), konteks perbandingan target/tahun lalu, serta insight actionable. |
| **Aircraft History** | `/aircraft/history` | Riwayat pengerjaan & histori lengkap per registrasi pesawat | **Simpan di Utama**. Dilengkapi referensi station & filter armada. |
| **Notifikasi** | `/notifications` | Inbox notifikasi & alert sistem | **Simpan** (Tampil di header / sidebar). |

---

### B. Operasional Lapangan & Dispatch
| Modul | Route Saat Ini | Fungsi | Keputusan User |
|:---|:---|:---|:---|
| **DJA (Daily Job Assignment)** | `/modules/dja` | Penugasan harian teknisi kabin | **Simpan di Production** (posisi atas). |
| **Daily Report** | `/modules/daily-report` | Laporan rekapitulasi pekerjaan harian shift | **Simpan di Production**, dilengkapi 3 tab utama di paling atas: `AIEC`, `CABIN MAINTENANCE`, `PAINTING`, dengan sub-tab di dalamnya. |
| **Laporan Leader** | `/modules/leader-report` | Laporan khusus dari Leader shift | **Simpan di Production**, disesuaikan dengan jabatan & station (misal: Leader AIEC otomatis masuk rekap AIEC, CBM ke CBM). |
| **Verification Queue** | `/verification.queue` | Antrean verifikasi pekerjaan teknisi sebelum closed | **Simpan di Production / Inspection**, diganti nama lebih user-friendly (misal: *Verifikasi Pekerjaan / Quality Sign-Off*). |
| **Shift Recap** | `/shift.recap` | Rekapitulasi shift harian operasional | **Simpan di Production**. |
| **Findings ICT & IFE (PI & TBD)** | `/modules/ict-pi`, `/modules/ict-tbd` | Temuan defect entertainment & sistem kabin (PI & TBD) | **Pindah ke grup Inspection**. |
| **Cleaning Sync** | `/modules/cleaning/sync` | Sinkronisasi data log cleaning | **Sembunyikan dari sidebar** (proses migrasi mandiri). |
| **Import Data Center** | `/import/data-center` | Upload massal file Excel harian (CML, NSRDI, DMI, WO) | **Simpan di menu Admin**, dijelaskan sebelum eksekusi. |

---

### C. Inventory Management (IM)
* **Keputusan User**: Grup tersendiri untuk IMS **dihapus** dari sidebar level 1.
* Seluruh fitur IMS (Katalog, Peminjaman, Penerimaan, Opname, Transfer, Approvals, Repairs, Laporan, Master) **dilebur ke dalam menu `Inventory Management` di dalam grup SUPPORTING**, disajikan dengan tampilan **Tab yang rapi dan terpadu**, bukan submenu bercabang banyak.

---

### D. Analitik, Reporting & KPI
* **Keputusan User**: Tetap dipertahankan untuk level Manager, Lead, COD Desk, dan PIC.
* Data mencakup seluruh station dan disesuaikan dengan kapasitas (`capacity`).
* Disajikan dengan index sederhana namun kaya informasi, mudah dibaca, serta performan tinggi.

---

## 3. Final Arsitektur Struktur Sidebar CBM

```text
├── 1. UTAMA
│   ├── [Dashboard] 
│   │   └── Tab Live Report Production (CBM, AIEC, Painting) + Multi-Chart + Actionable Insights
│   └── [Riwayat Pesawat & Station] (Aircraft History & Station Reference)
│
├── 2. PRODUCTION
│   ├── [DJA] (Daily Job Assignment)
│   ├── [CML] Logs
│   ├── [NSRDI] Logs
│   ├── [WO] Logs
│   ├── [DMI] Logs
│   ├── [Stretcher Case]
│   ├── [DBI] (Daily Beautification)
│   ├── [LGT] (Long Ground Time)
│   ├── [DCE] (Deep Cleaning Exterior)
│   ├── [DCI] (Deep Cleaning Interior)
│   ├── [GCI] (General Cleaning Interior)
│   ├── [GCE] (General Cleaning Exterior)
│   ├── [PPO] (Paint Peel Off)
│   ├── [Transit Check] (Tab CBM & Tab AIEC)
│   ├── [AC Healthy] (Kesiapan Armada AIEC)
│   ├── [Project Spesialis] (Pekerjaan Proyek Khusus)
│   ├── [Daily Report] (Tab AIEC, CBM, Painting + Sub-tab)
│   ├── [Laporan Leader] (Filter otomatis sesuai Station & Jabatan)
│   ├── [Verifikasi Pekerjaan] (Verification Queue)
│   └── [Shift Recap] (Rekap Shift Operasional)
│
├── 3. INSPECTION (Quality & Surveillance)
│   ├── [AC Surveillance] (Pengawasan Pesawat)
│   ├── [Production Surveillance] (Pengawasan Lini Produksi)
│   ├── [Self Audit] (Audit Kepatuhan & Safety)
│   ├── [PN Investigate] (Investigasi Part Number)
│   └── [Findings ICT & IFE] (PI & TBD)
│
├── 4. DEVELOPMENT
│   ├── 📁 Human Capital & GA:
│   │   ├── Database Karyawan
│   │   ├── Presensi & Disiplin
│   │   ├── Data Training Karyawan
│   │   ├── Data PAS Bandara
│   │   ├── Assessment Internal
│   │   ├── Assessment HC
│   │   └── Form Karyawan
│   └── 📁 Capacity & Planning:
│       ├── Capacity Station & Target (Tab CBM, AIEC, Painting)
│       ├── Aircraft Rotation
│       └── AC Movement
│
├── 5. SUPPORTING
│   ├── [Inventory Management] (IMS Terpadu Berbasis Tab: Katalog, Transaksi, Opname, Approval, Repair, Laporan)
│   ├── [Data Asset]
│   ├── [Tools & Equipment]
│   ├── [Referensi Manual] (CMM/AMM)
│   └── [Briefing, Attlist & 5R]
│
├── 6. ANALITIK & REPORTING (RBAC: Manager, Supervisor, COD Desk)
│   ├── [Executive Production Report & PDF]
│   ├── [KPI & Man Hours]
│   ├── [Pivot & Summary Produksi All Station]
│   ├── [KPI Document Accuracy]
│   ├── [LGT Monitoring]
│   └── [Manpower Harian]
│
└── 7. ADMINISTRASI SISTEM (RBAC: Super Admin & Management)
    ├── [Data Master] (Bandara, Pesawat, Divisi, Jabatan, Kategori, RON)
    ├── [Import Data Center] (Upload Excel Terpusat)
    ├── [Sumber Data Eksternal] (GSS Sync)
    ├── [User Management] (Kelola Akun)
    ├── [Peran & Hak Akses] (Roles & Permissions)
    ├── [Audit Trail] (Log Keamanan)
    └── [Pusat Dokumen & SOP]
```

---

## 4. Standar Kualitas, Keamanan & Pengujian (Non-Negotiable)

1. **Security & API Key Protection**:
   - Tidak ada API key, token rahasia, atau credentials di front-end/blade.
   - Hak akses dikontrol ketat via backend Middleware, Policies, dan Spatie Role/Permission (`@can`, `@role`).
2. **Validasi Ganda (Client-side & Server-side)**:
   - Semua input form divalidasi di FormRequest / Livewire Rules sebelum masuk database.
   - Proteksi XSS, CSRF token, dan sanitasi input.
3. **Desain & Responsivitas Mobile**:
   - Sidebar responsive: otomatis toggle drawer di layar tablet/smartphone.
   - Layout dashboard, tab, dan tabel memiliki scroll horizontal responsif tanpa merusak UI.
4. **Visualisasi Data & Dashboard**:
   - Chart.js / ApexCharts dengan baseline sumbu-Y mulai dari 0.
   - Variasi visual lengkap (Stacked Bar, Donut, Sparklines, Radar, Heatmap).
   - Menyajikan **Insight & Rekomendasi** (bukan sekadar angka mentah, ada konteks perbandingan periode dan target).
5. **Testing & QA**:
   - PHPUnit Feature Test & E2E verification untuk memastikan semua rute 200 OK dan permission bekerja tanpa bug.
