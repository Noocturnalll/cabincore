<?php

namespace App\Livewire\Users;

use App\Helpers\RoleHelper;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\StationScopeService;
use App\Models\AuditLog;
use App\Models\CbmStation;
use App\Models\Division;
use App\Models\Position;
use App\Models\User;
use App\Services\Users\EmployeeSupervisorSyncService;
use App\Support\DashboardScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class Index extends Component
{
    use WithPagination;

    /** Password given to new accounts and after a reset; the user must change it at first login. */
    public const DEFAULT_PASSWORD = 'Password123';

    public $search = '';

    public $roleFilter = '';

    public $statusFilter = '';

    #[Locked]
    public $user_id;

    public $nik;

    public $name;

    public $email;

    public $position_id;

    public $division_id;

    public $station;

    public $aiec_aoc = '';

    public $korhub = '';

    public string $sta_scope_mode = '';

    /** @var array<int, string> */
    public array $allowed_stations = [];

    public string $work_sta_scope_mode = '';

    /** @var array<int, string> */
    public array $work_allowed_stations = [];

    public bool $attendance_all_shifts = false;

    public $supervisor_id = null;

    public $role;

    /** @var array<int, string> */
    public array $selectedRoles = [];

    public $status = 'active';

    public $isEditMode = false;

    public $isOpen = false;

    public string $employeeSupervisorHint = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingRoleFilter()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'roleFilter', 'statusFilter']);
        $this->resetPage();
    }

    /**
     * The sidebar only shows this page to Super Admin, but every Livewire action is a
     * public endpoint: it has to be guarded on the server too.
     */
    private function authorizeView(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'users');
    }

    private function authorizeManage(): void
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'users');
    }

    public function mount(): void
    {
        $this->authorizeView();
    }

    public function hydrate(): void
    {
        $this->authorizeView();
    }

    private function activeSuperAdmins(?int $exceptId = null): int
    {
        return User::role(RoleHelper::SUPER_ADMIN)
            ->where('status', 'active')
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->count();
    }

    public function create()
    {
        $this->resetInputFields();
        $this->isOpen = true;
        $this->isEditMode = false;
    }

    public function updatedRole($value): void
    {
        $val = trim((string) $value);
        $this->selectedRoles = $val !== '' ? [$val] : [];
    }

    public function updatedStation($value): void
    {
        $sta = strtoupper(trim((string) $value));
        if ($sta === '' || trim((string) $this->korhub) !== '' || $this->sta_scope_mode === StationScopeService::MODE_ALL) {
            return;
        }

        $roles = array_values(array_filter(array_map('trim', $this->selectedRoles)));
        $adminRoles = array_merge(
            RoleHelper::GENERAL_SCOPE_ROLES,
            RoleHelper::NATIONAL_ADMIN_ROLES,
            [RoleHelper::ADMIN_CGK, RoleHelper::PIC_CBM_DEVELOPMENT]
        );
        if ($roles !== [] && array_intersect($roles, $adminRoles) !== []) {
            return;
        }

        $needsKorhubAutoFill = array_intersect(
            $roles,
            array_unique(array_merge(
                RoleHelper::KORHUB_ROLES,
                RoleHelper::LEADER_ROLES,
                RoleHelper::ALL_PIC,
                RoleHelper::CBM_PIC_ROLES
            ))
        ) !== [];

        if ($needsKorhubAutoFill) {
            $this->korhub = (string) (CbmStation::korhubForStation($sta) ?? '');
        }
    }

    public function updatedSupervisorId($value): void
    {
        $supId = is_numeric($value) ? (int) $value : 0;
        if ($supId > 0 && trim((string) $this->korhub) === '') {
            $sup = User::with('roles', 'supervisor')->find($supId);
            if ($sup) {
                $this->korhub = (string) ($sup->resolvedKorhub() ?? '');
            }
        }
    }

    public function updatedNik($value, EmployeeSupervisorSyncService $sync): void
    {
        $cleanNik = trim((string) $value);
        if ($cleanNik === '') {
            $this->employeeSupervisorHint = '';

            return;
        }

        $resolved = $sync->resolveForNik($cleanNik, $this->user_id ? (int) $this->user_id : null);
        $employee = $resolved['employee'];

        if (! $employee) {
            $this->employeeSupervisorHint = 'NIK belum ditemukan di Employee Database.';

            return;
        }

        if (! $this->isEditMode) {
            if (trim((string) $this->name) === '' && trim((string) $employee->name) !== '') {
                $this->name = ucwords(strtolower(trim((string) $employee->name)));
            }
            if (trim((string) $this->email) === '') {
                $this->email = strtolower($cleanNik).'@bat.local';
            }
            $empSta = strtoupper(trim((string) ($employee->station ?? '')));
            if ($empSta !== '' && trim((string) $this->station) === '' && in_array($empSta, CbmStation::masterStationCodes(), true)) {
                $this->station = $empSta;
                if (trim((string) $this->korhub) === '') {
                    $this->korhub = (string) (CbmStation::korhubForStation($empSta) ?? '');
                }
            }
            if (! $this->division_id && $employee->division_id) {
                $this->division_id = $employee->division_id;
            }
            if (! $this->supervisor_id && $resolved['supervisor']) {
                $this->supervisor_id = $resolved['supervisor']->id;
            }
        }

        $this->employeeSupervisorHint = $this->formatSupervisorHint($resolved);
    }

    public function fillSupervisorFromEmployee(EmployeeSupervisorSyncService $sync): void
    {
        $this->authorizeManage();

        $resolved = $sync->resolveForNik((string) $this->nik, $this->user_id ? (int) $this->user_id : null);
        if (! $resolved['employee']) {
            $this->employeeSupervisorHint = 'NIK belum terdaftar di Employee Database.';

            return;
        }

        if (! $resolved['supervisor']) {
            $rawSup = $resolved['supervisor_name'];
            $this->employeeSupervisorHint = $rawSup
                ? "Atasan di Employee: {$rawSup} (belum memiliki akun User)."
                : 'Kolom atasan langsung di Employee Database masih kosong.';

            return;
        }

        $this->supervisor_id = $resolved['supervisor']->id;
        if (trim((string) $this->korhub) === '') {
            $this->korhub = (string) ($resolved['supervisor']->resolvedKorhub() ?? '');
        }
        $this->employeeSupervisorHint = $this->formatSupervisorHint($resolved);
    }

    public function syncSupervisorsFromEmployees(EmployeeSupervisorSyncService $sync): void
    {
        $this->authorizeManage();

        $stats = $sync->syncAllUsers(true);
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Sinkron atasan Employee',
            'description' => "Update {$stats['updated']} akun, tetap {$stats['unchanged']} akun"
                .($stats['unmatched'] !== [] ? ', belum ada akun user: '.implode(', ', $stats['unmatched']) : ''),
            'ip_address' => request()->ip(),
        ]);

        $msg = "Sinkron atasan selesai: {$stats['updated']} diperbarui, {$stats['unchanged']} tidak berubah.";
        if ($stats['unmatched'] !== []) {
            $msg .= ' Belum punya akun user: '.implode(', ', array_slice($stats['unmatched'], 0, 5));
        }

        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg, 'timer' => 5000]);
    }

    /**
     * @param  array{employee: ?\App\Models\Employee, supervisor: ?User, supervisor_name: ?string}  $resolved
     */
    private function formatSupervisorHint(array $resolved): string
    {
        if (! $resolved['employee']) {
            return '';
        }

        $supName = $resolved['supervisor_name'];
        if (! $supName) {
            return 'Employee ditemukan, tetapi atasan langsung belum diisi di HR.';
        }

        if ($resolved['supervisor']) {
            return "Cocok dengan Employee DB: {$resolved['supervisor']->name} ({$resolved['supervisor']->nik}).";
        }

        return "Atasan di Employee DB: {$supName} (belum punya akun di User Management).";
    }

    public function edit($id)
    {
        $this->resetInputFields();
        $user = User::with('roles')->findOrFail($id);
        $this->user_id = $user->id;
        $this->nik = $user->nik;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->position_id = $user->position_id;
        $this->division_id = $user->division_id;
        $this->station = $user->station ? strtoupper(trim((string) $user->station)) : '';
        $this->aiec_aoc = (string) ($user->aiec_aoc ?? '');
        $this->korhub = (string) ($user->korhub ?? '');
        $this->sta_scope_mode = (string) ($user->sta_scope_mode ?? '');
        $this->allowed_stations = StationScopeService::normalizeStations($user->allowed_stations ?? null);
        $this->work_sta_scope_mode = (string) ($user->work_sta_scope_mode ?? '');
        $this->work_allowed_stations = StationScopeService::normalizeStations($user->work_allowed_stations ?? null);
        $this->attendance_all_shifts = (bool) ($user->attendance_all_shifts ?? false);
        $this->supervisor_id = $user->supervisor_id;
        $this->status = $user->status;
        $this->selectedRoles = $user->roles->pluck('name')->values()->all();
        $this->role = $this->selectedRoles[0] ?? '';
        $this->employeeSupervisorHint = $this->formatSupervisorHint(
            app(EmployeeSupervisorSyncService::class)->resolveForNik((string) $user->nik, $user->id)
        );

        $this->isOpen = true;
        $this->isEditMode = true;
    }

    protected function rules(): array
    {
        return [
            'nik' => ['required', 'string', 'max:20', Rule::unique('users', 'nik')->ignore($this->user_id)],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($this->user_id)],
            'position_id' => ['required', 'exists:positions,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'station' => ['nullable', 'string', 'max:10', Rule::in(CbmStation::masterStationCodes())],
            'aiec_aoc' => ['nullable', 'string', 'max:10', Rule::in(RoleHelper::AIEC_CGK_AOCS)],
            'korhub' => ['nullable', 'string', 'max:30', Rule::in(RoleHelper::KORHUB_ROLES)],
            'sta_scope_mode' => ['nullable', 'string', Rule::in(StationScopeService::MODES)],
            'allowed_stations' => ['array', Rule::requiredIf(fn (): bool => $this->sta_scope_mode === StationScopeService::MODE_CUSTOM_STAS)],
            'allowed_stations.*' => ['string', Rule::in(CbmStation::masterStationCodes())],
            'work_sta_scope_mode' => ['nullable', 'string', Rule::in(StationScopeService::WORK_MODES)],
            'work_allowed_stations' => ['array', Rule::requiredIf(fn (): bool => $this->work_sta_scope_mode === StationScopeService::MODE_CUSTOM_STAS)],
            'work_allowed_stations.*' => ['string', Rule::in(CbmStation::masterStationCodes())],
            'attendance_all_shifts' => ['boolean'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'selectedRoles' => ['required', 'array', 'min:1'],
            'selectedRoles.*' => ['string', Rule::exists('roles', 'name')],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['nik' => 'ID', 'name' => 'nama', 'position_id' => 'jabatan', 'division_id' => 'divisi', 'station' => 'station', 'aiec_aoc' => 'AOC AIEC CGK', 'korhub' => 'wilayah korhub', 'sta_scope_mode' => 'override scope lihat station', 'allowed_stations' => 'daftar station lihat', 'work_sta_scope_mode' => 'override scope pengerjaan station', 'work_allowed_stations' => 'daftar station pengerjaan', 'attendance_all_shifts' => 'akses semua shift daily attendance', 'supervisor_id' => 'atasan langsung', 'selectedRoles' => 'role'];
    }

    private function normalise(): void
    {
        $this->nik = trim((string) $this->nik);
        $this->name = trim((string) $this->name);
        $this->email = strtolower(trim((string) $this->email));
        $this->division_id = $this->division_id ?: null;
        $station = strtoupper(trim((string) $this->station));
        $this->station = $station !== '' ? $station : null;
        $aiecAoc = strtoupper(trim((string) $this->aiec_aoc));
        $this->aiec_aoc = ($this->station === 'CGK' && $aiecAoc !== '') ? $aiecAoc : null;
        $korhub = trim((string) $this->korhub);
        $this->korhub = $korhub !== '' ? $korhub : null;
        $this->sta_scope_mode = trim($this->sta_scope_mode);
        $this->allowed_stations = $this->sta_scope_mode === StationScopeService::MODE_CUSTOM_STAS
            ? StationScopeService::normalizeStations($this->allowed_stations)
            : [];
        $this->work_sta_scope_mode = trim($this->work_sta_scope_mode);
        $this->work_allowed_stations = $this->work_sta_scope_mode === StationScopeService::MODE_CUSTOM_STAS
            ? StationScopeService::normalizeStations($this->work_allowed_stations)
            : [];
        $this->supervisor_id = is_numeric($this->supervisor_id) && (int) $this->supervisor_id > 0
            ? (int) $this->supervisor_id
            : null;
        $this->selectedRoles = array_values(array_unique(array_filter(array_map('trim', $this->selectedRoles))));
        if (empty($this->selectedRoles) && trim((string) $this->role) !== '') {
            $this->selectedRoles = [trim((string) $this->role)];
        }
        $this->role = $this->selectedRoles[0] ?? trim((string) $this->role);
    }

    public function store()
    {
        $this->authorizeManage();
        $this->normalise();
        $this->validate();

        $createPayload = [
            'nik' => $this->nik,
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make(self::DEFAULT_PASSWORD),
            'position_id' => $this->position_id,
            'division_id' => $this->division_id,
            'station' => $this->station,
            'aiec_aoc' => $this->aiec_aoc,
            'korhub' => $this->korhub,
            'sta_scope_mode' => $this->sta_scope_mode !== '' ? $this->sta_scope_mode : null,
            'allowed_stations' => $this->sta_scope_mode === StationScopeService::MODE_CUSTOM_STAS ? $this->allowed_stations : null,
            'work_sta_scope_mode' => $this->work_sta_scope_mode !== '' ? $this->work_sta_scope_mode : null,
            'work_allowed_stations' => $this->work_sta_scope_mode === StationScopeService::MODE_CUSTOM_STAS ? $this->work_allowed_stations : null,
            'supervisor_id' => $this->supervisor_id,
            'status' => $this->status,
            'is_default_password' => true,
        ];
        if (Schema::hasColumn('users', 'attendance_all_shifts')) {
            $createPayload['attendance_all_shifts'] = $this->attendance_all_shifts;
        }
        $user = User::create($createPayload);
        $user->syncRoles($this->selectedRoles);
        StationScopeService::flushCache();
        DashboardScope::flushCache();
        $roleList = implode(', ', $this->selectedRoles);
        AuditLog::create(['user_id' => auth()->id(), 'action' => 'Beri role', 'description' => "{$user->nik} ({$user->name}) -> {$roleList}", 'ip_address' => request()->ip()]);

        $this->close();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Pengguna {$user->name} berhasil ditambahkan."]);
    }

    public function update()
    {
        $this->authorizeManage();
        $this->normalise();
        $this->validate();

        $user = User::findOrFail($this->user_id);
        $isSelf = $user->id === auth()->id();
        $losesAdmin = $user->hasRole(RoleHelper::SUPER_ADMIN)
            && (! in_array(RoleHelper::SUPER_ADMIN, $this->selectedRoles, true) || $this->status !== 'active');

        if ($losesAdmin && $isSelf) {
            $this->addError('role', 'Anda tidak dapat menurunkan role atau menonaktifkan akun Anda sendiri.');

            return;
        }
        if ($losesAdmin && $this->activeSuperAdmins($user->id) === 0) {
            $this->addError('role', 'Harus ada minimal satu Super Admin aktif.');

            return;
        }

        if ($this->supervisor_id !== null && (int) $this->supervisor_id === $user->id) {
            $this->addError('supervisor_id', 'Pengguna tidak dapat menjadi atasan bagi dirinya sendiri.');

            return;
        }

        $oldScopeMode = (string) ($user->sta_scope_mode ?? '');
        $oldAllowedStations = StationScopeService::normalizeStations($user->allowed_stations ?? null);
        $oldWorkScopeMode = (string) ($user->work_sta_scope_mode ?? '');
        $oldWorkAllowedStations = StationScopeService::normalizeStations($user->work_allowed_stations ?? null);
        $oldAttendanceAllShifts = (bool) ($user->attendance_all_shifts ?? false);

        $updatePayload = [
            'nik' => $this->nik,
            'name' => $this->name,
            'email' => $this->email,
            'position_id' => $this->position_id,
            'division_id' => $this->division_id,
            'station' => $this->station,
            'aiec_aoc' => $this->aiec_aoc,
            'korhub' => $this->korhub,
            'sta_scope_mode' => $this->sta_scope_mode !== '' ? $this->sta_scope_mode : null,
            'allowed_stations' => $this->sta_scope_mode === StationScopeService::MODE_CUSTOM_STAS ? $this->allowed_stations : null,
            'work_sta_scope_mode' => $this->work_sta_scope_mode !== '' ? $this->work_sta_scope_mode : null,
            'work_allowed_stations' => $this->work_sta_scope_mode === StationScopeService::MODE_CUSTOM_STAS ? $this->work_allowed_stations : null,
            'supervisor_id' => $this->supervisor_id,
            'status' => $this->status,
        ];
        if (Schema::hasColumn('users', 'attendance_all_shifts')) {
            $updatePayload['attendance_all_shifts'] = $this->attendance_all_shifts;
        }
        $user->update($updatePayload);
        $before = $user->getRoleNames()->implode(', ');
        $user->syncRoles($this->selectedRoles);
        $after = implode(', ', $this->selectedRoles);
        StationScopeService::flushCache();
        DashboardScope::flushCache();
        if ($before !== $after) {
            AuditLog::create(['user_id' => auth()->id(), 'action' => 'Ubah role', 'description' => "{$user->nik} ({$user->name}): {$before} -> {$after}", 'ip_address' => request()->ip()]);
        }
        if (
            $oldScopeMode !== $this->sta_scope_mode
            || $oldAllowedStations !== $this->allowed_stations
            || $oldWorkScopeMode !== $this->work_sta_scope_mode
            || $oldWorkAllowedStations !== $this->work_allowed_stations
        ) {
            $scopeInfo = StationScopeService::describeUserEffectiveScope($user->fresh('roles'));
            $newScopeLabel = $scopeInfo['label'].($scopeInfo['work_label'] ? ' | '.$scopeInfo['work_label'] : '');
            AuditLog::create(['user_id' => auth()->id(), 'action' => 'Ubah scope station user', 'description' => "{$user->nik} ({$user->name}): {$newScopeLabel}", 'ip_address' => request()->ip()]);
        }
        if ($oldAttendanceAllShifts !== $this->attendance_all_shifts) {
            $shiftAccessLabel = $this->attendance_all_shifts ? 'Semua Shift (Aktif)' : 'Sesuai Shift Roster';
            AuditLog::create(['user_id' => auth()->id(), 'action' => 'Ubah akses shift absensi', 'description' => "{$user->nik} ({$user->name}): {$shiftAccessLabel}", 'ip_address' => request()->ip()]);
        }

        if ($this->status === 'inactive') {
            $this->revokeUserSessions($user->id);
        }

        $this->close();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Pengguna {$user->name} berhasil diperbarui."]);
    }

    public function delete($id)
    {
        $this->authorizeManage();
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Anda tidak dapat menghapus akun Anda sendiri.']);

            return;
        }
        if ($user->hasRole(RoleHelper::SUPER_ADMIN) && $this->activeSuperAdmins($user->id) === 0) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Super Admin terakhir tidak dapat dihapus.']);

            return;
        }

        $this->revokeUserSessions($user->id);
        $user->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Pengguna {$user->name} dihapus."]);
    }

    public function resetPassword($id)
    {
        $this->authorizeManage();
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Ubah password Anda sendiri melalui halaman Profil.']);

            return;
        }

        $user->update([
            'password' => Hash::make(self::DEFAULT_PASSWORD),
            'is_default_password' => true,
        ]);

        $this->revokeUserSessions($user->id);

        AuditLog::create(['user_id' => auth()->id(), 'action' => 'Reset password', 'description' => "{$user->nik} ({$user->name}) direset ke default", 'ip_address' => request()->ip()]);
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Password {$user->name} direset ke default.", 'timer' => 5000]);
    }

    /**
     * Immediately terminate all active database sessions belonging to a revoked or reset user.
     */
    private function revokeUserSessions(int $userId): void
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $userId)->delete();
        }
    }

    public function close()
    {
        $this->isOpen = false;
        $this->resetInputFields();
    }

    public function resetInputFields()
    {
        $this->user_id = null;
        $this->nik = '';
        $this->name = '';
        $this->email = '';
        $this->position_id = null;
        $this->division_id = null;
        $this->station = '';
        $this->aiec_aoc = '';
        $this->korhub = '';
        $this->sta_scope_mode = '';
        $this->allowed_stations = [];
        $this->work_sta_scope_mode = '';
        $this->work_allowed_stations = [];
        $this->attendance_all_shifts = false;
        $this->supervisor_id = null;
        $this->role = '';
        $this->selectedRoles = [];
        $this->status = 'active';
        $this->employeeSupervisorHint = '';
        $this->resetValidation();
    }

    public function render()
    {
        $users = User::with(['roles', 'division', 'position', 'supervisor'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)
                    ->orWhere('nik', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('station', 'like', $term)
                    ->orWhere('aiec_aoc', 'like', $term)
                    ->orWhere('korhub', 'like', $term));
            })
            ->when($this->roleFilter !== '', fn ($q) => $q->role($this->roleFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy('name')
            ->scrollPaginate(50);

        $supervisorRoleNames = array_unique(array_merge(
            RoleHelper::KORHUB_ROLES,
            RoleHelper::ALL_PIC,
            RoleHelper::CBM_PIC_ROLES,
            [RoleHelper::MANAGER, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION]
        ));

        $supervisorOptions = User::with('roles')
            ->where('status', 'active')
            ->when($this->user_id, fn ($q) => $q->where('id', '!=', $this->user_id))
            ->where(function ($q) use ($supervisorRoleNames): void {
                $q->whereHas('roles', fn ($r) => $r->whereIn('name', $supervisorRoleNames));
                if ($this->supervisor_id) {
                    $q->orWhere('id', (int) $this->supervisor_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'nik', 'name', 'station', 'korhub']);

        $userScopeBadges = [];
        foreach ($users as $u) {
            $userScopeBadges[$u->id] = StationScopeService::describeUserEffectiveScope($u);
        }

        return view('livewire.users.index', [
            'users' => $users,
            'userScopeBadges' => $userScopeBadges,
            'stationScopeOptions' => StationScopeService::modeOptions(true),
            'workStationScopeOptions' => StationScopeService::workModeOptions(true),
            'roles' => Role::orderBy('name')->get(),
            'stations' => CbmStation::masterStationOptions($this->isEditMode ? (string) $this->station : null),
            'aiecAocOptions' => [
                'JT' => 'JT - Lion Air',
                'ID' => 'ID - Batik Air',
                'IU' => 'IU - Super Air Jet',
            ],
            'korhubOptions' => RoleHelper::KORHUB_ROLES,
            'supervisorOptions' => $supervisorOptions,
            'positions' => Position::where('status', 'Aktif')->orderBy('name')->get(),
            'divisions' => Division::where('status', 'Aktif')->orderBy('name')->get(),
            'totals' => [
                'all' => User::count(),
                'active' => User::where('status', 'active')->count(),
                'inactive' => User::where('status', '!=', 'active')->count(),
                'admins' => User::role(RoleHelper::SUPER_ADMIN)->count(),
            ],
            'defaultPassword' => self::DEFAULT_PASSWORD,
        ])->layout('components.layouts.app', ['title' => 'User Management']);
    }
}
