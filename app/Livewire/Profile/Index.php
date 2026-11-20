<?php

namespace App\Livewire\Profile;

use App\Models\AuditLog;
use App\Models\CbmStation;
use App\Models\Employee;
use App\Notifications\SystemNotification;
use App\Services\Auth\RbacTierService;
use Illuminate\Support\Facades\Hash;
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
            'current_password' => 'required|current_password',
            'password' => 'required|min:8|confirmed',
        ], [
            'current_password.current_password' => 'Password saat ini salah.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = auth()->user();
        $user->update([
            'password' => Hash::make($this->password),
        ]);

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
        $this->activeTab = $tab;
    }

    public function render()
    {
        $user = auth()->user();
        $activeTier = RbacTierService::activeTierFor($user);
        $isViewOnly = RbacTierService::isViewOnly($user);
        $allowedStations = CbmStation::hrStationsForUser($user);

        $staEmployeesQuery = Employee::query()->with(['division:id,name', 'position:id,name'])->orderBy('name');
        if ($allowedStations !== null) {
            $staEmployeesQuery->whereIn('station', $allowedStations);
        } elseif (! empty($user->station)) {
            $staEmployeesQuery->where('station', strtoupper(trim((string) $user->station)));
        }

        // Dummy data for Personal Audit Trail
        $auditLogs = [
            ['id' => 1, 'action' => 'Melakukan login ke sistem', 'created_at' => now()->subMinutes(5)],
            ['id' => 2, 'action' => 'Mengubah profil pengguna', 'created_at' => now()->subDays(1)],
            ['id' => 3, 'action' => 'Melakukan login ke sistem', 'created_at' => now()->subDays(2)],
        ];

        return view('livewire.profile.index', [
            'user' => $user,
            'activeTier' => $activeTier,
            'isViewOnly' => $isViewOnly,
            'allowedStations' => $allowedStations,
            'staProfiles' => $staEmployeesQuery->limit(50)->get(),
            'auditLogs' => $auditLogs,
        ])->layout('components.layouts.app', ['title' => 'Profil Saya']);
    }
}
