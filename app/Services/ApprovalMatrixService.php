<?php

namespace App\Services;

use App\Helpers\RoleHelper;
use App\Models\ApprovalAssignment;
use App\Models\RosterScheduleRequest;
use App\Models\User;
use App\Services\Auth\StationScopeService;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class ApprovalMatrixService
{
    public static function capabilityForWorkforceModule(?string $module): ?string
    {
        return match (strtolower(trim((string) $module))) {
            RosterScheduleRequest::MODULE_SPD => ApprovalAssignment::CAP_APPROVE_SPD,
            RosterScheduleRequest::MODULE_TRAINING => ApprovalAssignment::CAP_APPROVE_TRAINING,
            RosterScheduleRequest::MODULE_ASSESSMENT => ApprovalAssignment::CAP_APPROVE_ASSESSMENT,
            default => null,
        };
    }

    /**
     * Check whether a user is authorized for a capability (optionally scoped to a station).
     *
     * Rules:
     * 1. Super Admin always returns true.
     * 2. If the user is explicitly assigned & active in Master Approval for this capability:
     *    returns true when station matches (or station_scopes is empty = Semua Station).
     * 3. If at least 1 active assignment exists in Master Approval for this capability,
     *    Master Approval is the source of truth -> unassigned users return false.
     * 4. If no assignment exists yet for this capability, falls back to legacy Spatie permission/role callback.
     */
    public function can(?User $user, string $capability, ?string $stationCode = null, ?callable $legacyFallback = null): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return true;
        }

        $matrix = ApprovalAssignment::activeMatrix();
        $entries = $matrix[$capability] ?? [];

        if ($entries !== []) {
            $entry = $entries[(int) $user->id] ?? null;
            if ($entry === null) {
                return false;
            }

            return $this->matchesStation($entry['stations'] ?? [], $stationCode);
        }

        return $legacyFallback ? (bool) $legacyFallback() : false;
    }

    /**
     * Check whether user can approve workforce schedule requests (SPD / Training / Assessment).
     */
    public function canApproveWorkforce(?User $user, ?string $module = null, ?string $stationCode = null): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return true;
        }

        $legacy = fn (): bool => $user->can('workforce.approve');
        $cap = self::capabilityForWorkforceModule($module);

        if ($cap !== null) {
            return $this->can($user, $cap, $stationCode, $legacy);
        }

        foreach ([
            ApprovalAssignment::CAP_APPROVE_SPD,
            ApprovalAssignment::CAP_APPROVE_TRAINING,
            ApprovalAssignment::CAP_APPROVE_ASSESSMENT,
        ] as $workforceCap) {
            if ($this->can($user, $workforceCap, $stationCode, $legacy)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether user can manage IMS stock / master items for a given scope ('station' | 'specialist_project' | null).
     */
    public function canManageImsStock(?User $user, ?string $scopeType = null, ?string $stationCode = null, string $legacyPermission = 'ims.master.manage'): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return true;
        }

        $legacy = fn (): bool => $user->can($legacyPermission);
        $scope = strtolower(trim((string) $scopeType));

        if ($scope === 'specialist_project') {
            return $this->can($user, ApprovalAssignment::CAP_IMS_STOCK_SPECIALIST, $stationCode, $legacy);
        }

        if ($scope === 'station' || $scope === 'central') {
            return $this->can($user, ApprovalAssignment::CAP_IMS_STOCK_STATION, $stationCode, $legacy);
        }

        return $this->can($user, ApprovalAssignment::CAP_IMS_STOCK_STATION, $stationCode, $legacy)
            || $this->can($user, ApprovalAssignment::CAP_IMS_STOCK_SPECIALIST, $stationCode, $legacy);
    }

    /**
     * Returns allowed station codes for a capability, or null when unrestricted (all stations).
     *
     * @return array<int, string>|null
     */
    public function allowedStations(?User $user, string $capability): ?array
    {
        if (! $user || $user->hasRole(RoleHelper::SUPER_ADMIN)) {
            return null;
        }

        $entry = ApprovalAssignment::activeMatrix()[$capability][(int) $user->id] ?? null;
        if ($entry === null) {
            return null;
        }

        $stations = $entry['stations'] ?? [];

        return $stations === [] ? null : $stations;
    }

    /**
     * Toggle a single capability checkbox for a user (used for instant grid checkbox clicks).
     */
    public function toggleCapability(User $user, string $capability, bool $enabled, ?array $defaultStations = null, ?int $actorId = null): void
    {
        $catalog = ApprovalAssignment::capabilityCatalog();
        if (! isset($catalog[$capability])) {
            return;
        }

        DB::transaction(function () use ($user, $capability, $enabled, $defaultStations, $actorId): void {
            $existing = ApprovalAssignment::where('user_id', $user->id)
                ->where('capability', $capability)
                ->first();

            if ($enabled) {
                $stations = $defaultStations !== null
                    ? $this->normalizeStations($defaultStations)
                    : ($existing?->station_scopes ?? $this->inferUserStations($user));

                ApprovalAssignment::updateOrCreate(
                    ['user_id' => $user->id, 'capability' => $capability],
                    [
                        'station_scopes' => $stations === [] ? null : $stations,
                        'approval_level' => str_starts_with($capability, 'approve_') ? ($existing?->approval_level ?: 1) : 0,
                        'is_active' => true,
                        'updated_by' => $actorId,
                    ]
                );
            } elseif ($existing) {
                $existing->delete();
            }
        });

        if ($enabled) {
            $this->grantSupportingPermissions($user, [$capability]);
        }

        ApprovalAssignment::flushCache();
    }

    /**
     * Save assignment set for 1 user from the Master Approval / Master Pengatur Stok modal.
     *
     * @param  array<int, string>  $selectedCapabilities
     * @param  array<int, string>  $stationScopes
     * @param  array<int, string>|null  $scopeCapabilityKeys
     */
    public function syncUserAssignments(
        User $user,
        array $selectedCapabilities,
        array $stationScopes = [],
        ?int $actorId = null,
        ?string $notes = null,
        ?array $scopeCapabilityKeys = null,
    ): void {
        $allValidKeys = ApprovalAssignment::capabilityKeys();
        $validKeys = $scopeCapabilityKeys !== null
            ? array_values(array_intersect($scopeCapabilityKeys, $allValidKeys))
            : $allValidKeys;
        $selected = array_values(array_intersect(array_unique($selectedCapabilities), $validKeys));
        $normalizedStations = $this->normalizeStations($stationScopes);

        DB::transaction(function () use ($user, $selected, $validKeys, $normalizedStations, $actorId, $notes): void {
            ApprovalAssignment::where('user_id', $user->id)
                ->whereIn('capability', $validKeys)
                ->whereNotIn('capability', $selected)
                ->delete();

            foreach ($selected as $cap) {
                ApprovalAssignment::updateOrCreate(
                    ['user_id' => $user->id, 'capability' => $cap],
                    [
                        'station_scopes' => $normalizedStations === [] ? null : $normalizedStations,
                        'approval_level' => str_starts_with($cap, 'approve_') ? 1 : 0,
                        'is_active' => true,
                        'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                        'updated_by' => $actorId,
                    ]
                );
            }
        });

        if ($selected !== []) {
            $this->grantSupportingPermissions($user, $selected);
        }

        ApprovalAssignment::flushCache();
    }

    /**
     * Seed initial checkboxes from existing active users' Spatie roles/permissions (non-destructive).
     */
    public function importFromCurrentRoles(?int $actorId = null): int
    {
        $created = 0;
        $users = User::with('roles', 'permissions')
            ->where('status', 'active')
            ->get();

        foreach ($users as $user) {
            if ($user->hasRole(RoleHelper::SUPER_ADMIN)) {
                continue;
            }

            $caps = [];
            if ($user->can('workforce.approve')) {
                $caps[] = ApprovalAssignment::CAP_APPROVE_SPD;
                $caps[] = ApprovalAssignment::CAP_APPROVE_TRAINING;
                $caps[] = ApprovalAssignment::CAP_APPROVE_ASSESSMENT;
            }
            if ($user->can('ims.approval.act')) {
                $caps[] = ApprovalAssignment::CAP_APPROVE_IMS;
            }
            if ($user->can('tools.manage_all') || $user->hasAnyRole([RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, ...RoleHelper::KORHUB_ROLES])) {
                $caps[] = ApprovalAssignment::CAP_APPROVE_TOOLS;
            }
            if ($user->can('ims.master.manage') || $user->can('ims.stock.in')) {
                $caps[] = ApprovalAssignment::CAP_IMS_STOCK_STATION;
                $caps[] = ApprovalAssignment::CAP_IMS_STOCK_SPECIALIST;
            }

            $stations = $this->inferUserStations($user);
            foreach (array_unique($caps) as $cap) {
                $exists = ApprovalAssignment::where('user_id', $user->id)
                    ->where('capability', $cap)
                    ->exists();
                if (! $exists) {
                    ApprovalAssignment::create([
                        'user_id' => $user->id,
                        'capability' => $cap,
                        'station_scopes' => $stations === [] ? null : $stations,
                        'approval_level' => str_starts_with($cap, 'approve_') ? 1 : 0,
                        'is_active' => true,
                        'notes' => 'Diimpor otomatis dari role saat ini',
                        'updated_by' => $actorId,
                    ]);
                    $created++;
                }
            }
        }

        ApprovalAssignment::flushCache();

        return $created;
    }

    /**
     * Grant minimal menu/module Spatie permissions when a user is assigned in Master Approval,
     * so they can immediately see and access the corresponding module without backend edits.
     *
     * @param  array<int, string>  $capabilities
     */
    private function grantSupportingPermissions(User $user, array $capabilities): void
    {
        $catalog = ApprovalAssignment::capabilityCatalog();
        $toGrant = [];

        foreach ($capabilities as $cap) {
            foreach ($catalog[$cap]['permissions'] ?? [] as $permName) {
                $toGrant[] = $permName;
            }
        }

        $toGrant = array_values(array_unique($toGrant));
        if ($toGrant === []) {
            return;
        }

        $existingPerms = Permission::whereIn('name', $toGrant)->pluck('name')->all();
        $missing = array_diff($existingPerms, $user->getAllPermissions()->pluck('name')->all());

        if ($missing !== []) {
            $user->givePermissionTo($missing);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    /**
     * @param  array<int, string>  $assignedStations
     */
    private function matchesStation(array $assignedStations, ?string $stationCode): bool
    {
        if ($assignedStations === [] || $stationCode === null || trim($stationCode) === '') {
            return true;
        }

        return in_array(strtoupper(trim($stationCode)), $assignedStations, true);
    }

    /**
     * @param  array<int, mixed>  $stations
     * @return array<int, string>
     */
    private function normalizeStations(array $stations): array
    {
        return collect($stations)
            ->map(fn ($s) => strtoupper(trim((string) $s)))
            ->filter(fn ($s) => $s !== '' && $s !== 'ALL')
            ->unique()
            ->values()
            ->all();
    }

    /** @return array<int, string> */
    private function inferUserStations(User $user): array
    {
        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            if ($explicit['stations'] === null) {
                return [];
            }

            return array_values(array_filter($explicit['stations'], static fn (string $s): bool => $s !== '__NO_STATION__'));
        }

        if ($user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, RoleHelper::PIC_CBM_DEVELOPMENT])) {
            return [];
        }

        $st = strtoupper(trim((string) ($user->station ?? '')));

        return $st !== '' ? [$st] : [];
    }
}
