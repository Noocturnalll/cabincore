<?php

namespace App\Support\Security;

use App\Livewire\Auth\ForcePasswordReset;
use App\Livewire\Auth\Login;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\Profile\Index as ProfileIndex;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use Livewire\Livewire;

/**
 * Defense-in-depth server-side Livewire action guard.
 *
 * Enforces two invariants across every Livewire component in the application:
 *  1. Inactive accounts cannot invoke any Livewire action.
 *  2. View-Only RBAC tiers can only invoke strictly allow-listed read-only actions
 *     (navigation, filtering, pagination, inspection modals, exports, and self-service auth/profile).
 */
class LivewireSecurityGuard
{
    /**
     * Livewire methods that are always safe read-only / UI navigation actions.
     *
     * @var array<int, string>
     */
    private const SAFE_READ_METHODS = [
        'render',
        'mount',
        'hydrate',
        'dehydrate',
        'boot',
        'booted',
        'setPage',
        'nextPage',
        'previousPage',
        'gotoPage',
        'resetPage',
        'setDailyPage',
        'setMonthlyPage',
        'setDrPage',
        'setAlertPage',
        'setTab',
        'setMainTab',
        'setActiveTab',
        'switchTab',
        'selectTab',
        'selectRotation',
        'setDivision',
        'setAirlineFilter',
        'setStationStatusFilter',
        'setCategory',
        'setTopCategory',
        'setPeriod',
        'setMode',
        'setView',
        'setFilter',
        'sortBy',
        'sort',
        'search',
        'swapRoute',
        'clearFilters',
        'resetFilters',
        'resetFilter',
        'clearSearch',
        'clearFlightSearch',
        'refresh',
        'refreshData',
        'close',
        'closeModal',
        'closeModals',
        'closeDetail',
        'closeSticker',
        'closeScanner',
        'closeBast',
        'closeDrawer',
        'closePreview',
        'cancel',
        'logout',
        'previousMonth',
        'nextMonth',
        'prevMonth',
        'previousWeek',
        'nextWeek',
        'selectAircraft',
        'selectStation',
        'selectDefect',
        'selectDate',
        'selectMonth',
        'selectYear',
        'selectArea',
        'selectSubArea',
        'selectEmployee',
        'selectRow',
        'selectItem',
        'openDetail',
        'openSticker',
        'openScanner',
        'openBast',
        'scanCode',
        'openPreview',
        'openViewModal',
        'openHistory',
        'viewDetail',
        'showDetail',
        'inspect',
        'export',
        'exportExcel',
        'exportPdf',
        'exportCsv',
        'downloadTemplate',
        'download',
        'print',
        'loadMore',
        'setSortirKind',
        'setSortirStatus',
        'setQuickFilterKind',
        'toggleOnlyEmptyStatus',
        'setSource',
        'setDate',
        'setDateToday',
        'clearDateFilter',
        'setWoCategoryFilter',
        'selectExteriorArea',
        'clearPdfFilters',
        'previewPdf',
        'openPdfPreview',
    ];

    /**
     * Method prefixes considered strictly read-only UI / export / navigation operations.
     *
     * @var array<int, string>
     */
    private const SAFE_READ_PREFIXES = [
        '__',
        '$',
        'updated',
        'updating',
        'view',
        'show',
        'preview',
        'inspect',
        'openView',
        'openDetail',
        'openPreview',
        'close',
        'select',
        'filter',
        'sort',
        'setTab',
        'switchTab',
        'setFilter',
        'setTop',
        'setPeriod',
        'setMonth',
        'setYear',
        'clearFilter',
        'resetFilter',
        'export',
        'download',
        'toggleFilter',
        'toggleDetail',
        'toggleExpand',
        'toggleSection',
        'toggleColumn',
        'close',
    ];

    /**
     * Component-specific read-only modal openers that must be blocked for View-Only/Read-Only
     * only if they actually perform writes; Quick Filter & View modals are read-only until Apply/Save.
     *
     * @var array<class-string, array<int, string>>
     */
    private const MODULE_READ_ALLOWLIST = [
        \App\Livewire\Modules\AircraftCleaning\MaterialStock::class => ['setUpdateMode', 'setMatrixMetric'],
        \App\Livewire\Modules\Compliance\Index::class => ['setUnit', 'setRange', 'pick', 'openViewModalBySlot'],
        \App\Livewire\Modules\DailyJobAssigment\Index::class => ['closeQuickFilterModal', 'setQuickFilterKind'],
        \App\Livewire\Modules\Inspection\AcSurveillance::class => ['setFindingsSubTab', 'setItemPreset', 'setKpiPreset', 'openKpiPersonDetail', 'closeKpiPersonDetail', 'setIctSubTab', 'setRecPreset'],
        \App\Livewire\Modules\Manual\Index::class => ['previewPdf', 'clearPdfFilters', 'closeUploadModal'],
        \App\Livewire\Roles\Index::class => ['openPermissionsMatrix', 'closeRoleModal', 'closeMatrixModal'],
    ];

    /**
     * Component-specific self-service actions permitted even for View-Only users.
     *
     * @var array<class-string, array<int, string>>
     */
    private const SELF_SERVICE_ALLOWLIST = [
        Login::class => ['login'],
        ForcePasswordReset::class => ['updatePassword', 'logout'],
        ProfileIndex::class => ['changePassword', 'setTab'],
        NotificationsIndex::class => ['markAsRead', 'markAllAsRead', 'setTab', 'setFilter'],
    ];

    public static function register(): void
    {
        Livewire::listen('mount', static function (object $component): void {
            $user = auth()->user();
            if (! $user) {
                return;
            }

            if (strtolower(trim((string) $user->status)) === 'inactive') {
                abort(403, 'Akun Anda dinonaktifkan. Hubungi administrator.');
            }

            $moduleKey = ModuleAccessRegistry::moduleKeyForComponent($component::class);
            if ($moduleKey === null) {
                return;
            }

            if (ModulePermissionService::hasGranularMatrix($user) || RbacTierService::activeTierFor($user) !== null) {
                ModulePermissionService::authorizeView($user, $moduleKey);
            }
        });

        Livewire::listen('call', static function (object $component, string $method): void {
            $user = auth()->user();
            if (! $user) {
                return;
            }

            // 1. Disabled accounts lose access immediately on any Livewire action
            if (strtolower(trim((string) $user->status)) === 'inactive') {
                abort(403, 'Akun Anda dinonaktifkan. Hubungi administrator.');
            }

            // 2. Enforce strict read-only boundary for View-Only RBAC tiers
            if (RbacTierService::isViewOnly($user)) {
                if (self::isAllowedForViewOnly($component, $method)) {
                    return;
                }

                abort(403, 'Akses View-Only tidak diperbolehkan melakukan penambahan, perubahan, atau penghapusan data.');
            }

            // 3. Enforce per-module Read-Only vs CRUD permissions
            $moduleKey = ModuleAccessRegistry::moduleKeyForComponent($component::class);
            if ($moduleKey === null) {
                return;
            }

            if (ModulePermissionService::hasGranularMatrix($user) || RbacTierService::activeTierFor($user) !== null) {
                ModulePermissionService::authorizeView($user, $moduleKey);
            }

            if (self::isAllowedForViewOnly($component, $method)) {
                return;
            }

            $shouldEnforceCrud = $user->roles->isNotEmpty()
                || $user->permissions->isNotEmpty()
                || ! app()->runningUnitTests();

            if ($shouldEnforceCrud
                && ModuleAccessRegistry::supportsCrud($moduleKey)
                && ! ModulePermissionService::canManage($user, $moduleKey)) {
                abort(403, 'Akses Read-Only pada modul ini tidak diperbolehkan melakukan penambahan, perubahan, atau penghapusan data.');
            }
        });
    }

    public static function isAllowedForViewOnly(object $component, string $method): bool
    {
        $class = $component::class;

        if (isset(self::SELF_SERVICE_ALLOWLIST[$class])
            && in_array($method, self::SELF_SERVICE_ALLOWLIST[$class], true)) {
            return true;
        }

        if (isset(self::MODULE_READ_ALLOWLIST[$class])
            && in_array($method, self::MODULE_READ_ALLOWLIST[$class], true)) {
            return true;
        }

        if (in_array($method, self::SAFE_READ_METHODS, true)) {
            return true;
        }

        foreach (self::SAFE_READ_PREFIXES as $prefix) {
            if (str_starts_with($method, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
