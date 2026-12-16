<?php

namespace App\Livewire\Profile;

use App\Livewire\Users\Index as UsersIndex;
use App\Models\AuditLog;
use App\Models\CbmStation;
use App\Models\Employee;
use App\Notifications\SystemNotification;
use App\Services\Auth\RbacTierService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Index extends Component
{
    public $current_password;

    public $password;

    public $password_confirmation;

    public $activeTab = 'info'; // 'info', 'security', 'audit', 'faq'

    public function changePassword()
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ], [
            'current_password.current_password' => 'Password saat ini salah.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (defined(UsersIndex::class.'::DEFAULT_PASSWORD') && $this->password === UsersIndex::DEFAULT_PASSWORD) {
            $this->addError('password', 'Password baru tidak boleh sama dengan password default.');

            return;
        }

        $user = auth()->user();
        $user->update([
            'password' => Hash::make($this->password),
            'is_default_password' => false,
        ]);

        session()->regenerate();
        session()->regenerateToken();

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'Ganti Password',
            'description' => 'Pengguna memperbarui kata sandi profil',
            'ip_address' => request()->ip(),
        ]);

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Password berhasil diperbarui.']);
        auth()->user()->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => 'Password berhasil diperbarui.']));
    }

    public function setTab($tab)
    {
        $this->activeTab = in_array($tab, ['info', 'security', 'audit', 'faq'], true) ? $tab : 'info';
    }

    public function render()
    {
        $user = auth()->user();
        $activeTier = RbacTierService::activeTierFor($user);
        $isViewOnly = RbacTierService::isViewOnly($user);
        $allowedStations = CbmStation::hrStationsForUser($user);

        // Only expose station personnel profiles when strictly station-scoped or authorized for HR views
        $canViewUnboundedHr = $user->canAny(['hr.view', 'hr.view_all']);
        if ($allowedStations !== null) {
            $staProfiles = Employee::query()
                ->with(['division:id,name', 'position:id,name'])
                ->whereIn('station', $allowedStations)
                ->orderBy('name')
                ->limit(50)
                ->get();
        } elseif (! empty($user->station)) {
            $staProfiles = Employee::query()
                ->with(['division:id,name', 'position:id,name'])
                ->where('station', strtoupper(trim((string) $user->station)))
                ->orderBy('name')
                ->limit(50)
                ->get();
        } elseif ($canViewUnboundedHr) {
            $staProfiles = Employee::query()
                ->with(['division:id,name', 'position:id,name'])
                ->orderBy('name')
                ->limit(50)
                ->get();
        } else {
            $staProfiles = collect();
        }

        $auditLogs = AuditLog::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(static fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action.($log->description ? ' — '.$log->formattedDescription() : ''),
                'created_at' => $log->created_at,
            ])
            ->all();

        return view('livewire.profile.index', [
            'user' => $user,
            'activeTier' => $activeTier,
            'isViewOnly' => $isViewOnly,
            'allowedStations' => $allowedStations,
            'staProfiles' => $staProfiles,
            'auditLogs' => $auditLogs,
        ])->layout('components.layouts.app', ['title' => 'Profil Saya']);
    }
}
