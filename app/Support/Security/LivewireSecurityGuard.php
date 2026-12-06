<?php

namespace App\Support\Security;

use App\Livewire\Auth\ForcePasswordReset;
use App\Livewire\Auth\Login;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\Profile\Index as ProfileIndex;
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
            if (! RbacTierService::isViewOnly($user)) {
                return;
            }

            if (self::isAllowedForViewOnly($component, $method)) {
                return;
            }

            abort(403, 'Akses View-Only tidak diperbolehkan melakukan penambahan, perubahan, atau penghapusan data.');
        });
    }

    public static function isAllowedForViewOnly(object $component, string $method): bool
    {
        $class = $component::class;

        if (isset(self::SELF_SERVICE_ALLOWLIST[$class])
            && in_array($method, self::SELF_SERVICE_ALLOWLIST[$class], true)) {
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
