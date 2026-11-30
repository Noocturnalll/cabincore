<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        if (defined(UsersIndex::class.'::DEFAULT_PASSWORD') && $validated['password'] === UsersIndex::DEFAULT_PASSWORD) {
            return back()->withErrors(['password' => 'Password baru tidak boleh sama dengan password default.'], 'updatePassword');
        }

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
            'is_default_password' => false,
        ]);

        $request->session()->regenerate();
        $request->session()->regenerateToken();

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'Ganti Password',
            'description' => 'Pengguna memperbarui kata sandi akun',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', 'password-updated');
    }
}
