<?php

namespace App\Support\Security;

use App\Helpers\RoleHelper;
use App\Livewire\Aircraft\History as AircraftHistory;
use App\Livewire\AuditTrail\Index as AuditTrailIndex;
use App\Livewire\Documents\Center as DocumentsCenter;
use App\Livewire\Documents\Master as DocumentsMaster;
use App\Livewire\Documents\TaskCards as DocumentsTaskCards;
use App\Livewire\Master\Aircraft as MasterAircraft;
use App\Livewire\Master\Airports as MasterAirports;
use App\Livewire\Master\Aocs as MasterAocs;
use App\Livewire\Master\Approvals as MasterApprovals;
use App\Livewire\Master\CapacityConfig as MasterCapacityConfig;
use App\Livewire\Master\Categories as MasterCategories;
use App\Livewire\Master\CbmStations as MasterCbmStations;
use App\Livewire\Master\Checklists as MasterChecklists;
use App\Livewire\Master\Codes as MasterCodes;
use App\Livewire\Master\ComplianceKpi as MasterComplianceKpi;
use App\Livewire\Master\Divisions as MasterDivisions;
use App\Livewire\Master\Entries as MasterEntries;
use App\Livewire\Master\Hub as MasterHub;
use App\Livewire\Master\ImsStock as MasterImsStock;
use App\Livewire\Master\PaintingAiecCapacity as MasterPaintingAiecCapacity;
use App\Livewire\Master\Positions as MasterPositions;
use App\Livewire\Master\PptThemes as MasterPptThemes;
use App\Livewire\Master\RoleTiers as MasterRoleTiers;
use App\Livewire\Master\RonConfig as MasterRonConfig;
use App\Livewire\Master\Workshop as MasterWorkshop;
use App\Livewire\Modules\AcHealthy\Index as AcHealthyIndex;
use App\Livewire\Modules\AcMovement\Index as AcMovementIndex;
use App\Livewire\Modules\AircraftCleaning\CapacityView as CleaningCapacityView;
use App\Livewire\Modules\AircraftCleaning\CleaningLog as CleaningLog;
use App\Livewire\Modules\AircraftCleaning\DailyReport as CleaningDailyReport;
use App\Livewire\Modules\AircraftCleaning\DeepCleaning as CleaningDeep;
use App\Livewire\Modules\AircraftCleaning\Exterior as CleaningExterior;
use App\Livewire\Modules\AircraftCleaning\General as CleaningGeneral;
use App\Livewire\Modules\AircraftCleaning\GeneralCleaning as CleaningGeneralCleaning;
use App\Livewire\Modules\AircraftCleaning\GeneralExterior as CleaningGeneralExterior;
use App\Livewire\Modules\AircraftCleaning\GeneralInterior as CleaningGeneralInterior;
use App\Livewire\Modules\AircraftCleaning\Hub as CleaningHub;
use App\Livewire\Modules\AircraftCleaning\Interior as CleaningInterior;
use App\Livewire\Modules\AircraftCleaning\LongGroundTime as CleaningLgt;
use App\Livewire\Modules\AircraftCleaning\MaterialStock as CleaningMaterialStock;
use App\Livewire\Modules\AircraftCleaning\Sync as CleaningSync;
use App\Livewire\Modules\AircraftCleaning\Transit as CleaningTransit;
use App\Livewire\Modules\AircraftRotation\Index as AircraftRotationIndex;
use App\Livewire\Modules\Assessment\Index as AssessmentIndex;
use App\Livewire\Modules\Assets\Index as AssetsIndex;
use App\Livewire\Modules\Attendance\Index as AttendanceIndex;
use App\Livewire\Modules\Capacity\Index as CapacityIndex;
use App\Livewire\Modules\CmlLog\Index as CmlLogIndex;
use App\Livewire\Modules\CmlLog\Pivot as CmlLogPivot;
use App\Livewire\Modules\Compliance\Index as ComplianceIndex;
use App\Livewire\Modules\DailyBeautification\Index as DailyBeautificationIndex;
use App\Livewire\Modules\DailyJobAssigment\Index as DjaIndex;
use App\Livewire\Modules\DailyReport\Index as DailyReportIndex;
use App\Livewire\Modules\DjaNsrdiR00\Index as DjaNsrdiR00Index;
use App\Livewire\Modules\DmiLog\Index as DmiLogIndex;
use App\Livewire\Modules\Documents\Index as HrDocumentsIndex;
use App\Livewire\Modules\Fumigation\Index as FumigationIndex;
use App\Livewire\Modules\Hr\Employees as HrEmployees;
use App\Livewire\Modules\Hr\Training as HrTraining;
use App\Livewire\Modules\IctFinding\Index as IctFindingIndex;
use App\Livewire\Modules\IctFindingQaa\Index as IctFindingQaaIndex;
use App\Livewire\Modules\Ims\Approval\Index as ImsApprovalIndex;
use App\Livewire\Modules\Ims\Katalog\Index as ImsKatalogIndex;
use App\Livewire\Modules\Ims\Master\AircraftTypes as ImsMasterAircraftTypes;
use App\Livewire\Modules\Ims\Master\Categories as ImsMasterCategories;
use App\Livewire\Modules\Ims\Master\Index as ImsMasterIndex;
use App\Livewire\Modules\Ims\Master\Items as ImsMasterItems;
use App\Livewire\Modules\Ims\Master\Locations as ImsMasterLocations;
use App\Livewire\Modules\Ims\Master\Suppliers as ImsMasterSuppliers;
use App\Livewire\Modules\Ims\Master\Units as ImsMasterUnits;
use App\Livewire\Modules\Ims\Opname\Index as ImsOpnameIndex;
use App\Livewire\Modules\Ims\Peminjaman\Index as ImsPeminjamanIndex;
use App\Livewire\Modules\Ims\Penerimaan\Index as ImsPenerimaanIndex;
use App\Livewire\Modules\Ims\Repair\Index as ImsRepairIndex;
use App\Livewire\Modules\Ims\Report\Index as ImsReportIndex;
use App\Livewire\Modules\Ims\Transfer\Index as ImsTransferIndex;
use App\Livewire\Modules\Inspection\AcSurveillance;
use App\Livewire\Modules\Inspection\AircraftCondition;
use App\Livewire\Modules\Inspection\IctFindings;
use App\Livewire\Modules\Inspection\PnInvestigate;
use App\Livewire\Modules\Inspection\PnMaster;
use App\Livewire\Modules\Inspection\ProductionSurveillance;
use App\Livewire\Modules\Inspection\SelfAudit;
use App\Livewire\Modules\JobDesk\Index as JobDeskIndex;
use App\Livewire\Modules\LeaderReport\Index as LeaderReportIndex;
use App\Livewire\Modules\Lgt\Index as LgtIndex;
use App\Livewire\Modules\Manual\Index as ManualIndex;
use App\Livewire\Modules\NsrdiLog\Index as NsrdiLogIndex;
use App\Livewire\Modules\NsrdiNoSpare\Index as NsrdiNoSpareIndex;
use App\Livewire\Modules\NsrdiOverdue\Index as NsrdiOverdueIndex;
use App\Livewire\Modules\Painting\DailyReport as PaintingDailyReport;
use App\Livewire\Modules\Ppo\Index as PpoIndex;
use App\Livewire\Modules\Reporting\Index as ReportingIndex;
use App\Livewire\Modules\Roster\Index as RosterIndex;
use App\Livewire\Modules\Sources\Index as SourcesIndex;
use App\Livewire\Modules\Spd\Index as SpdIndex;
use App\Livewire\Modules\SpecialistProject\Index as SpecialistProjectIndex;
use App\Livewire\Modules\Stretcher\Index as StretcherIndex;
use App\Livewire\Modules\TransitCheck\Index as TransitCheckIndex;
use App\Livewire\Modules\WoLog\Index as WoLogIndex;
use App\Livewire\Modules\Workforce\Dashboard as WorkforceDashboard;
use App\Livewire\Overview;
use App\Livewire\Profile\Index as ProfileIndex;
use App\Livewire\Reports\ComplianceQuality;
use App\Livewire\Reports\DocumentAccuracy;
use App\Livewire\Reports\Executive;
use App\Livewire\Reports\Insights;
use App\Livewire\Reports\Kpi;
use App\Livewire\Reports\KpiDashboard;
use App\Livewire\Reports\KpiScorecard;
use App\Livewire\Reports\Lgt as ReportLgt;
use App\Livewire\Reports\Manpower;
use App\Livewire\Reports\MonthlyReport;
use App\Livewire\Reports\NsrdiPivot;
use App\Livewire\Reports\Summary;
use App\Livewire\Reports\WeeklyProduction;
use App\Livewire\Roles\Index as RolesIndex;
use App\Livewire\Sync\Log as SyncLog;
use App\Livewire\Tools\Equipment as ToolsEquipment;
use App\Livewire\Users\Index as UsersIndex;

/**
 * Single source of truth for per-module Read-Only vs CRUD permissions, routes, and Livewire components.
 */
class ModuleAccessRegistry
{
    public const GRANULAR_MARKER = 'rbac.granular';

    /** @var array<string, array{title: string, desc: string}> */
    public const GROUP_META = [
        'main' => [
            'title' => 'Utama & Riwayat Pesawat',
            'desc' => 'Ringkasan eksekutif dan riwayat perawatan per registrasi pesawat.',
        ],
        'production' => [
            'title' => 'Production (CBM, Painting & AIEC)',
            'desc' => 'Jobdesk station, DJA, log teknis kabin, cleaning, pergerakan pesawat, dan laporan harian.',
        ],
        'inspection' => [
            'title' => 'Inspection & Surveillance',
            'desc' => 'AC Surveillance, AC Condition, Self Audit, ICT Findings, dan investigasi part number.',
        ],
        'development' => [
            'title' => 'Development, HR & Capacity',
            'desc' => 'Workforce dashboard, database karyawan, presensi, training, SPD, assessment, roster, dan capacity.',
        ],
        'supporting' => [
            'title' => 'Supporting, IMS & Asset',
            'desc' => 'Gudang suku cadang (IMS), aset, tools & equipment, manual PDF, dan kepatuhan 5R.',
        ],
        'analytics' => [
            'title' => 'Analytics & Reporting',
            'desc' => 'KPI dashboard, scorecard, laporan produksi mingguan/bulanan, executive report, dan sync log.',
        ],
        'master_data' => [
            'title' => 'Master Data & Referensi',
            'desc' => 'Pusat master data, approval matrix, bandara, pesawat, checklist, workshop, dan sumber data.',
        ],
        'security' => [
            'title' => 'Sistem & Keamanan',
            'desc' => 'Pengelolaan akun pengguna, peran & hak akses, tema PPT, dan audit trail.',
        ],
        'documents' => [
            'title' => 'Pusat Dokumen & Profil',
            'desc' => 'Pusat dokumen SOP/CMPM, library task card, master dokumen, dan profil pengguna.',
        ],
    ];

    /**
     * @var array<string, array<string, mixed>>|null
     */
    private static ?array $cachedModules = null;

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        if (self::$cachedModules !== null) {
            return self::$cachedModules;
        }

        $masterHubLegacyRoles = [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA];
        $masterApprovalViewRoles = [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA];
        $masterApprovalManageRoles = [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY];
        $masterAdminManageRoles = [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY];
        $toolsLegacyRoles = array_merge([
            RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::ADMIN_CGK,
            RoleHelper::PIC_CBM, RoleHelper::PIC_PAINTING, RoleHelper::PIC_AIEC, RoleHelper::PIC_SUPPORTING, RoleHelper::PIC_FINISHING,
            RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::PIC_CBM_DEVELOPMENT,
        ], RoleHelper::KORHUB_ROLES);
        $executiveLegacyRoles = array_merge([
            RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::PIC_CBM, RoleHelper::PIC_PAINTING,
            RoleHelper::PIC_AIEC, RoleHelper::PIC_SUPPORTING, RoleHelper::PIC_FINISHING, RoleHelper::ADMIN_CGK, RoleHelper::COD,
            RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::PIC_CBM_DEVELOPMENT,
        ], RoleHelper::KORHUB_ROLES);

        $modules = [
            // ── 1. MAIN ──────────────────────────────────────────────────────
            self::def('overview', 'main', 'Overview', 'Halaman ringkasan utama performa operasional.', false, 'module.overview.view', null, [
                'legacy_view' => ['kpi.view'],
                'routes' => ['overview.index'],
                'components' => [Overview::class],
            ]),
            self::def('aircraft_history', 'main', 'Aircraft History', 'Riwayat temuan, status kabin, dan dokumen per registrasi pesawat.', false, 'menu.aircraft_history', null, [
                'legacy_roles' => RoleHelper::AIRCRAFT_HISTORY_ROLES,
                'routes' => ['aircraft.history', 'aircraft.history.export.pdf', 'aircraft.history.export.excel'],
                'components' => [AircraftHistory::class],
            ]),

            // ── 2. PRODUCTION ────────────────────────────────────────────────
            self::def('jobs', 'production', 'Job (Jobdesk STA)', 'Daftar pekerjaan per Plan STA beserta update Closed/Open & upload evidence.', true, 'module.jobs.view', 'module.jobs.manage', [
                'legacy_view' => ['menu.production', 'menu.painting', 'menu.cleaning', 'lgt.view', 'menu.ict', 'kpi.view'],
                'legacy_manage' => ['menu.production', 'menu.painting', 'menu.cleaning', 'lgt.manage', 'menu.ict'],
                'routes' => ['modules.jobs'],
                'components' => [JobDeskIndex::class],
            ]),
            self::def('dja', 'production', 'DJA (Daily Job Assignment)', 'Sync Google Sheet / import Excel DJA, Sortir Checkbox, dan Quick Filter.', true, 'menu.cabin.dja', 'menu.cabin.dja.manage', [
                'legacy_view' => ['menu.production'],
                'legacy_manage' => ['menu.production'],
                'routes' => ['modules.dja'],
                'components' => [DjaIndex::class],
            ]),
            self::def('dja_r00', 'production', 'DJA NSRDI R00', 'Pre-release readiness planning NSRDI R00 per station & AOC.', true, 'module.dja_r00.view', 'module.dja_r00.manage', [
                'legacy_view' => ['menu.production'],
                'legacy_manage' => ['menu.production'],
                'routes' => ['modules.dja-nsrdi-r00'],
                'components' => [DjaNsrdiR00Index::class],
            ]),
            self::def('cml', 'production', 'CML (Cabin Maintenance Log)', 'Log teknis kabin & pivot CML.', true, 'menu.cabin.cml', 'menu.cabin.cml.manage', [
                'legacy_view' => ['menu.production'],
                'legacy_manage' => ['menu.production'],
                'routes' => ['modules.cml', 'modules.cml.pivot'],
                'components' => [CmlLogIndex::class, CmlLogPivot::class],
            ]),
            self::def('nsrdi', 'production', 'NSRDI Logs', 'Non-Routine Defect Item CBM & Painting.', true, 'menu.cabin.nsrdi', 'menu.cabin.nsrdi.manage', [
                'extra_view' => ['menu.painting.nsrdi'],
                'extra_manage' => ['menu.painting.nsrdi.manage'],
                'legacy_view' => ['menu.production', 'menu.painting'],
                'legacy_manage' => ['menu.production', 'menu.painting'],
                'routes' => ['modules.nsrdi', 'modules.painting.nsrdi'],
                'components' => [NsrdiLogIndex::class],
            ]),
            self::def('wo', 'production', 'WO (Work Order)', 'Daftar Work Order & kategori pekerjaan kabin.', true, 'menu.cabin.wo', 'menu.cabin.wo.manage', [
                'legacy_view' => ['menu.production'],
                'legacy_manage' => ['menu.production'],
                'routes' => ['modules.wo'],
                'components' => [WoLogIndex::class],
            ]),
            self::def('dmi', 'production', 'DMI (Deferred Maintenance)', 'Daftar Deferred Maintenance Item.', true, 'menu.cabin.dmi', 'menu.cabin.dmi.manage', [
                'legacy_view' => ['menu.production'],
                'legacy_manage' => ['menu.production'],
                'routes' => ['modules.dmi'],
                'components' => [DmiLogIndex::class],
            ]),
            self::def('ppo', 'production', 'PPO • Paint Peel Off', 'Jadwal & tracking Paint Peel Off armada.', true, 'module.ppo.view', 'module.ppo.manage', [
                'legacy_view' => ['menu.production', 'menu.painting'],
                'legacy_manage' => ['menu.production', 'menu.painting'],
                'routes' => ['modules.ppo'],
                'components' => [PpoIndex::class],
            ]),
            self::def('fumigation', 'production', 'Fumigation WO', 'Work order & jadwal fumigasi kabin pesawat.', true, 'module.fumigation.view', 'module.fumigation.manage', [
                'legacy_view' => ['menu.production', 'menu.cleaning'],
                'legacy_manage' => ['menu.production', 'menu.cleaning'],
                'routes' => ['modules.fumigation'],
                'components' => [FumigationIndex::class],
            ]),
            self::def('stretcher', 'production', 'Stretcher Records', 'Inventaris unit stretcher dan riwayat pergerakan medevac.', true, 'menu.cabin.stretcher', 'menu.cabin.stretcher.manage', [
                'legacy_view' => ['menu.production'],
                'legacy_manage' => ['menu.production'],
                'routes' => ['modules.stretcher.index'],
                'components' => [StretcherIndex::class],
            ]),
            self::def('dbi', 'production', 'DBI (Daily Beautification)', 'Laporan & monitoring Daily Beautification Inspection.', true, 'menu.cabin.dbi', 'menu.cabin.dbi.manage', [
                'legacy_view' => ['menu.production'],
                'legacy_manage' => ['menu.production'],
                'routes' => ['modules.dbi'],
                'components' => [DailyBeautificationIndex::class],
            ]),
            self::def('lgt', 'production', 'LGT (Long Ground Time)', 'Monitoring dan eksekusi task Long Ground Time.', true, 'lgt.view', 'lgt.manage', [
                'extra_manage' => ['lgt.plan'],
                'routes' => ['modules.lgt'],
                'components' => [LgtIndex::class],
            ]),
            self::def('cleaning', 'production', 'Aircraft Cleaning (AIEC)', 'Hub cleaning log (Deep, General, Interior, Exterior, Transit, Sync).', true, 'menu.cleaning.hub', 'menu.cleaning.hub.manage', [
                'legacy_view' => ['menu.cleaning'],
                'legacy_manage' => ['menu.cleaning'],
                'routes' => [
                    'modules.cleaning.hub', 'modules.cleaning.deep', 'modules.cleaning.general-cleaning',
                    'modules.cleaning.general', 'modules.cleaning.interior', 'modules.cleaning.exterior',
                    'modules.cleaning.gci', 'modules.cleaning.gce', 'modules.cleaning.lgt', 'modules.cleaning.sync',
                ],
                'components' => [
                    CleaningHub::class, CleaningDeep::class, CleaningGeneralCleaning::class, CleaningGeneral::class,
                    CleaningInterior::class, CleaningExterior::class, CleaningGeneralInterior::class,
                    CleaningGeneralExterior::class, CleaningLgt::class, CleaningSync::class,
                    CleaningCapacityView::class, CleaningLog::class, CleaningTransit::class,
                ],
            ]),
            self::def('cleaning_materials', 'production', 'AIEC Stock Material', 'Stok material cleaning AIEC, pemakaian pesawat, dan compare all STA.', true, 'module.cleaning_materials.view', 'module.cleaning_materials.manage', [
                'legacy_view' => ['menu.cleaning', 'menu.inventory'],
                'legacy_manage' => ['menu.cleaning', 'menu.inventory'],
                'routes' => ['modules.cleaning.materials'],
                'components' => [CleaningMaterialStock::class],
            ]),
            self::def('ac_healthy', 'production', 'AC Healthy', 'Monitoring indeks kesehatan kebersihan dan kabin pesawat.', true, 'module.ac_healthy.view', 'module.ac_healthy.manage', [
                'legacy_view' => ['menu.production', 'menu.cleaning'],
                'legacy_manage' => ['menu.production', 'menu.cleaning'],
                'routes' => ['modules.ac-healthy'],
                'components' => [AcHealthyIndex::class],
            ]),
            self::def('transit_check', 'production', 'Transit Check', 'Pencatatan dan pemantauan Transit Check armada.', true, 'module.transit_check.view', 'module.transit_check.manage', [
                'legacy_view' => ['menu.production', 'menu.cleaning'],
                'legacy_manage' => ['menu.production', 'menu.cleaning'],
                'routes' => ['modules.transit-check'],
                'components' => [TransitCheckIndex::class],
            ]),
            self::def('specialist', 'production', 'Specialist Project', 'Tracking project khusus dan pekerjaan bengkel kabin.', true, 'module.specialist.view', 'module.specialist.manage', [
                'legacy_view' => ['menu.production'],
                'legacy_manage' => ['menu.production'],
                'routes' => ['modules.specialist'],
                'components' => [SpecialistProjectIndex::class],
            ]),
            self::def('ac_movement', 'production', 'Aircraft Movement', 'Live tracking pergerakan pesawat dan jadwal RON.', true, 'menu.capacity.movement', 'menu.capacity.movement.manage', [
                'legacy_view' => ['menu.capacity', 'menu.production'],
                'legacy_manage' => ['menu.capacity', 'menu.production'],
                'routes' => ['modules.ac-movement'],
                'components' => [AcMovementIndex::class],
            ]),
            self::def('aircraft_rotation', 'production', 'Aircraft Rotation', 'Import & jadwal rotasi pesawat harian.', true, 'menu.capacity.rotation', 'menu.capacity.rotation.manage', [
                'legacy_view' => ['menu.capacity', 'menu.production'],
                'legacy_manage' => ['menu.capacity', 'menu.production', 'lgt.plan', 'lgt.manage'],
                'routes' => ['modules.aircraft-rotation', 'rotations.view', 'rotations.pdf', 'rotations.download', 'import.aircraft-rotation'],
                'components' => [AircraftRotationIndex::class],
            ]),
            self::def('reporting', 'production', 'Reporting (Input & Import)', 'Penginputan dan import laporan harian operasional.', true, 'module.reporting.view', 'module.reporting.manage', [
                'legacy_view' => ['menu.production', 'menu.painting', 'menu.cleaning'],
                'legacy_manage' => ['menu.production', 'menu.painting', 'menu.cleaning'],
                'routes' => ['modules.reporting', 'reports.template.download'],
                'components' => [ReportingIndex::class],
            ]),
            self::def('daily_report_cbm', 'production', 'Daily Report CBM', 'Rekap dan closing laporan harian CBM.', true, 'menu.cabin.daily_report', 'menu.cabin.daily_report.manage', [
                'legacy_view' => ['menu.production', 'menu.painting'],
                'legacy_manage' => ['menu.production', 'menu.painting'],
                'routes' => ['modules.daily-report'],
                'components' => [DailyReportIndex::class],
            ]),
            self::def('daily_report_aiec', 'production', 'Daily Report AIEC', 'Rekap dan export laporan harian AIEC Cleaning.', true, 'menu.cleaning.daily_report', 'menu.cleaning.daily_report.manage', [
                'legacy_view' => ['menu.cleaning'],
                'legacy_manage' => ['menu.cleaning'],
                'routes' => ['modules.cleaning.daily-report'],
                'components' => [CleaningDailyReport::class],
            ]),
            self::def('daily_report_painting', 'production', 'Daily Report Painting', 'Rekap dan pengelolaan laporan harian Aircraft Painting.', true, 'menu.painting.daily_report', 'menu.painting.daily_report.manage', [
                'legacy_view' => ['menu.painting', 'menu.production'],
                'legacy_manage' => ['menu.painting', 'menu.production'],
                'routes' => ['modules.painting.daily-report'],
                'components' => [PaintingDailyReport::class],
            ]),
            self::def('leader_report', 'production', 'STA Report (Laporan Leader)', 'Verifikasi & closing laporan harian leader station.', true, 'leader.import', 'leader.import.manage', [
                'legacy_manage' => ['leader.import'],
                'routes' => ['modules.leader-report'],
                'components' => [LeaderReportIndex::class],
            ]),
            self::def('nsrdi_overdue', 'production', 'NSRDI Overdue', 'Monitoring NSRDI melewati jatuh tempo & stok IMS.', true, 'menu.nsrdi.overdue', 'menu.nsrdi.overdue.manage', [
                'legacy_view' => ['menu.nsrdi', 'menu.production'],
                'legacy_manage' => ['menu.nsrdi', 'menu.production'],
                'routes' => ['modules.nsrdi-overdue'],
                'components' => [NsrdiOverdueIndex::class],
            ]),
            self::def('nsrdi_no_spare', 'production', 'NSRDI No Spare', 'Monitoring NSRDI terkendala suku cadang.', true, 'menu.nsrdi.no_spare', 'menu.nsrdi.no_spare.manage', [
                'legacy_view' => ['menu.nsrdi'],
                'legacy_manage' => ['menu.nsrdi'],
                'routes' => ['modules.nsrdi-no-spare'],
                'components' => [NsrdiNoSpareIndex::class],
            ]),
            self::def('nsrdi_pivot', 'production', 'NSRDI by AOC (Pivot)', 'Tabel pivot NSRDI deployed vs closed per AOC.', false, 'menu.nsrdi.pivot', null, [
                'legacy_view' => ['kpi.view'],
                'routes' => ['reports.nsrdi-pivot'],
                'components' => [NsrdiPivot::class],
            ]),

            // ── 3. INSPECTION ────────────────────────────────────────────────
            self::def('ac_surveillance', 'inspection', 'AC Surveillance', 'Inspeksi AC Surveillance & tindak lanjut defect.', true, 'module.ac_surveillance.view', 'module.ac_surveillance.manage', [
                'legacy_view' => ['menu.production', 'menu.ict', 'kpi.view'],
                'legacy_manage' => ['menu.production', 'menu.ict'],
                'routes' => ['modules.inspection.ac-surveillance', 'modules.inspection.acsc.pdf', 'modules.inspection.acsc.photo'],
                'components' => [AcSurveillance::class],
            ]),
            self::def('aircraft_condition', 'inspection', 'AC Condition', 'Skor kondisi kabin armada & leaderboard VIP.', true, 'module.aircraft_condition.view', 'module.aircraft_condition.manage', [
                'legacy_view' => ['menu.production', 'menu.ict', 'kpi.view'],
                'legacy_manage' => ['menu.production', 'menu.ict'],
                'routes' => ['modules.inspection.aircraft-condition'],
                'components' => [AircraftCondition::class],
            ]),
            self::def('self_audit', 'inspection', 'Self Audit', 'Audit internal station & penutupan defect dengan foto.', true, 'module.self_audit.view', 'module.self_audit.manage', [
                'legacy_view' => ['menu.production', 'menu.cleaning', 'menu.painting', 'kpi.view'],
                'legacy_manage' => ['menu.production', 'menu.cleaning', 'menu.painting'],
                'routes' => ['modules.inspection.self-audit', 'modules.inspection.self-audit.pdf', 'modules.inspection.self-audit.defect-photo'],
                'components' => [SelfAudit::class],
            ]),
            self::def('ict_findings', 'inspection', 'ICT Findings (PI & QAA)', 'Pencatatan dan tindak lanjut temuan ICT PI & QAA.', true, 'menu.ict.pi', 'menu.ict.manage', [
                'extra_view' => ['menu.ict.qaa'],
                'legacy_view' => ['menu.ict', 'menu.production', 'kpi.view'],
                'legacy_manage' => ['menu.ict', 'menu.production'],
                'routes' => ['modules.inspection.ict-findings', 'modules.ict-pi', 'modules.ict-qaa'],
                'components' => [IctFindings::class, IctFindingIndex::class, IctFindingQaaIndex::class],
            ]),
            self::def('production_surveillance', 'inspection', 'Production Surveillance', 'Surveillance kepatuhan produksi di lapangan.', true, 'module.production_surveillance.view', 'module.production_surveillance.manage', [
                'legacy_view' => ['menu.production', 'menu.cleaning', 'menu.painting', 'kpi.view'],
                'legacy_manage' => ['menu.production', 'menu.cleaning', 'menu.painting'],
                'routes' => ['modules.inspection.production-surveillance'],
                'components' => [ProductionSurveillance::class],
            ]),
            self::def('pn_master', 'inspection', 'P/N Master Catalog', 'Katalog master Part Number & deskripsi komponen.', true, 'module.pn_master.view', 'module.pn_master.manage', [
                'legacy_view' => ['menu.production', 'kpi.view'],
                'legacy_manage' => ['menu.production'],
                'routes' => ['modules.inspection.pn-master'],
                'components' => [PnMaster::class],
            ]),
            self::def('pn_investigate', 'inspection', 'PN Investigate', 'Investigasi tren gangguan per Part Number.', true, 'module.pn_investigate.view', 'module.pn_investigate.manage', [
                'legacy_view' => ['menu.production', 'kpi.view'],
                'legacy_manage' => ['menu.production'],
                'routes' => ['modules.inspection.pn-investigate'],
                'components' => [PnInvestigate::class],
            ]),

            // ── 4. DEVELOPMENT, HR & CAPACITY ────────────────────────────────
            self::def('workforce_dashboard', 'development', 'Workforce Dashboard', 'Ringkasan personel, cuti, presensi, dan pengajuan workforce.', true, 'module.workforce_dashboard.view', 'module.workforce_dashboard.manage', [
                'extra_manage' => ['workforce.request', 'workforce.approve'],
                'legacy_view' => ['kpi.view', 'hr.view', 'attendance.view', 'workforce.request', 'workforce.approve', 'menu.production', 'menu.painting', 'menu.cleaning', 'registry.assess_internal.view', 'registry.assess_hc.view'],
                'legacy_manage' => ['hr.manage', 'workforce.request', 'workforce.approve'],
                'routes' => ['modules.workforce-dashboard'],
                'components' => [WorkforceDashboard::class],
            ]),
            self::def('hr_employees', 'development', 'Employee Database & Expiry', 'Database karyawan dan Quick Access masa berlaku sertifikasi/PAS.', true, 'hr.view', 'hr.manage', [
                'routes' => ['hr.employees'],
                'components' => [HrEmployees::class],
            ]),
            self::def('attendance', 'development', 'Attendance & Discipline', 'Rekap presensi harian, ketidakhadiran, dan impor data presensi.', true, 'attendance.view', 'attendance.manage', [
                'legacy_manage' => ['hr.manage'],
                'routes' => ['attendance.index'],
                'components' => [AttendanceIndex::class],
            ]),
            self::def('hr_training', 'development', 'Training & Sertifikasi', 'Kelola kursus, jadwal, dan sertifikat training karyawan.', true, 'registry.training.view', 'registry.training.manage', [
                'extra_view' => ['hr.view', 'workforce.request', 'workforce.approve'],
                'extra_manage' => ['hr.manage', 'workforce.approve'],
                'routes' => ['hr.training'],
                'components' => [HrTraining::class],
            ]),
            self::def('spd', 'development', 'Official Travel (SPD)', 'Pengajuan, persetujuan, dan slip perjalanan dinas.', true, 'module.spd.view', 'module.spd.manage', [
                'extra_manage' => ['workforce.request', 'workforce.approve'],
                'legacy_view' => ['workforce.request', 'workforce.approve', 'hr.view', 'attendance.view', 'kpi.view', 'menu.production', 'menu.painting', 'menu.cleaning'],
                'legacy_manage' => ['workforce.request', 'workforce.approve', 'hr.manage'],
                'routes' => ['modules.spd', 'modules.spd.slip'],
                'components' => [SpdIndex::class],
            ]),
            self::def('hr_documents', 'development', 'Airport Pass & ID Cards', 'Tracking masa berlaku PAS bandara & ID Card karyawan.', true, 'registry.pas.view', 'registry.pas.manage', [
                'extra_view' => ['hr.view', 'hr.view_all', 'hr.manage'],
                'extra_manage' => ['hr.manage'],
                'routes' => ['hr.documents'],
                'components' => [HrDocumentsIndex::class],
            ]),
            self::def('assessment', 'development', 'Assessment (Internal & HC)', 'Penilaian kompetensi internal & Human Capital.', true, 'registry.assess_internal.view', 'registry.assess_internal.manage', [
                'extra_view' => ['registry.assess_hc.view'],
                'extra_manage' => ['registry.assess_hc.manage', 'workforce.request', 'workforce.approve'],
                'legacy_view' => ['workforce.request', 'workforce.approve', 'hr.view', 'attendance.view', 'kpi.view', 'menu.production', 'menu.painting', 'menu.cleaning'],
                'legacy_manage' => ['workforce.request', 'workforce.approve'],
                'routes' => ['modules.assessment'],
                'components' => [AssessmentIndex::class],
            ]),
            self::def('employee_forms', 'development', 'Employee Forms (Registry)', 'Formulir & administrasi kerja karyawan.', true, 'registry.form.view', 'registry.form.manage', [
                'routes' => [],
                'components' => [],
            ]),
            self::def('roster', 'development', 'Roster & Manpower', 'Jadwal shift harian, rencana kerja, dan koreksi ketidaksesuaian roster.', true, 'module.roster.view', 'module.roster.manage', [
                'extra_manage' => ['workforce.request', 'workforce.approve'],
                'legacy_view' => ['kpi.view', 'hr.view', 'attendance.view', 'workforce.request', 'workforce.approve', 'menu.production', 'menu.painting', 'menu.cleaning'],
                'legacy_manage' => ['hr.manage', 'workforce.request', 'workforce.approve', 'menu.production', 'menu.painting', 'menu.cleaning'],
                'routes' => ['modules.roster'],
                'components' => [RosterIndex::class],
            ]),
            self::def('capacity', 'development', 'Station Capacity & Target', 'Monitoring kapasitas manpower, pesawat RON, dan target station.', true, 'menu.capacity.index', 'menu.capacity.index.manage', [
                'legacy_view' => ['menu.capacity'],
                'legacy_manage' => ['menu.capacity'],
                'routes' => ['modules.capacity'],
                'components' => [CapacityIndex::class],
            ]),

            // ── 5. SUPPORTING, IMS & ASSET ───────────────────────────────────
            self::def('ims', 'supporting', 'Inventory Management (IMS)', 'Katalog gudang, permintaan barang, approval, opname, transfer, dan repair.', true, 'ims.catalog.view', 'ims.item.manage', [
                'extra_manage' => [
                    'ims.request.create', 'ims.approval.act', 'ims.stock.handover', 'ims.stock.in',
                    'ims.stock.adjust', 'ims.stock.transfer', 'ims.repair.request', 'ims.repair.manage', 'ims.master.manage',
                ],
                'legacy_view' => ['menu.inventory'],
                'legacy_manage' => ['menu.inventory'],
                'routes' => ['ims.*'],
                'components' => [
                    ImsKatalogIndex::class, ImsPeminjamanIndex::class, ImsApprovalIndex::class, ImsRepairIndex::class,
                    ImsPenerimaanIndex::class, ImsOpnameIndex::class, ImsTransferIndex::class, ImsReportIndex::class,
                    ImsMasterIndex::class, ImsMasterItems::class, ImsMasterCategories::class, ImsMasterUnits::class,
                    ImsMasterLocations::class, ImsMasterSuppliers::class, ImsMasterAircraftTypes::class,
                ],
            ]),
            self::def('assets', 'supporting', 'Asset Data', 'Inventaris aset operasional, QR tracking, peminjaman, dan maintenance.', true, 'asset.view', 'asset.manage', [
                'extra_manage' => ['asset.assign'],
                'routes' => ['assets.index'],
                'components' => [AssetsIndex::class],
            ]),
            self::def('tools_equipment', 'supporting', 'Tools & Equipment', 'Inventaris tools kerja, permintaan, dan pengiriman antar station.', true, 'menu.tools_equipment', 'menu.tools_equipment.manage', [
                'legacy_roles' => $toolsLegacyRoles,
                'routes' => ['tools.equipment'],
                'components' => [ToolsEquipment::class],
            ]),
            self::def('manual', 'supporting', 'Manual Reference (AMM/IPC/CMM)', 'Pencarian & baca dokumen PDF manual teknis beserta manajemen file PDF.', true, 'module.manual.view', 'module.manual.manage', [
                'legacy_view' => ['documents.view', 'menu.production', 'menu.painting', 'menu.cleaning', 'kpi.view', 'hr.view', 'attendance.view', 'asset.view', 'compliance.view', 'menu.inventory', 'menu.capacity', 'menu.ict', 'lgt.view', 'profile.view'],
                'legacy_manage' => ['documents.master.view', 'menu.production', 'sources.sync'],
                'legacy_roles' => $executiveLegacyRoles,
                'legacy_open_to_any_role' => true,
                'routes' => ['manual.index', 'manual.pdfs.view', 'manual.pdfs.download'],
                'components' => [ManualIndex::class],
            ]),
            self::def('compliance', 'supporting', 'Briefing & 5R Compliance', 'Upload dan monitoring kepatuhan briefing shift serta checklist 5R.', true, 'compliance.view', 'compliance.upload', [
                'routes' => ['compliance.daily'],
                'components' => [ComplianceIndex::class],
            ]),

            // ── 6. ANALYTICS & REPORTING ─────────────────────────────────────
            self::def('kpi_dashboard', 'analytics', 'KPI Dashboard, Scorecard & Monthly', 'Kartu KPI Dashboard, KPI Scorecard, dan Monthly Report.', false, 'kpi.view', null, [
                'routes' => ['kpi.dashboard', 'reports.kpi-scorecard', 'reports.monthly'],
                'components' => [KpiDashboard::class, KpiScorecard::class, MonthlyReport::class],
            ]),
            self::def('weekly_production', 'analytics', 'Weekly Production', 'Laporan capaian produksi mingguan per divisi dan station.', false, 'module.weekly_production.view', null, [
                'legacy_view' => ['kpi.view', 'menu.production'],
                'routes' => ['reports.weekly-production'],
                'components' => [WeeklyProduction::class],
            ]),
            self::def('executive_report', 'analytics', 'Executive Production Report', 'Laporan ringkasan eksekutif & export PDF meeting produksi.', false, 'reports.executive.view', null, [
                'legacy_roles' => $executiveLegacyRoles,
                'routes' => ['reports.executive', 'reports.executive.pdf'],
                'components' => [Executive::class],
            ]),
            self::def('report_kpi', 'analytics', 'KPI & Man Hours', 'Analisis KPI & serapan man hours karyawan.', false, 'reports.kpi.view', null, [
                'legacy_view' => ['menu.analytics'],
                'routes' => ['reports.kpi'],
                'components' => [Kpi::class],
            ]),
            self::def('report_summary', 'analytics', 'Production Summary', 'Ringkasan performa produksi dan komparasi periode.', false, 'reports.summary.view', null, [
                'legacy_view' => ['menu.analytics'],
                'routes' => ['reports.summary'],
                'components' => [Summary::class],
            ]),
            self::def('report_doc_accuracy', 'analytics', 'Document Accuracy', 'Analisis akurasi pencatatan dokumen DJA vs Daily Report.', false, 'reports.document_accuracy.view', null, [
                'legacy_view' => ['kpi.view'],
                'routes' => ['reports.document-accuracy'],
                'components' => [DocumentAccuracy::class],
            ]),
            self::def('report_lgt', 'analytics', 'LGT Monitoring Report', 'Laporan analisis Long Ground Time per station dan periode.', false, 'reports.lgt.view', null, [
                'legacy_view' => ['kpi.view'],
                'routes' => ['reports.lgt'],
                'components' => [ReportLgt::class],
            ]),
            self::def('report_manpower', 'analytics', 'Daily Manpower Report', 'Laporan ketersediaan dan distribusi manpower harian.', false, 'reports.manpower.view', null, [
                'legacy_view' => ['kpi.view'],
                'routes' => ['reports.manpower'],
                'components' => [Manpower::class],
            ]),
            self::def('report_insights', 'analytics', 'Advanced Pivot', 'Pivot analitik lanjutan lintas parameter produksi.', false, 'module.report_insights.view', null, [
                'legacy_view' => ['kpi.view'],
                'routes' => ['reports.insights'],
                'components' => [Insights::class],
            ]),
            self::def('report_compliance_quality', 'analytics', 'Compliance & Quality Analytics', 'Analisis kepatuhan pelaporan station, presensi harian, 5R, kualitas kabin, fumigasi, dan aging backlog.', false, 'module.report_compliance_quality.view', null, [
                'legacy_view' => ['kpi.view', 'menu.analytics', 'reports.executive.view'],
                'routes' => ['reports.compliance-quality'],
                'components' => [ComplianceQuality::class],
            ]),
            self::def('sync_log', 'analytics', 'GSS Sync Log', 'Pemantauan status sinkronisasi dua arah Google Sheets & resolve konflik.', true, 'module.sync_log.view', 'module.sync_log.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN, ...RoleHelper::COD_DESK],
                'routes' => ['sync.log'],
                'components' => [SyncLog::class],
            ]),

            // ── 7. MASTER DATA ───────────────────────────────────────────────
            self::def('master_hub', 'master_data', 'Pusat Master Data', 'Pusat navigasi konfigurasi seluruh master data sistem.', false, 'master.system.view', null, [
                'legacy_view' => ['master.airports.view', 'master.aircraft.view', 'master.capacity.view', 'master.divisions.view', 'master.positions.view', 'master.categories.view'],
                'legacy_roles' => $masterHubLegacyRoles,
                'routes' => ['master.hub'],
                'components' => [MasterHub::class],
            ]),
            self::def('master_dropdowns', 'master_data', 'Pilihan Dropdown & Aturan', 'Daftar pilihan dinamis (hold reason, team, shift, kategori, dll).', true, 'module.master_dropdowns.view', 'module.master_dropdowns.manage', [
                'legacy_view' => ['master.hold_reason.view', 'master.system.view'],
                'legacy_manage' => ['master.hold_reason.manage', 'master.system.manage'],
                'legacy_roles' => $masterAdminManageRoles,
                'routes' => ['master.data'],
                'components' => [MasterEntries::class],
            ]),
            self::def('master_approvals', 'master_data', 'Master Approval & Pengatur Stok IMS', 'Penunjukan PIC approval SPD/Training/IMS dan pengatur stok IMS.', true, 'module.master_approvals.view', 'module.master_approvals.manage', [
                'legacy_view' => ['security.roles.view', 'master.system.view'],
                'legacy_manage' => ['security.roles.view', 'master.system.manage'],
                'legacy_roles' => $masterApprovalViewRoles,
                'routes' => ['master.approvals', 'master.ims-stock'],
                'components' => [MasterApprovals::class, MasterImsStock::class],
            ]),
            self::def('master_aocs', 'master_data', 'Maskapai (AOC)', 'Master daftar maskapai dan kode AOC.', true, 'module.master_aocs.view', 'module.master_aocs.manage', [
                'legacy_view' => ['master.aircraft.view', 'master.system.view'],
                'legacy_manage' => ['master.aircraft.manage', 'master.system.manage'],
                'legacy_roles' => $masterAdminManageRoles,
                'routes' => ['master.aocs'],
                'components' => [MasterAocs::class],
            ]),
            self::def('master_airports', 'master_data', 'Stations & Timezone', 'Master data bandara, kode station, dan zona waktu.', true, 'master.airports.view', 'master.airports.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN, RoleHelper::DEPUTY],
                'routes' => ['master.airports'],
                'components' => [MasterAirports::class],
            ]),
            self::def('master_cbm_stations', 'master_data', 'CBM Station & Korhub', 'Pengaturan station CBM aktif dan pemetaan Korhub.', true, 'module.master_cbm_stations.view', 'module.master_cbm_stations.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::PIC_CBM_DEVELOPMENT],
                'routes' => ['master.cbm-stations'],
                'components' => [MasterCbmStations::class],
            ]),
            self::def('master_aircraft', 'master_data', 'Aircraft Registry', 'Master registrasi, tipe, dan konfigurasi pesawat.', true, 'master.aircraft.view', 'master.aircraft.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN, RoleHelper::DEPUTY],
                'routes' => ['master.aircraft'],
                'components' => [MasterAircraft::class],
            ]),
            self::def('master_checklists', 'master_data', 'Checklist Inspeksi', 'Master item checklist AC Condition dan Self Audit.', true, 'module.master_checklists.view', 'module.master_checklists.manage', [
                'legacy_view' => ['master.system.view'],
                'legacy_manage' => ['master.system.manage'],
                'legacy_roles' => [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION],
                'routes' => ['master.checklists'],
                'components' => [MasterChecklists::class],
            ]),
            self::def('master_compliance_kpi', 'master_data', 'Compliance, KPI & Defect/Shift Codes', 'Master parameter compliance, definisi KPI, kode defect, dan kode shift.', true, 'module.master_compliance_kpi.view', 'module.master_compliance_kpi.manage', [
                'legacy_view' => ['master.system.view'],
                'legacy_manage' => ['master.system.manage'],
                'legacy_roles' => [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA],
                'routes' => ['master.compliance-kpi', 'master.codes'],
                'components' => [MasterComplianceKpi::class, MasterCodes::class],
            ]),
            self::def('master_workshop', 'master_data', 'Workshop Catalog & Racks', 'Master katalog pekerjaan workshop kabin dan lokasi rak.', true, 'module.master_workshop.view', 'module.master_workshop.manage', [
                'legacy_view' => ['master.system.view'],
                'legacy_manage' => ['master.system.manage'],
                'legacy_roles' => [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION],
                'routes' => ['master.workshop'],
                'components' => [MasterWorkshop::class],
            ]),
            self::def('master_categories', 'master_data', 'Job Categories', 'Master kategori pekerjaan dan divisi pemilik.', true, 'master.categories.view', 'master.categories.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN],
                'routes' => ['master.categories'],
                'components' => [MasterCategories::class],
            ]),
            self::def('master_divisions', 'master_data', 'Divisions', 'Master daftar divisi perusahaan.', true, 'master.divisions.view', 'master.divisions.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN],
                'routes' => ['master.divisions'],
                'components' => [MasterDivisions::class],
            ]),
            self::def('master_positions', 'master_data', 'Positions', 'Master jabatan dan posisi karyawan.', true, 'master.positions.view', 'master.positions.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN],
                'routes' => ['master.positions'],
                'components' => [MasterPositions::class],
            ]),
            self::def('master_capacity', 'master_data', 'Master Kapasitas & Target', 'Konfigurasi target kapasitas station, Painting, dan AIEC.', true, 'master.capacity.view', 'master.capacity.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_PAINTING, RoleHelper::PIC_AIEC],
                'routes' => ['master.capacity-config', 'master.painting-aiec-capacity'],
                'components' => [MasterCapacityConfig::class, MasterPaintingAiecCapacity::class],
            ]),
            self::def('master_ron', 'master_data', 'RON Config', 'Konfigurasi aturan dan parameter pesawat RON.', true, 'module.master_ron.view', 'module.master_ron.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN, RoleHelper::COD],
                'routes' => ['master.ron-config'],
                'components' => [MasterRonConfig::class],
            ]),
            self::def('sources', 'master_data', 'Data Sources (Google Sheets)', 'Konfigurasi link Google Sheets dan pemicu sync manual.', true, 'sources.view', 'sources.sync', [
                'routes' => ['sources.index'],
                'components' => [SourcesIndex::class],
            ]),

            // ── 8. SYSTEM & SECURITY ─────────────────────────────────────────
            self::def('users', 'security', 'User Management', 'Buat, edit, reset password, dan aktif/nonaktifkan akun pengguna.', true, 'security.users.view', 'security.users.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN],
                'routes' => ['users.index'],
                'components' => [UsersIndex::class],
            ]),
            self::def('roles', 'security', 'Roles, Permissions & RBAC Tiers', 'Kelola role, matriks hak akses per modul, dan RBAC view-only tiers.', true, 'security.roles.view', 'security.roles.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN],
                'routes' => ['roles.index', 'master.rbac-tiers'],
                'components' => [RolesIndex::class, MasterRoleTiers::class],
            ]),
            self::def('ppt_themes', 'security', 'PPT Presentation Themes', 'Upload dan pilih tema presentasi eksekutif PPTX.', true, 'module.ppt_themes.view', 'module.ppt_themes.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY],
                'routes' => ['master.ppt-themes'],
                'components' => [MasterPptThemes::class],
            ]),
            self::def('audit', 'security', 'Audit Trail', 'Riwayat aktivitas perubahan data sensitif dan login.', false, 'security.audit.view', null, [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::PEMBINA],
                'routes' => ['audit.index'],
                'components' => [AuditTrailIndex::class],
            ]),

            // ── 9. DOCUMENTS & PROFILE ───────────────────────────────────────
            self::def('documents', 'documents', 'Document Center', 'Melihat dan mengunduh SOP, CMPM, template, dan regulasi.', false, 'documents.view', null, [
                'legacy_open_to_any_role' => true,
                'routes' => ['documents.index', 'documents.download'],
                'components' => [DocumentsCenter::class],
            ]),
            self::def('task_cards', 'documents', 'Task Card Library', 'Daftar task card dari DJA & manajemen template/file task card.', true, 'module.task_cards.view', 'module.task_cards.manage', [
                'legacy_view' => ['documents.view', 'menu.production'],
                'legacy_manage' => ['documents.master.view', 'menu.production'],
                'routes' => ['documents.task-cards', 'documents.task-cards.download'],
                'components' => [DocumentsTaskCards::class],
            ]),
            self::def('documents_master', 'documents', 'Documents Master', 'Upload, edit, dan hapus dokumen pada Document Center.', true, 'documents.master.view', 'documents.master.manage', [
                'legacy_roles' => [RoleHelper::SUPER_ADMIN],
                'routes' => ['documents.master'],
                'components' => [DocumentsMaster::class],
            ]),
            self::def('profile', 'documents', 'Profile & Password', 'Melihat profil karyawan dan mengganti password sendiri.', false, 'profile.view', null, [
                'legacy_open_to_any_role' => true,
                'routes' => ['profile.index'],
                'components' => [ProfileIndex::class],
            ]),
        ];

        $indexed = [];
        foreach ($modules as $mod) {
            $indexed[$mod['key']] = $mod;
        }

        return self::$cachedModules = $indexed;
    }

    /**
     * @return array<string, array{title: string, desc: string, modules: array<int, array<string, mixed>>}>
     */
    public static function groups(): array
    {
        $grouped = [];
        foreach (self::GROUP_META as $groupKey => $meta) {
            $grouped[$groupKey] = [
                'title' => $meta['title'],
                'desc' => $meta['desc'],
                'modules' => [],
            ];
        }

        foreach (self::all() as $mod) {
            $g = $mod['group'];
            if (isset($grouped[$g])) {
                $grouped[$g]['modules'][] = $mod;
            }
        }

        return $grouped;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    public static function supportsCrud(string $key): bool
    {
        return (bool) (self::get($key)['supports_crud'] ?? false);
    }

    public static function moduleKeyForRoute(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }

        foreach (self::all() as $key => $mod) {
            foreach ($mod['routes'] as $pattern) {
                if ($pattern === $routeName) {
                    return $key;
                }
                if (str_ends_with($pattern, '.*')) {
                    $prefix = substr($pattern, 0, -1);
                    if (str_starts_with($routeName, $prefix)) {
                        return $key;
                    }
                }
            }
        }

        return null;
    }

    public static function moduleKeyForComponent(string $componentClass): ?string
    {
        foreach (self::all() as $key => $mod) {
            if (in_array($componentClass, $mod['components'], true)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Every permission name referenced by the module matrix + special capabilities.
     *
     * @return array<int, string>
     */
    public static function allPermissionNames(): array
    {
        $perms = [self::GRANULAR_MARKER];

        foreach (self::all() as $mod) {
            $perms[] = $mod['view_permission'];
            if (! empty($mod['manage_permission'])) {
                $perms[] = $mod['manage_permission'];
            }
            foreach ($mod['extra_view_permissions'] as $p) {
                $perms[] = $p;
            }
            foreach ($mod['extra_manage_permissions'] as $p) {
                $perms[] = $p;
            }
        }

        foreach (array_keys(self::extraSpecialPermissions()) as $p) {
            $perms[] = $p;
        }

        return array_values(array_unique(array_filter($perms)));
    }

    /**
     * Fine-grained non-CRUD workflow capabilities displayed in the Role Matrix below modules.
     *
     * @return array<string, string>
     */
    public static function extraSpecialPermissions(): array
    {
        return [
            'hr.view_all' => 'HR: Lihat Karyawan Semua Divisi',
            'registry.view_all' => 'Registry & Compliance: Lihat Semua Divisi/Unit',
            'lgt.plan' => 'LGT: Buat & Edit Draft Rencana LGT (COD)',
            'asset.assign' => 'Asset: Peminjaman & Pengembalian Aset',
            'workforce.request' => 'Workforce: Ajukan Permintaan (SPD / Training / Assessment / Roster)',
            'workforce.approve' => 'Workforce: Setujui / Tolak Pengajuan Workforce',
            'ims.request.create' => 'IMS: Ajukan Permintaan Barang',
            'ims.request.view_own' => 'IMS: Lihat Permintaan Sendiri',
            'ims.request.view_all' => 'IMS: Lihat Semua Permintaan Barang',
            'ims.approval.view' => 'IMS: Lihat Antrean Persetujuan',
            'ims.approval.act' => 'IMS: Setujui / Tolak Permintaan Barang',
            'ims.stock.handover' => 'IMS: Serah Terima Barang Gudang',
            'ims.stock.in' => 'IMS: Penerimaan Barang Masuk',
            'ims.stock.adjust' => 'IMS: Stock Opname & Penyesuaian Saldo',
            'ims.stock.transfer' => 'IMS: Transfer Stok Antar Lokasi / Rak',
            'ims.repair.request' => 'IMS: Ajukan Barang Rusak untuk Repair',
            'ims.repair.manage' => 'IMS: Proses Barang Repair',
            'ims.report.view' => 'IMS: Lihat Laporan Mutasi & Stok',
            'ims.report.export' => 'IMS: Export Laporan Gudang',
            'ims.master.manage' => 'IMS: Kelola Master Barang, Kategori & Rak',
        ];
    }

    /**
     * @param  array<string, mixed>  $opts
     * @return array<string, mixed>
     */
    private static function def(
        string $key,
        string $group,
        string $label,
        string $description,
        bool $supportsCrud,
        string $viewPermission,
        ?string $managePermission,
        array $opts = []
    ): array {
        return [
            'key' => $key,
            'group' => $group,
            'label' => $label,
            'description' => $description,
            'supports_crud' => $supportsCrud,
            'view_permission' => $viewPermission,
            'manage_permission' => $managePermission,
            'extra_view_permissions' => $opts['extra_view'] ?? [],
            'extra_manage_permissions' => $opts['extra_manage'] ?? [],
            'legacy_view_permissions' => $opts['legacy_view'] ?? [],
            'legacy_manage_permissions' => $opts['legacy_manage'] ?? [],
            'legacy_roles' => $opts['legacy_roles'] ?? [],
            'legacy_open_to_any_role' => (bool) ($opts['legacy_open_to_any_role'] ?? false),
            'routes' => $opts['routes'] ?? [],
            'components' => $opts['components'] ?? [],
        ];
    }
}
