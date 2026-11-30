<?php

namespace App\Livewire\Auth;

use App\Livewire\Users\Index as UsersIndex;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class ForcePasswordReset extends Component
{
    public $password = '';

    public $password_confirmation = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        if (! $user->is_default_password) {
            $this->redirectRoute('profile.index');
        }
    }

    public function updatePassword()
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        abort_unless((bool) $user->is_default_password, 403, 'Akun Anda sudah menggunakan kata sandi pribadi. Ubah kata sandi melalui halaman Profil.');

        $this->validate([
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        if (defined(UsersIndex::class.'::DEFAULT_PASSWORD') && $this->password === UsersIndex::DEFAULT_PASSWORD) {
            $this->addError('password', 'Password baru tidak boleh sama dengan password default.');

            return;
        }

        $user->password = Hash::make($this->password);
        $user->is_default_password = false;
        $user->save();

        session()->regenerate();
        session()->regenerateToken();

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'Ganti Password Default',
            'description' => 'Pengguna mengganti kata sandi default pada login pertama',
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('dashboard')->with('status', 'Password berhasil diperbarui. Selamat datang di Cluster Cabin Maintenance!');
    }

    public function logout()
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login');
    }

    public function render()
    {
        return view('livewire.auth.force-password-reset')
            ->layout('components.layouts.bare', ['title' => 'Cluster Cabin Maintenance — Ganti Password Default']);
    }
}
