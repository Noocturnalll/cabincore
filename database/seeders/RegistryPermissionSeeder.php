<?php

namespace Database\Seeders;

use App\Helpers\RoleHelper;
use App\Models\Division;
use App\Models\Employee;
use App\Models\MasterEntry;
use App\Models\RegistryRecord;
use App\Models\User;
use App\Services\Auth\ModulePermissionService;
use App\Services\Master\MasterSettings;
use App\Support\Security\ModuleAccessRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * The access matrix. Creates the permissions, the five divisions and their roles, and decides what each role may
 * open. Safe to re-run: it only adds, except for the one-time clean-up of the old role / division names
 * (PIC Cabin -> PIC CBM, PIC AIC / PIC Irreg folded into AIEC / CBM, Team Irreg and AIC divisions retired).
 *
 * Divisions / PIC roles:  CBM (division "Cabin") | Painting | AIEC | Supporting | Finishing
 *
 * menu.* permissions decide which sidebar blocks - and the pages behind them - a role gets:
 *   menu.production  Cabin Maintenance: DJA, WO, DMI, CML, Daily Report, Laporan Leader, LGT (also COD)
 *   menu.painting    reduced block for Painting: NSRDI logs, Daily Report
 *   menu.cleaning    Aircraft Cleaning (all cleaning logs, daily report, sync)
 *   menu.nsrdi       NSRDI Management: overdue, no spare, pivot per AOC
 *   menu.ict         ICT findings
 *   menu.capacity    Capacity, Aircraft Rotation, AC Movement
 *   menu.inventory   Inventory (IMS); what can be done inside is decided by the ims.* permissions
 *   menu.analytics   Analitik (summary, KPI pages)
 */
class RegistryPermissionSeeder extends Seeder
{
    /** menu permission => roles that get it (Super Admin always gets everything through Gate::before and below) */
    private const MENUS = [
        'menu.production' => [RoleHelper::MANAGER, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::ADMIN_CGK, ...RoleHelper::CBM_PIC_ROLES, ...RoleHelper::COD_DESK, RoleHelper::KORHUB_1, RoleHelper::KORHUB_2, RoleHelper::KORHUB_3, RoleHelper::KORHUB_4, RoleHelper::KORHUB_5, RoleHelper::KORHUB_6, RoleHelper::KORHUB_7, RoleHelper::LEADER_CBM],
        'menu.painting' => [RoleHelper::PIC_PAINTING, RoleHelper::KORHUB_PAINTING],
        'menu.cleaning' => [RoleHelper::MANAGER, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::ADMIN_CGK, RoleHelper::PIC_AIEC, RoleHelper::ADMIN_AIEC, RoleHelper::KORHUB_1, RoleHelper::KORHUB_2, RoleHelper::KORHUB_3, RoleHelper::KORHUB_4, RoleHelper::KORHUB_5, RoleHelper::KORHUB_6, RoleHelper::KORHUB_7, RoleHelper::LEADER_AIEC],
        'menu.nsrdi' => [RoleHelper::MANAGER, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::ADMIN_CGK, ...RoleHelper::CBM_PIC_ROLES, ...RoleHelper::COD_DESK, RoleHelper::PIC_PAINTING, ...RoleHelper::KORHUB_ROLES],
        'menu.ict' => [RoleHelper::MANAGER, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::ADMIN_CGK, ...RoleHelper::CBM_PIC_ROLES, ...RoleHelper::COD_DESK, RoleHelper::ADMIN_ICT, RoleHelper::KORHUB_1, RoleHelper::KORHUB_2, RoleHelper::KORHUB_3, RoleHelper::KORHUB_4, RoleHelper::KORHUB_5, RoleHelper::KORHUB_6, RoleHelper::KORHUB_7],
        'menu.capacity' => [RoleHelper::MANAGER, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::PIC_CBM_DEVELOPMENT, RoleHelper::ADMIN_CGK, ...RoleHelper::CBM_PIC_ROLES, ...RoleHelper::COD_DESK, RoleHelper::PIC_AIEC, RoleHelper::DEPUTY, RoleHelper::KORHUB_1, RoleHelper::KORHUB_2, RoleHelper::KORHUB_3, RoleHelper::KORHUB_4, RoleHelper::KORHUB_5, RoleHelper::KORHUB_6, RoleHelper::KORHUB_7],
        'menu.inventory' => [RoleHelper::MANAGER, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::PIC_CBM_DEVELOPMENT, RoleHelper::ADMIN_CGK, ...RoleHelper::COD_DESK, ...RoleHelper::ALL_PIC, ...RoleHelper::CBM_PIC_ROLES, ...RoleHelper::KORHUB_ROLES, ...RoleHelper::LEADER_ROLES],
        'menu.analytics' => [RoleHelper::MANAGER, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::PIC_CBM_DEVELOPMENT, RoleHelper::ADMIN_CGK, ...RoleHelper::COD_DESK, ...RoleHelper::ALL_PIC, ...RoleHelper::CBM_PIC_ROLES, RoleHelper::DEPUTY, RoleHelper::ADMIN_HC, ...RoleHelper::KORHUB_ROLES],
    ];

    /** IMS: everybody can look at the catalogue and ask for parts; the Supporting PIC runs the store; the Manager approves and reports. */
    private const IMS_REQUESTER = ['ims.catalog.view', 'ims.request.create', 'ims.request.view_own'];

    private const IMS_STORE = ['ims.item.manage', 'ims.request.view_all', 'ims.approval.view', 'ims.stock.in', 'ims.stock.adjust', 'ims.stock.transfer', 'ims.stock.handover', 'ims.repair.request', 'ims.repair.manage', 'ims.repair.back_stage', 'ims.report.view', 'ims.report.export'];

    private const IMS_COD = ['ims.request.view_all', 'ims.repair.request'];

    private const IMS_MANAGER = ['ims.catalog.view', 'ims.request.view_all', 'ims.request.view_own', 'ims.approval.view', 'ims.approval.act', 'ims.report.view', 'ims.report.export', 'ims.audit.view'];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->restructure();

        $moduleKeys = array_keys(config('registry.modules'));
        $modulePerms = ['registry.view_all'];
        foreach ($moduleKeys as $key) {
            $modulePerms[] = "registry.$key.view";
            $modulePerms[] = "registry.$key.manage";
        }
        $masterView = [];
        $masterManage = [];
        foreach (array_keys(config('master.types')) as $type) {
            $masterView[] = "master.$type.view";
            $masterManage[] = "master.$type.manage";
        }
        // attendance: view = own scope, manage = import presensi; assets: assign = lend / take back; sources = Sumber Data page
        $featurePerms = ['attendance.view', 'attendance.manage', 'asset.view', 'asset.manage', 'asset.assign', 'sources.view', 'sources.sync', 'lgt.view', 'lgt.manage', 'lgt.plan', 'workforce.request', 'workforce.approve'];
        $sidebarPerms = [
            'menu.cabin.dja', 'menu.cabin.cml', 'menu.cabin.nsrdi', 'menu.cabin.dmi', 'menu.cabin.wo', 'menu.cabin.stretcher', 'menu.cabin.dbi', 'menu.cabin.daily_report',
            'menu.nsrdi.overdue', 'menu.nsrdi.no_spare', 'menu.nsrdi.pivot',
            'menu.painting.nsrdi', 'menu.painting.daily_report',
            'menu.cleaning.hub', 'menu.cleaning.daily_report', 'menu.cleaning.sync',
            'menu.tools_equipment', 'menu.ict.pi', 'menu.ict.qaa',
            'menu.capacity.index', 'menu.capacity.rotation', 'menu.capacity.movement',
            'menu.operational.verification', 'menu.operational.shift_recap', 'menu.aircraft_history',
            'reports.summary.view', 'reports.kpi.view', 'reports.document_accuracy.view', 'reports.lgt.view', 'reports.manpower.view', 'reports.executive.view',
            'master.airports.view', 'master.aircraft.view', 'master.categories.view', 'master.divisions.view', 'master.positions.view', 'master.capacity.view', 'master.system.view',
            'security.users.view', 'security.roles.view', 'security.audit.view',
            'documents.view', 'documents.master.view', 'profile.view',
        ];
        $core = array_merge(HrPermissionSeeder::PERMISSIONS, ['leader.import', 'compliance.view', 'compliance.upload', 'kpi.view'], $masterView, $masterManage, $featurePerms, array_keys(self::MENUS));

        $ims = array_values(array_unique(array_merge(self::IMS_REQUESTER, self::IMS_STORE, self::IMS_MANAGER, ['ims.master.manage', 'ims.user.manage', 'ims.audit.view'])));
        foreach (array_merge($modulePerms, $core, $ims, $sidebarPerms) as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        ModulePermissionService::ensurePermissionsRegistered(true);

        // what every working role does in its own scope (division / station): read the master lists, people, assets, presensi
        $own = array_values(array_diff($modulePerms, ['registry.view_all']));
        $common = array_merge($own, $masterView, ['hr.view', 'hr.manage', 'leader.import', 'compliance.view', 'compliance.upload', 'kpi.view', 'attendance.view', 'asset.view', 'asset.manage', 'asset.assign', 'sources.view', 'lgt.view', 'lgt.manage']);

        $managerSidebarPerms = array_values(array_diff($sidebarPerms, ['security.roles.view', 'security.users.view']));

        $grants = [
            RoleHelper::SUPER_ADMIN => array_merge($modulePerms, $core, $ims, $sidebarPerms),
            RoleHelper::MANAGER => array_merge($modulePerms, $core, self::IMS_MANAGER, $managerSidebarPerms),
            RoleHelper::PEMBINA => array_merge($modulePerms, $core, self::IMS_MANAGER, $managerSidebarPerms),
            RoleHelper::PIC_CBM_PRODUCTION => array_merge($common, ['workforce.request'], self::IMS_REQUESTER),
            // Centralized Development & General approver (1 dedicated role for Training, SPD, Assessment, Cuti, Workforce)
            RoleHelper::PIC_CBM_DEVELOPMENT => array_merge($common, $masterManage, [
                'hr.view', 'hr.manage', 'hr.view_all', 'attendance.view', 'attendance.manage',
                'compliance.view', 'kpi.view', 'master.attendance_status.manage',
                'master.attendance_rule.manage', 'master.shift.manage',
                'workforce.request', 'workforce.approve',
            ], $modulePerms, self::IMS_REQUESTER),
        ];
        // Operational PICs & Korhubs can submit workforce requests (TR/SPD/ASM), but approval is centralized to PIC CBM Development & General
        foreach (array_merge(RoleHelper::ALL_PIC, RoleHelper::CBM_PIC_ROLES, RoleHelper::KORHUB_ROLES, [RoleHelper::ADMIN_CGK]) as $role) {
            $grants[$role] = array_merge($common, ['workforce.request'], self::IMS_REQUESTER);
        }
        foreach (RoleHelper::COD_DESK as $role) {
            $grants[$role] = array_merge($common, ['workforce.request'], self::IMS_REQUESTER);
        }
        $grants[RoleHelper::PIC_SUPPORTING] = array_merge($grants[RoleHelper::PIC_SUPPORTING], self::IMS_STORE);
        // COD watches stock and requests, and takes in faulty parts from the field before they go to repair
        foreach (RoleHelper::COD_DESK as $cod) {
            $grants[$cod] = array_merge($grants[$cod], self::IMS_COD);
        }

        // Added diagram roles (additive grants matching diagram domain)
        $grants[RoleHelper::DEPUTY] = array_merge($common, $masterManage, [
            'master.kpi_target.manage', 'master.shift.manage', 'kpi.view', 'workforce.request',
        ], self::IMS_REQUESTER);

        $grants[RoleHelper::ADMIN_ICT] = array_merge($masterView, [
            'kpi.view',
        ], self::IMS_REQUESTER);

        $grants[RoleHelper::ADMIN_HC] = array_merge($masterView, [
            'hr.view', 'hr.manage', 'hr.view_all', 'attendance.view', 'attendance.manage', 'compliance.view', 'kpi.view',
            'master.attendance_status.manage', 'master.attendance_rule.manage', 'master.shift.manage',
            'workforce.request',
        ], $modulePerms);

        $grants[RoleHelper::ADMIN_DOCUMENT] = array_merge($masterView, [
            'sources.view', 'sources.sync', 'compliance.view', 'kpi.view', 'workforce.request',
        ]);

        $grants[RoleHelper::ADMIN_AIEC] = array_merge($common, [
            'lgt.view', 'lgt.manage', 'kpi.view', 'workforce.request',
        ], self::IMS_REQUESTER);

        // Station Leaders get least-privilege permissions scoped strictly to their assigned STA & division
        $grants[RoleHelper::LEADER_CBM] = array_merge(['profile.view', 'compliance.view', 'compliance.upload', 'leader.import'], self::IMS_REQUESTER);
        $grants[RoleHelper::LEADER_AIEC] = array_merge(['profile.view', 'compliance.view', 'compliance.upload'], self::IMS_REQUESTER);
        $grants[RoleHelper::STOKER_AIEC] = [
            ModuleAccessRegistry::GRANULAR_MARKER,
            'module.cleaning_materials.view',
            'module.cleaning_materials.manage',
            'profile.view',
        ];

        foreach ($grants as $role => $perms) {
            $r = Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
            $r->givePermissionTo($perms);
            $r->givePermissionTo(array_keys(array_filter(self::MENUS, fn ($roles) => in_array($role, $roles, true))));
            // menu.* are the only permissions that are taken away again when the matrix changes
            $r->revokePermissionTo(array_values(array_filter(array_keys(self::MENUS), fn ($m) => ! in_array($role, self::MENUS[$m], true) && $role !== RoleHelper::SUPER_ADMIN)));
        }
        Role::findByName(RoleHelper::SUPER_ADMIN)->givePermissionTo(array_keys(self::MENUS));

        // the repair desk: COD files the form, the store / repair team accepts and works it (older runs gave these more widely)
        foreach (array_merge(RoleHelper::ALL_PIC, [RoleHelper::ADMIN_CGK, RoleHelper::MANAGER]) as $role) {
            if ($role !== RoleHelper::PIC_SUPPORTING && ($r = Role::where('name', $role)->first())) {
                $r->revokePermissionTo(['ims.repair.request']);
            }
        }
        // LGT: the COD desk drafts (plan), Finishing / Supporting / CBM / AIEC fill in (manage)
        foreach (RoleHelper::COD_DESK as $role) {
            $r = Role::findByName($role);
            $r->revokePermissionTo(['ims.repair.manage', 'lgt.manage']);
            $r->givePermissionTo('lgt.plan');
        }
        foreach ([RoleHelper::PIC_PAINTING, RoleHelper::KORHUB_PAINTING] as $role) {
            Role::findByName($role)->revokePermissionTo('lgt.manage');
        }
        Role::findByName(RoleHelper::PIC_SUPPORTING)->givePermissionTo('lgt.manage');

        // Centralize workforce.approve strictly to Development & General approver roles (revoke legacy grants on other roles)
        foreach (Role::all() as $r) {
            if (! in_array($r->name, RoleHelper::DEVELOPMENT_APPROVER_ROLES, true)) {
                $r->revokePermissionTo('workforce.approve');
            }
        }

        MasterSettings::flush();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /** Five divisions, one PIC role each; the old names are folded into them. */
    private function restructure(): void
    {
        $keep = ['Cabin', 'Painting', 'AIEC', 'Supporting', 'Finishing'];
        foreach ($keep as $name) {
            Division::withTrashed()->firstOrCreate(['name' => $name], ['status' => 'Aktif'])->forceFill(['status' => 'Aktif', 'deleted_at' => null])->save();
        }

        // old division -> the division that now owns its people, assets and records
        foreach (['AIC' => 'AIEC', 'Team Irreg' => 'Cabin'] as $old => $new) {
            $oldId = Division::where('name', $old)->value('id');
            $newId = Division::where('name', $new)->value('id');
            if ($oldId && $newId) {
                User::where('division_id', $oldId)->update(['division_id' => $newId]);
                Employee::where('division_id', $oldId)->update(['division_id' => $newId]);
                RegistryRecord::where('division_id', $oldId)->update(['division_id' => $newId]);
                DB::table('assets')->where('division_id', $oldId)->update(['division_id' => $newId]);
            }
        }
        Division::whereNotIn('name', $keep)->update(['status' => 'Nonaktif']);

        // the roster team of the new division, and Irreg is part of CBM now
        // (only once the team master is filled; until then the config defaults carry both)
        if (MasterEntry::where('type', 'team')->exists()) {
            MasterEntry::firstOrCreate(['type' => 'team', 'code' => 'FINISHING'], ['label' => 'Aircraft Finishing', 'attrs' => ['capacity' => 'Ya', 'division' => 'Finishing'], 'is_active' => true]);
            MasterEntry::where('type', 'team')->where('code', 'IRREG')->update(['attrs' => ['capacity' => 'Ya', 'division' => 'Cabin']]);
        }

        // roles: rename or fold the old ones
        if (($old = Role::where('name', 'PIC Cabin')->first()) && ! Role::where('name', 'PIC CBM')->exists()) {
            $old->update(['name' => 'PIC CBM']);
        }
        foreach (['PIC Cabin' => 'PIC CBM', 'PIC AIC' => 'PIC AIEC', 'PIC Irreg' => 'PIC CBM'] as $oldName => $newName) {
            $oldRole = Role::where('name', $oldName)->first();
            if (! $oldRole) {
                continue;
            }
            $target = Role::firstOrCreate(['name' => $newName, 'guard_name' => 'web']);
            foreach (User::role($oldName)->get() as $user) {
                $user->removeRole($oldName);
                $user->assignRole($target);
            }
            $oldRole->delete();
        }
        foreach (array_unique([...RoleHelper::ALL_PIC, ...RoleHelper::CBM_PIC_ROLES, ...RoleHelper::LEADER_ROLES]) as $name) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
    }
}
