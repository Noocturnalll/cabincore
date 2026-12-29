<?php

namespace App\Helpers;

/**
 * The roles of the system. There are five divisions, each with its own PIC: CBM, Painting, AIEC, Supporting and
 * Finishing, plus the Manager, an Admin and the Super Admin. What each role may open is decided by the permission
 * matrix in RegistryPermissionSeeder (menu.* permissions), not here.
 */
class RoleHelper
{
    public const SUPER_ADMIN = 'Super Admin';

    public const MANAGER = 'Manager';

    public const ADMIN_CGK = 'Admin CGK';

    public const PIC_CBM = 'PIC CBM';

    public const PIC_OUT_STA_A = 'PIC Out Sta A';

    public const PIC_OUT_STA_B = 'PIC Out Sta B';

    /** All Cabin Maintenance PIC roles (Base, Out Sta A, Out Sta B) */
    public const CBM_PIC_ROLES = [
        self::PIC_CBM,
        self::PIC_OUT_STA_A,
        self::PIC_OUT_STA_B,
    ];

    public const PIC_PAINTING = 'PIC Painting';

    public const PIC_AIEC = 'PIC AIEC';

    public const PIC_SUPPORTING = 'PIC Supporting';

    public const PIC_FINISHING = 'PIC Finishing';

    /** Cabin On Duty: first receiver of planner / work group / complaint requests and of faulty parts, then hands over to the field. */
    public const COD = 'COD';

    /** Admin of the COD desk: drafts the LGT plan and keeps the COD records. */
    public const ADMIN_COD = 'Admin COD';

    /** Roles that work the COD desk */
    public const COD_DESK = [self::COD, self::ADMIN_COD];

    /** Roles added from the RBAC diagram */
    public const DEPUTY = 'Deputy';

    public const ADMIN_ICT = 'Admin ICT';

    public const ADMIN_HC = 'Admin HC';

    public const ADMIN_DOCUMENT = 'Admin Document';

    public const ADMIN_AIEC = 'Admin AIEC';

    /** Station-level operational leaders under division PICs */
    public const LEADER_CBM = 'Leader CBM';

    public const LEADER_AIEC = 'Leader AIEC';

    public const STOKER_AIEC = 'Stoker AIEC';

    /** @var array<int, string> */
    public const AIEC_CGK_AOCS = ['JT', 'ID', 'IU'];

    public const LEADER_ROLES = [
        self::LEADER_CBM,
        self::LEADER_AIEC,
    ];

    /** Official Organizational Structure roles (Pembina, PIC Production, PIC Dev & General, KORHUB 1–7, KORHUB A/C PAINTING) */
    public const PEMBINA = 'Pembina';

    public const PIC_CBM_PRODUCTION = 'PIC CBM Production';

    public const PIC_CBM_DEVELOPMENT = 'PIC CBM Development & General';

    public const KORHUB_1 = 'KORHUB 1';

    public const KORHUB_2 = 'KORHUB 2';

    public const KORHUB_3 = 'KORHUB 3';

    public const KORHUB_4 = 'KORHUB 4';

    public const KORHUB_5 = 'KORHUB 5';

    public const KORHUB_6 = 'KORHUB 6';

    public const KORHUB_7 = 'KORHUB 7';

    public const KORHUB_PAINTING = 'KORHUB A/C PAINTING';

    /** All 8 Korhub roles */
    public const KORHUB_ROLES = [
        self::KORHUB_1,
        self::KORHUB_2,
        self::KORHUB_3,
        self::KORHUB_4,
        self::KORHUB_5,
        self::KORHUB_6,
        self::KORHUB_7,
        self::KORHUB_PAINTING,
    ];

    /** Single source of truth: station mapping per KORHUB */
    public const KORHUB_STATIONS = [
        self::KORHUB_1 => ['CGK', 'HLP', 'CBN'],
        self::KORHUB_2 => ['KNO', 'BTH', 'PLM', 'PDG', 'PKU'],
        self::KORHUB_3 => ['SUB', 'SRG', 'SOC', 'YIA', 'PNK'],
        self::KORHUB_4 => ['DPS', 'LOP', 'KOE', 'BDJ'],
        self::KORHUB_5 => ['UPG', 'BPN', 'MDC', 'AMQ'],
        self::KORHUB_6 => ['DMK'],
        self::KORHUB_7 => ['KUL', 'SZB'],
        self::KORHUB_PAINTING => ['CGK', 'SUB', 'KNO', 'UPG'],
    ];

    /** Central/General roles that see All Stations on Dashboard + can filter per KORHUB */
    public const GENERAL_SCOPE_ROLES = [
        self::SUPER_ADMIN,
        self::MANAGER,
        self::PEMBINA,
        self::PIC_CBM_PRODUCTION,
        self::COD,
        self::ADMIN_COD,
    ];

    /** National admin roles that operate across all stations by default (unless explicitly scoped) */
    public const NATIONAL_ADMIN_ROLES = [
        self::DEPUTY,
        self::ADMIN_ICT,
        self::ADMIN_HC,
        self::ADMIN_DOCUMENT,
        self::ADMIN_AIEC,
    ];

    /** Roles authorized to approve Development & General requests (Training, SPD, Assessment, Cuti, Workforce) */
    public const DEVELOPMENT_APPROVER_ROLES = [
        self::SUPER_ADMIN,
        self::MANAGER,
        self::PEMBINA,
        self::PIC_CBM_DEVELOPMENT,
    ];

    /** All diagram operational admin roles */
    public const DIAGRAM_ADMINS = [
        self::DEPUTY,
        self::ADMIN_ICT,
        self::ADMIN_HC,
        self::ADMIN_DOCUMENT,
        self::ADMIN_AIEC,
    ];

    /** Old names, kept so existing code and data keep working: Cabin is CBM, AIC is AIEC, Irreg is part of CBM. */
    public const PIC_CABIN = self::PIC_CBM;

    public const PIC_AIC = self::PIC_AIEC;

    public const PIC_IRREG = self::PIC_CBM;

    /** All PIC roles, one per division */
    public const ALL_PIC = [
        self::PIC_CBM,
        self::PIC_PAINTING,
        self::PIC_AIEC,
        self::PIC_SUPPORTING,
        self::PIC_FINISHING,
    ];

    /** Roles that can see audit trail */
    public const AUDIT_TRAIL_ROLES = [self::SUPER_ADMIN, self::MANAGER];

    /** Roles that can see verification queue */
    public const VERIFICATION_ROLES = [self::ADMIN_CGK, ...self::ALL_PIC, ...self::CBM_PIC_ROLES];

    /** Roles that can see aircraft history (route and sidebar use this same list; other roles get it through the menu.aircraft_history permission) */
    public const AIRCRAFT_HISTORY_ROLES = [
        self::SUPER_ADMIN,
        self::MANAGER,
        self::PEMBINA,
        self::PIC_CBM_PRODUCTION,
        ...self::ALL_PIC,
        ...self::CBM_PIC_ROLES,
        ...self::KORHUB_ROLES,
    ];

    /** Middleware string for all PIC roles */
    public static function picMiddleware(): string
    {
        return implode('|', array_unique([...self::ALL_PIC, ...self::CBM_PIC_ROLES]));
    }

    /**
     * Division lock applied to Self Audit / operational inspection views.
     * Leaders and division PICs see strictly their own division, while Korhub 1-7 and Central roles see all divisions.
     */
    public static function selfAuditDivisionScope(?\App\Models\User $user): ?string
    {
        if (! $user) {
            return null;
        }

        if ($user->hasAnyRole(array_merge(self::GENERAL_SCOPE_ROLES, [self::DEPUTY, self::ADMIN_CGK, self::ADMIN_ICT]))) {
            return null;
        }

        $generalKorhubs = [
            self::KORHUB_1,
            self::KORHUB_2,
            self::KORHUB_3,
            self::KORHUB_4,
            self::KORHUB_5,
            self::KORHUB_6,
            self::KORHUB_7,
        ];
        if ($user->hasAnyRole($generalKorhubs)) {
            return null;
        }

        if ($user->hasRole(self::LEADER_CBM) || $user->hasAnyRole(self::CBM_PIC_ROLES)) {
            return 'CBM';
        }

        if ($user->hasRole(self::LEADER_AIEC) || $user->hasRole(self::PIC_AIEC) || $user->hasRole(self::ADMIN_AIEC)) {
            return 'AIEC';
        }

        if ($user->hasRole(self::PIC_PAINTING) || $user->hasRole(self::KORHUB_PAINTING)) {
            return 'PAINTING';
        }

        return null;
    }

    /**
     * Determine whether the user is a single-station Leader account whose STA cannot be switched.
     */
    public static function isSingleStationLeader(?\App\Models\User $user): bool
    {
        return $user !== null
            && $user->hasAnyRole(self::LEADER_ROLES)
            && ! $user->hasAnyRole(self::GENERAL_SCOPE_ROLES)
            && ! $user->hasAnyRole(self::KORHUB_ROLES)
            && ! $user->hasAnyRole(self::ALL_PIC)
            && ! $user->hasAnyRole(self::CBM_PIC_ROLES);
    }

    /**
     * Determine whether the user is a standalone Stoker AIEC account scoped to AIEC Stock Material only.
     */
    public static function isStokerAiec(?\App\Models\User $user): bool
    {
        return $user !== null
            && $user->hasRole(self::STOKER_AIEC)
            && ! $user->hasAnyRole(self::GENERAL_SCOPE_ROLES)
            && ! $user->hasAnyRole(self::KORHUB_ROLES)
            && ! $user->hasAnyRole(self::ALL_PIC)
            && ! $user->hasAnyRole(self::CBM_PIC_ROLES)
            && ! $user->hasAnyRole(self::LEADER_ROLES)
            && ! $user->hasAnyRole(self::DIAGRAM_ADMINS)
            && ! $user->hasRole(self::ADMIN_CGK);
    }
}
