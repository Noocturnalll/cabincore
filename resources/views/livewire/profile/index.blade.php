<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title">My Profile</div>
            <div class="mod-subtitle">Akun dan keamanan.</div>
        </div>
    </div>

    <style>
        .profile-nav {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .profile-tab {
            padding: 0.6rem 1.25rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--cbm-text-muted);
            border: 2px solid transparent;
            background: transparent;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: var(--cbm-transition);
        }
        .profile-tab:hover {
            color: var(--cbm-text);
        }
        .profile-tab.active {
            color: var(--cbm-blue);
            border-color: var(--cbm-text);
        }
        
        .cbm-input-group {
            margin-bottom: 1.25rem;
        }
        .cbm-label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--cbm-text-sub);
            margin-bottom: 0.5rem;
        }
        .cbm-input {
            width: 100%;
            background: var(--cbm-input-bg);
            border: 1px solid var(--cbm-input-border);
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            font-family: inherit;
            font-size: 0.875rem;
            color: var(--cbm-text);
            outline: none;
            transition: var(--cbm-transition);
        }
        .cbm-input:focus {
            border-color: var(--cbm-blue);
            background: var(--cbm-nav-hover);
        }
        .cbm-input:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .cbm-btn {
            background: var(--cbm-blue);
            color: white;
            border: none;
            border-radius: 0.75rem;
            padding: 0.75rem 1.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
        }
        .cbm-btn:hover {
            background: var(--cbm-indigo);
        }
        .cbm-btn:active {
            transform: scale(0.98);
        }
        .error-message {
            color: var(--cbm-red);
            font-size: 0.75rem;
            margin-top: 0.25rem;
            display: block;
        }
        
        /* FAQ Accordion */
        .faq-item {
            border: 1px solid var(--cbm-divider);
            border-radius: 0.75rem;
            margin-bottom: 0.75rem;
            overflow: hidden;
        }
        .faq-question {
            padding: 1rem 1.25rem;
            font-size: 0.9375rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--cbm-nav-hover);
            transition: background 0.2s;
        }
        .faq-question:hover { background: rgba(53, 91, 245, 0.08); color: var(--cbm-text); }
        .faq-answer {
            padding: 1rem 1.25rem;
            font-size: 0.875rem;
            color: var(--cbm-text-muted);
            line-height: 1.6;
            border-top: 1px solid var(--cbm-divider);
        }
    </style>

    <div class="mod-card" style="padding: 1.5rem 2rem;" x-data="{ activeTab: 'info' }">
        
        {{-- Navigation Tabs --}}
        <div class="profile-nav">
            <button type="button" @click="activeTab = 'info'" class="profile-tab" :class="activeTab === 'info' ? 'active' : ''">Informasi Akun</button>
            <button type="button" @click="activeTab = 'security'" class="profile-tab" :class="activeTab === 'security' ? 'active' : ''">Keamanan</button>
            <button type="button" @click="activeTab = 'audit'" class="profile-tab" :class="activeTab === 'audit' ? 'active' : ''">Aktivitas Saya</button>
            <button type="button" @click="activeTab = 'faq'" class="profile-tab" :class="activeTab === 'faq' ? 'active' : ''">FAQ</button>
        </div>

        {{-- Tab: Informasi Akun --}}
        <div x-show="activeTab === 'info'" style="max-width: 31.25rem; display: none;">
            <div class="cbm-input-group">
                <label class="cbm-label">Nama Lengkap</label>
                <input type="text" class="cbm-input" value="{{ $user->name }}" disabled>
            </div>
            <div class="cbm-input-group">
                <label class="cbm-label">ID Karyawan</label>
                <input type="text" class="cbm-input" value="{{ $user->nik }}" disabled>
            </div>
            <div class="cbm-input-group">
                <label class="cbm-label">Role</label>
                <input type="text" class="cbm-input" value="{{ $user->roles->first()->name ?? 'No Role' }}" disabled>
            </div>
            <div class="cbm-input-group">
                <label class="cbm-label">Station (STA)</label>
                <input type="text" class="cbm-input" value="{{ $user->station ?: 'Semua Station' }}" disabled>
            </div>
            @if($activeTier)
                <div class="cbm-input-group">
                    <label class="cbm-label">Tingkatan RBAC</label>
                    <input type="text" class="cbm-input" value="Tier {{ $activeTier->tier_level }} — {{ $activeTier->tier_name }} ({{ $activeTier->is_view_only ? 'View Only' : 'Read/Write' }})" disabled>
                </div>
            @endif
            <p style="font-size: 0.8125rem; color: var(--cbm-text-sub); margin-top: 1.5rem;">
                * Informasi akun dikelola secara terpusat oleh Super Admin. Jika terdapat kesalahan data, harap hubungi administrator.
            </p>

            {{-- STA-Scoped Personnel Profile Directory (R9) --}}
            <div style="margin-top: 1.75rem; max-width: 100%;">
                <div style="font-size: 0.85rem; font-weight: 800; margin-bottom: 0.65rem; color: var(--cbm-text);">
                    Profil Personel Station ({{ $allowedStations !== null ? implode(', ', $allowedStations) : ($user->station ?: 'Semua STA') }})
                </div>
                <div class="mod-table-wrap">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>NIK</th>
                                <th>NAMA</th>
                                <th>STATION (STA)</th>
                                <th>DIVISI</th>
                                <th>POSISI</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($staProfiles as $emp)
                                <tr>
                                    <td><code>{{ $emp->nik }}</code></td>
                                    <td><strong>{{ $emp->name }}</strong></td>
                                    <td><strong>{{ $emp->station ?: '-' }}</strong></td>
                                    <td>{{ $emp->division?->name ?? '-' }}</td>
                                    <td>{{ $emp->position?->name ?? '-' }}</td>
                                    <td>{{ $emp->status ?: 'Aktif' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align:center;color:var(--cbm-text-sub);padding:1rem;">
                                        Tidak ada data personel pada scope STA ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Tab: Keamanan (Ganti Password) --}}
        <div x-show="activeTab === 'security'" style="max-width: 31.25rem; display: none;">
            @if (session()->has('success'))
                <div style="background: rgba(74,222,128,0.15); color: #4ade80; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem; font-size: 0.875rem; font-weight: 600;">
                    {{ session('success') }}
                </div>
            @endif

            <form wire:submit="changePassword">
                <div class="cbm-input-group">
                    <label class="cbm-label">Password Saat Ini</label>
                    <input type="password" wire:model="current_password" class="cbm-input" placeholder="Masukkan password Anda saat ini">
                    @error('current_password') <span class="error-message">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-input-group">
                    <label class="cbm-label">Password Baru</label>
                    <input type="password" wire:model="password" class="cbm-input" placeholder="Minimal 8 karakter">
                    @error('password') <span class="error-message">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-input-group">
                    <label class="cbm-label">Konfirmasi Password Baru</label>
                    <input type="password" wire:model="password_confirmation" class="cbm-input" placeholder="Ulangi password baru">
                </div>
                
                <button type="submit" class="cbm-btn">Simpan Password</button>
            </form>
        </div>

        {{-- Tab: Aktivitas Saya (Audit Trail) --}}
        <div x-show="activeTab === 'audit'" style="display: none;">
            <h3 style="font-size: 1.125rem; font-weight: 700; margin-bottom: 1rem;">Recent Activity</h3>
            <div class="cbm-table-wrap">
                <table class="cbm-table">
                    <thead>
                        <tr>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--cbm-text-sub); font-weight: 600;">TIME</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--cbm-text-sub); font-weight: 600;">AKTIVITAS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($auditLogs as $log)
                        <tr style="border-bottom: 1px solid var(--cbm-divider);">
                            <td style="padding: 1rem; font-size: 0.875rem; color: var(--cbm-text-muted);">
                                {{ \Carbon\Carbon::parse($log['created_at'])->format('d M Y, H:i') }}
                            </td>
                            <td style="padding: 1rem; font-size: 0.875rem; color: var(--cbm-text);">
                                {{ $log['action'] }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Tab: FAQ --}}
        <div x-show="activeTab === 'faq'" style="display: none;">
        <div style="max-width: 43.75rem;" x-data="{ selected: 1 }">
            <h3 style="font-size: 1.125rem; font-weight: 700; margin-bottom: 1.5rem;">FAQ</h3>
            
            <div class="faq-item">
                <div class="faq-question" @click="selected !== 1 ? selected = 1 : selected = null">
                    <span>Bagaimana cara mengimpor laporan dari Excel?</span>
                    <svg x-show="selected !== 1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 1.25rem; height: 1.25rem; flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                    <svg x-show="selected === 1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="display:none; width: 1.25rem; height: 1.25rem; flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" /></svg>
                </div>
                <div class="faq-answer" x-show="selected === 1" x-collapse>
                    Admin CGK dapat menuju modul <strong>Import Data Center</strong>, lalu mengunggah berkas Excel sesuai format yang telah disediakan. Pastikan baris data tidak kosong dan sesuai template dari Document Center.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" @click="selected !== 2 ? selected = 2 : selected = null">
                    <span>Mengapa saya tidak bisa mengakses menu Laporan Eksekutif?</span>
                    <svg x-show="selected !== 2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 1.25rem; height: 1.25rem; flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                    <svg x-show="selected === 2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="display:none; width: 1.25rem; height: 1.25rem; flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" /></svg>
                </div>
                <div class="faq-answer" x-show="selected === 2" x-collapse style="display:none;">
                    Akses menu didasarkan pada peranan <i>(role-based)</i>. Menu Laporan Eksekutif hanya dapat diakses secara eksklusif oleh peran Manager dan Super Admin. PIC hanya melihat modul operasional sesuai divisinya.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" @click="selected !== 3 ? selected = 3 : selected = null">
                    <span>Apakah saya bisa mengganti ID atau nama saya sendiri?</span>
                    <svg x-show="selected !== 3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 1.25rem; height: 1.25rem; flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                    <svg x-show="selected === 3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="display:none; width: 1.25rem; height: 1.25rem; flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" /></svg>
                </div>
                <div class="faq-answer" x-show="selected === 3" x-collapse style="display:none;">
                    Tidak bisa. Informasi profil personal seperti ID dan Nama Lengkap dikunci demi integritas data dan riwayat audit. Anda hanya diizinkan untuk mengubah password Anda.
                </div>
            </div>
            
        </div>
        </div>

    </div>
</div>
