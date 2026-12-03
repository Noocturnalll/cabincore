<?php

namespace App\Livewire\Master;

use App\Helpers\RoleHelper;
use App\Models\AiecStationCapacity;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Aoc;
use App\Models\ApprovalAssignment;
use App\Models\CapacityStation;
use App\Models\CbmStation;
use App\Models\ComplianceStationConfig;
use App\Models\Division;
use App\Models\Ims\Item as ImsItem;
use App\Models\Ims\Location as ImsLocation;
use App\Models\InspectionChecklistItem;
use App\Models\JobCategory;
use App\Models\KpiDefinition;
use App\Models\MasterEntry;
use App\Models\PaintingCapacityConfig;
use App\Models\Position;
use App\Models\ShiftCode;
use App\Models\StandardDefectCode;
use App\Models\WorkshopCatalogItem;
use App\Models\WorkshopRack;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class Hub extends Component
{
    public string $search = '';

    public string $activeGroup = 'all';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && (
                $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA])
                || $user->canAny(['master.system.view', 'master.airports.view', 'master.aircraft.view', 'master.capacity.view', 'master.divisions.view', 'master.positions.view', 'master.categories.view'])
            ),
            403
        );
    }

    public function render()
    {
        $entryCounts = Schema::hasTable('master_entries')
            ? MasterEntry::query()->where('is_active', true)->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type')->all()
            : [];

        $coreCards = [
            [
                'group' => 'inti',
                'title' => 'Master Approval',
                'subtitle' => 'Pilih pengguna lalu centang kewenangan persetujuan untuk SPD, Training, Assessment, IMS, dan Tools & Equipment.',
                'route' => route('master.approvals'),
                'count' => Schema::hasTable('approval_assignments')
                    ? ApprovalAssignment::where('is_active', true)->where('capability', 'like', 'approve_%')->count()
                    : 0,
                'badge' => 'Approval',
            ],
            [
                'group' => 'inti',
                'title' => 'Pengatur Stok IMS',
                'subtitle' => 'Pilih pengguna yang berwenang mengatur stok, master barang, dan lokasi/rak untuk IMS Station maupun IMS Specialist Project.',
                'route' => route('master.ims-stock'),
                'count' => Schema::hasTable('approval_assignments')
                    ? ApprovalAssignment::where('is_active', true)->where('capability', 'like', 'ims_stock_%')->count()
                    : 0,
                'badge' => 'Stok IMS',
            ],
            [
                'group' => 'inti',
                'title' => 'Maskapai (AOC)',
                'subtitle' => 'Kode maskapai (JT, ID, IU, IW, OD, SL) yang dipakai di semua form, filter, dan laporan.',
                'route' => route('master.aocs'),
                'count' => Schema::hasTable('aocs') ? Aoc::where('is_active', true)->count() : 0,
                'badge' => 'Maskapai',
            ],
            [
                'group' => 'inti',
                'title' => 'Bandara, Station & Zona Waktu',
                'subtitle' => 'Kode IATA bandara dan zona waktu (WIB/WITA/WIT) untuk seluruh modul dan rotasi pesawat.',
                'route' => route('master.airports'),
                'count' => Schema::hasTable('airports') ? Airport::where('status', 'Aktif')->count() : 0,
                'badge' => 'Station',
            ],
            [
                'group' => 'inti',
                'title' => 'CBM Station & Korhub',
                'subtitle' => 'Pembagian station (STA) ke masing-masing wilayah KORHUB 1–7 (termasuk Aircraft Painting di KORHUB 7) secara dinamis.',
                'route' => route('master.cbm-stations'),
                'count' => Schema::hasTable('cbm_stations') ? CbmStation::where('status', 'Aktif')->count() : 0,
                'badge' => 'Korhub',
            ],
            [
                'group' => 'inti',
                'title' => 'Aircraft Registry (Armada)',
                'subtitle' => 'Daftar registrasi pesawat (PK-xxx), tipe pesawat, maskapai, dan working group.',
                'route' => route('master.aircraft'),
                'count' => Schema::hasTable('aircrafts') ? Aircraft::count() : 0,
                'badge' => 'Armada',
            ],
            [
                'group' => 'inti',
                'title' => 'Divisi & Jabatan',
                'subtitle' => 'Master Divisi kerja (Cabin, Painting, AIEC, Supporting) dan daftar Jabatan pegawai.',
                'route' => route('master.divisions'),
                'count' => (Schema::hasTable('divisions') ? Division::count() : 0) + (Schema::hasTable('positions') ? Position::count() : 0),
                'badge' => 'Organisasi',
            ],
            [
                'group' => 'operasional',
                'title' => 'Capacity CBM (Station & Target)',
                'subtitle' => 'Pengaturan kapasitas teknisi CBM per station, target NSRDI harian, dan target surveillance ACSC.',
                'route' => route('master.capacity-config', ['div' => 'cbm']),
                'count' => Schema::hasTable('capacity_stations') ? CapacityStation::count() : 0,
                'badge' => 'Capacity CBM',
            ],
            [
                'group' => 'operasional',
                'title' => 'Capacity Painting (STA × AOC × QTY)',
                'subtitle' => 'Atur target QTY Painting harian per STA × AOC (CGK, SUB, KUL, DMK) untuk tabel PAINTING CAPACITY.',
                'route' => route('master.capacity-config', ['div' => 'painting']),
                'count' => Schema::hasTable('painting_capacity_configs') ? PaintingCapacityConfig::where('is_active', true)->count() : 0,
                'badge' => 'Capacity Painting',
            ],
            [
                'group' => 'operasional',
                'title' => 'Capacity AIEC (DCIE Report)',
                'subtitle' => 'Atur kapasitas harian DCI, DCE, dan Total Capacity per station untuk tabel DCIE REPORT.',
                'route' => route('master.capacity-config', ['div' => 'aiec']),
                'count' => Schema::hasTable('aiec_station_capacities') ? AiecStationCapacity::where('is_active', true)->count() : 0,
                'badge' => 'Capacity AIEC',
            ],
            [
                'group' => 'operasional',
                'title' => 'Konfigurasi RON Station',
                'subtitle' => 'Atur jumlah pesawat Remain Over Night (RON) per station dan maskapai.',
                'route' => route('master.ron-config'),
                'count' => Schema::hasTable('capacity_stations') ? CapacityStation::count() : 0,
                'badge' => 'RON',
            ],
            [
                'group' => 'operasional',
                'title' => 'Job Categories (Kategori Pekerjaan)',
                'subtitle' => 'Kategori pekerjaan utama untuk pengelompokan laporan harian & analisa produksi.',
                'route' => route('master.categories'),
                'count' => Schema::hasTable('job_categories') ? JobCategory::count() : 0,
                'badge' => 'Produksi',
            ],
            [
                'group' => 'operasional',
                'title' => 'Kode Defect Standar & Shift Roster',
                'subtitle' => 'Daftar kode defect standar (Quick Entry) serta pemetaan kode shift roster pegawai.',
                'route' => route('master.codes'),
                'count' => (Schema::hasTable('standard_defect_codes') ? StandardDefectCode::count() : 0) + (Schema::hasTable('shift_codes') ? ShiftCode::count() : 0),
                'badge' => 'Kode',
            ],
            [
                'group' => 'operasional',
                'title' => 'Workshop Catalog & Rak (Specialist Project)',
                'subtitle' => 'Katalog komponen perbaikan workshop serta daftar rak dan zona penyimpanan.',
                'route' => route('master.workshop'),
                'count' => (Schema::hasTable('workshop_catalog_items') ? WorkshopCatalogItem::count() : 0) + (Schema::hasTable('workshop_racks') ? WorkshopRack::count() : 0),
                'badge' => 'Workshop',
            ],
            [
                'group' => 'operasional',
                'title' => 'IMS Master Barang (Station & Specialist Project)',
                'subtitle' => 'Input barang, spare part, dan material IMS dengan pemisahan IMS Station, IMS Specialist Project, dan Gudang Pusat.',
                'route' => route('ims.master.items'),
                'count' => Schema::hasTable('ims_items') ? ImsItem::where('is_active', true)->count() : 0,
                'badge' => 'IMS Barang',
            ],
            [
                'group' => 'operasional',
                'title' => 'IMS Lokasi & Rak (Station & Specialist Project)',
                'subtitle' => 'Atur gudang dan rak IMS per Station (CGK, SUB, BTH, dll.) maupun khusus Specialist Project.',
                'route' => route('ims.master.locations'),
                'count' => Schema::hasTable('ims_locations') ? ImsLocation::where('is_active', true)->count() : 0,
                'badge' => 'IMS Lokasi',
            ],
            [
                'group' => 'inspeksi',
                'title' => 'Checklist Inspeksi (ACSC & Self Audit)',
                'subtitle' => 'Tambah, ubah, atau nonaktifkan poin checklist ACSC (beserta bobot area) dan Self Audit.',
                'route' => route('master.checklists'),
                'count' => Schema::hasTable('inspection_checklist_items') ? InspectionChecklistItem::where('is_active', true)->count() : 0,
                'badge' => 'Checklist',
            ],
            [
                'group' => 'inspeksi',
                'title' => 'Compliance (5R/Briefing) & KPI Scorecard',
                'subtitle' => 'Atur station & shift wajib lapor Briefing/5R serta kategori, indikator, dan target KPI Scorecard.',
                'route' => route('master.compliance-kpi'),
                'count' => (Schema::hasTable('compliance_station_configs') ? ComplianceStationConfig::where('is_active', true)->count() : 0) + (Schema::hasTable('kpi_definitions') ? KpiDefinition::where('is_active', true)->count() : 0),
                'badge' => 'Target & KPI',
            ],
        ];

        $lookupCards = [];
        foreach ((array) config('master.types', []) as $type => $def) {
            $lookupCards[] = [
                'group' => $def['group'] ?? 'sistem',
                'type' => $type,
                'title' => $def['label'],
                'subtitle' => $def['subtitle'] ?? '',
                'route' => route('master.data', $type),
                'count' => (int) ($entryCounts[$type] ?? 0),
                'badge' => (config('master.groups')[$def['group'] ?? 'sistem'] ?? 'Referensi'),
            ];
        }

        $q = mb_strtolower(trim($this->search));
        $filterFn = function (array $card) use ($q): bool {
            if ($this->activeGroup !== 'all' && $card['group'] !== $this->activeGroup) {
                return false;
            }
            if ($q === '') {
                return true;
            }

            return str_contains(mb_strtolower($card['title'].' '.$card['subtitle'].' '.$card['badge']), $q);
        };

        $filteredCore = array_values(array_filter($coreCards, $filterFn));
        $filteredLookups = array_values(array_filter($lookupCards, $filterFn));

        return view('livewire.master.hub', [
            'coreCards' => $filteredCore,
            'lookupCards' => $filteredLookups,
            'totalModules' => count($coreCards) + count($lookupCards),
        ])->layout('components.layouts.app', ['title' => 'Pusat Master Data']);
    }
}
