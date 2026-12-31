<div>
    <x-master.page-header title="User Management" subtitle="Akun, role, dan akses sistem." accent="blue" eyebrow="System & Security" create-label="Tambah Pengguna" />

    <x-flash />

    <div class="mod-stats">
        <div class="mod-stat"><div class="mod-stat-label">Total pengguna</div><div class="mod-stat-value">{{ $totals['all'] }}</div><div class="mod-stat-sub">semua akun</div></div>
        <div class="mod-stat"><div class="mod-stat-label">Aktif</div><div class="mod-stat-value" style="color:#10b981;">{{ $totals['active'] }}</div><div class="mod-stat-sub">dapat login</div></div>
        <div class="mod-stat"><div class="mod-stat-label">Nonaktif</div><div class="mod-stat-value">{{ $totals['inactive'] }}</div><div class="mod-stat-sub">tidak dapat login</div></div>
        <div class="mod-stat"><div class="mod-stat-label">Super Admin</div><div class="mod-stat-value">{{ $totals['admins'] }}</div><div class="mod-stat-sub">akses penuh</div></div>
    </div>

    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="search" placeholder="Cari nama, ID, email, station..." aria-label="Cari pengguna">
                </div>
                <label class="mod-field mod-field-labelled"><span>Role</span>
                    <select wire:model.live="roleFilter" class="mod-search-input mod-input-plain">
                        <option value="">All</option>
                        @foreach($roles as $r)<option value="{{ $r->name }}">{{ $r->name }}</option>@endforeach
                    </select>
                </label>
                <label class="mod-field mod-field-labelled"><span>Status</span>
                    <select wire:model.live="statusFilter" class="mod-search-input mod-input-plain">
                        <option value="">All</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </label>
                @if($search || $roleFilter || $statusFilter)
                    <button type="button" wire:click="clearFilters" class="mod-btn-outline mod-btn-sm">Reset filter</button>
                @endif
                <span wire:loading wire:target="search, roleFilter, statusFilter" class="cbm-spinner" aria-label="Memuat"></span>
            </div>
            <div class="mod-meta" style="display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;">
                <button type="button" wire:click="syncSupervisorsFromEmployees" wire:loading.attr="disabled" wire:target="syncSupervisorsFromEmployees" class="mod-btn-outline mod-btn-sm" title="Sinkronkan kolom Atasan Langsung semua akun dari Employee Database">
                    <span wire:loading.remove wire:target="syncSupervisorsFromEmployees">Sinkron Atasan Employee</span>
                    <span wire:loading wire:target="syncSupervisorsFromEmployees">Menyinkronkan...</span>
                </button>
                <span class="mod-record-count">{{ number_format($users->total()) }} pengguna</span>
            </div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>PENGGUNA</th>
                        <th>JABATAN &amp; DIVISI</th>
                        <th>STATION &amp; KORHUB</th>
                        <th>ATASAN LANGSUNG</th>
                        <th>ROLE</th>
                        <th>STATUS</th>
                        <th style="text-align:right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr wire:key="user-{{ $user->id }}">
                            <td>
                                <div style="display:flex;align-items:center;gap:.75rem;">
                                    <div style="width:2.25rem;height:2.25rem;border-radius:.625rem;background:linear-gradient(135deg,var(--cbm-blue),var(--cbm-purple,#a855f7));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.8rem;flex-shrink:0;">
                                        {{ strtoupper(mb_substr($user->name, 0, 2)) }}
                                    </div>
                                    <div style="min-width:0;">
                                        <div class="mod-aircraft-name">{{ $user->name }}@if($user->id === auth()->id()) <span class="cbm-tab-count">Anda</span>@endif</div>
                                        <div class="mod-aircraft-sub">{{ $user->nik }} &middot; {{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>{{ $user->position->name ?? '-' }}</div>
                                <div class="mod-aircraft-sub">{{ $user->division->name ?? '-' }}</div>
                            </td>
                            <td>
                                @php
                                    $uScope = $userScopeBadges[$user->id] ?? ['label' => 'Lihat: -', 'detail' => 'Default', 'tone' => 'default', 'work_label' => null, 'work_detail' => null, 'work_tone' => null];
                                    $uToneCss = static fn (string $tone): string => match ($tone) {
                                        'all' => 'background:rgba(16,185,129,.12);color:#059669;border:1px solid rgba(16,185,129,.3);',
                                        'custom' => 'background:rgba(59,130,246,.12);color:#2563eb;border:1px solid rgba(59,130,246,.3);',
                                        'readonly' => 'background:rgba(239,68,68,.12);color:#dc2626;border:1px solid rgba(239,68,68,.3);',
                                        default => 'background:rgba(245,158,11,.12);color:#d97706;border:1px solid rgba(245,158,11,.3);',
                                    };
                                @endphp
                                <div style="font-weight:700;">{{ $user->station ?: 'All' }}@if($user->aiec_aoc) <span class="mod-badge-info" style="font-size:.66rem;padding:.08rem .38rem;margin-left:.25rem;">AOC {{ $user->aiec_aoc }}</span>@endif</div>
                                @if($user->korhub)
                                    <div class="mod-aircraft-sub">{{ $user->korhub }}</div>
                                @endif
                                <div style="margin-top:.25rem;display:flex;flex-direction:column;gap:.2rem;align-items:flex-start;">
                                    <span title="Sumber scope lihat: {{ $uScope['detail'] }}" style="display:inline-flex;align-items:center;gap:.25rem;padding:.1rem .42rem;border-radius:999px;font-size:.66rem;font-weight:700;{{ $uToneCss($uScope['tone']) }}">
                                        {{ $uScope['label'] }}
                                        @if($uScope['detail'] === 'Override User')
                                            <span style="opacity:.8;">&middot; Override</span>
                                        @endif
                                    </span>
                                    @if(! empty($uScope['work_label']))
                                        <span title="Sumber scope pengerjaan: {{ $uScope['work_detail'] ?? 'Role' }}" style="display:inline-flex;align-items:center;gap:.25rem;padding:.1rem .42rem;border-radius:999px;font-size:.64rem;font-weight:700;{{ $uToneCss($uScope['work_tone'] ?? 'default') }}">
                                            {{ $uScope['work_label'] }}
                                            @if(($uScope['work_detail'] ?? '') === 'Override User')
                                                <span style="opacity:.8;">&middot; Override</span>
                                            @endif
                                        </span>
                                    @endif
                                    @if((bool) ($user->attendance_all_shifts ?? false))
                                        <span title="Leader dapat menginput absensi semua shift (termasuk saat jadwal OFF)" style="display:inline-flex;align-items:center;gap:.25rem;padding:.1rem .42rem;border-radius:999px;font-size:.64rem;font-weight:700;background:var(--cbm-status-info-bg);color:var(--cbm-status-info-text);border:1px solid var(--cbm-card-border);">
                                            Semua Shift Absensi
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div>{{ $user->supervisor->name ?? '-' }}</div>
                                @if($user->supervisor)
                                    <div class="mod-aircraft-sub">{{ $user->supervisor->nik }}</div>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:.3rem;">
                                    @forelse($user->roles as $role)
                                        <span class="mod-badge-lavender">{{ $role->name }}</span>
                                    @empty
                                        <span class="mod-badge-open">Tanpa role</span>
                                    @endforelse
                                </div>
                            </td>
                            <td>
                                @if($user->status === 'active')
                                    <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Aktif</span>
                                @else
                                    <span class="mod-badge-inactive">Nonaktif</span>
                                @endif
                                @if($user->is_default_password)
                                    <div class="mod-aircraft-sub" title="Belum mengganti password default">Password default</div>
                                @endif
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                                    <button type="button" wire:click="edit({{ $user->id }})" class="mod-action-btn">Edit</button>
                                    @if($user->id !== auth()->id())
                                        <button type="button" wire:click="resetPassword({{ $user->id }})" wire:confirm="Reset password {{ $user->name }} ke default ({{ $defaultPassword }})?" class="mod-action-btn" title="Reset password ke default">Reset PW</button>
                                        <button type="button" wire:click="delete({{ $user->id }})" wire:confirm="Hapus pengguna {{ $user->name }}?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">
                            <div class="mod-empty">
                                <div class="mod-empty-title">{{ ($search || $roleFilter || $statusFilter) ? 'Tidak ada pengguna yang cocok' : 'Belum ada pengguna' }}</div>
                                <div class="mod-empty-sub">{{ ($search || $roleFilter || $statusFilter) ? 'Ubah kata kunci atau reset filter.' : 'Klik "Tambah Pengguna" untuk mulai.' }}</div>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="mod-pagination">{{ $users->links('pagination::tailwind') }}</div>
        @endif
    </div>

    <x-master.modal :show="$isOpen" :title="$isEditMode ? 'Edit Pengguna' : 'Tambah Pengguna Baru'" :submit="$isEditMode ? 'update' : 'store'" max-width="42rem">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(14rem,1fr));gap:1rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="u-nik">ID *</label>
                <input id="u-nik" type="text" wire:model.live.debounce.400ms="nik" class="cbm-form-input" maxlength="20" autocomplete="off">
                @error('nik') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="u-name">Nama lengkap *</label>
                <input id="u-name" type="text" wire:model="name" class="cbm-form-input" maxlength="100">
                @error('name') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group" style="grid-column:1/-1;">
                <label class="cbm-form-label" for="u-email">Email *</label>
                <input id="u-email" type="email" wire:model="email" class="cbm-form-input" autocomplete="off">
                @error('email') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="u-pos">Jabatan *</label>
                <div class="cbm-select-wrap">
                    <select id="u-pos" wire:model="position_id" class="cbm-form-select">
                        <option value="">-- Pilih jabatan --</option>
                        @foreach($positions as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                    </select>
                </div>
                @error('position_id') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="u-div">Divisi</label>
                <div class="cbm-select-wrap">
                    <select id="u-div" wire:model="division_id" class="cbm-form-select">
                        <option value="">-- Tanpa divisi --</option>
                        @foreach($divisions as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                    </select>
                </div>
                @error('division_id') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="u-sta">Station / Bandara</label>
                <div class="cbm-select-wrap">
                    <select id="u-sta" wire:model.live="station" class="cbm-form-select">
                        <option value="">All stations</option>
                        @foreach($stations as $s)
                            @php
                                $staLabel = $s->kode.' - '.$s->nama
                                    .(! empty($s->korhub) ? ' ('.$s->korhub.')' : '')
                                    .(! empty($s->inactive) ? ' [Tidak Aktif]' : '');
                            @endphp
                            <option value="{{ $s->kode }}">{{ $staLabel }}</option>
                        @endforeach
                    </select>
                </div>
                @if($stations->isEmpty())
                    <span class="mod-hint-inline">
                        Belum ada data station aktif. Tambahkan terlebih dahulu di
                        <a href="{{ route('master.cbm-stations') }}" wire:navigate style="color:var(--cbm-blue);text-decoration:underline;">Master STA CBM Station &amp; Korhub</a>.
                    </span>
                @else
                    <span class="mod-hint-inline">Station base/penempatan pengguna. Cakupan akses data mengikuti Role atau Override Scope di bawah.</span>
                @endif
                @error('station') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="u-korhub">Wilayah Korhub</label>
                <div class="cbm-select-wrap">
                    <select id="u-korhub" wire:model="korhub" class="cbm-form-select">
                        <option value="">-- Sesuai role atau semua wilayah --</option>
                        @foreach($korhubOptions as $kh)
                            <option value="{{ $kh }}">{{ $kh }}</option>
                        @endforeach
                    </select>
                </div>
                <span class="mod-hint-inline">Menentukan wilayah STA untuk PIC dan Leader.</span>
                @error('korhub') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="u-sta-scope">Override Scope Lihat / Monitoring</label>
                <div class="cbm-select-wrap">
                    <select id="u-sta-scope" wire:model.live="sta_scope_mode" class="cbm-form-select">
                        @foreach($stationScopeOptions as $modeKey => $modeLabel)
                            <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <span class="mod-hint-inline">Station mana saja yang boleh dipantau/dilihat user ini.</span>
                @error('sta_scope_mode') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="u-work-sta-scope">Override Scope Pengerjaan</label>
                <div class="cbm-select-wrap">
                    <select id="u-work-sta-scope" wire:model.live="work_sta_scope_mode" class="cbm-form-select">
                        @foreach($workStationScopeOptions as $modeKey => $modeLabel)
                            <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <span class="mod-hint-inline">Station mana saja yang boleh diinput/edit. Contoh: Lihat Semua STA, Kerja CGK saja.</span>
                @error('work_sta_scope_mode') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            @if($sta_scope_mode === \App\Services\Auth\StationScopeService::MODE_CUSTOM_STAS)
                <div class="cbm-form-group" style="grid-column:1/-1;">
                    <label class="cbm-form-label">Pilih Station Lihat yang Diizinkan *</label>
                    <div style="display:flex;flex-wrap:wrap;gap:.4rem;padding:.6rem;border-radius:.75rem;background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);max-height:10rem;overflow-y:auto;">
                        @foreach($stations as $stOpt)
                            @php $isUStChecked = in_array($stOpt->kode, $allowed_stations ?? [], true); @endphp
                            <label style="display:inline-flex;align-items:center;gap:.35rem;padding:.28rem .58rem;border-radius:.5rem;cursor:pointer;font-size:.76rem;font-weight:700;border:1px solid {{ $isUStChecked ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }};background:{{ $isUStChecked ? 'var(--cbm-lavender-surface)' : 'var(--cbm-card-bg)' }};color:{{ $isUStChecked ? 'var(--cbm-lavender-text)' : 'var(--cbm-text)' }};">
                                <input type="checkbox" wire:model.live="allowed_stations" value="{{ $stOpt->kode }}" style="accent-color:var(--cbm-blue);width:.85rem;height:.85rem;">
                                <span>{{ $stOpt->kode }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('allowed_stations') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            @endif
            @if($work_sta_scope_mode === \App\Services\Auth\StationScopeService::MODE_CUSTOM_STAS)
                <div class="cbm-form-group" style="grid-column:1/-1;">
                    <label class="cbm-form-label">Pilih Station Pengerjaan yang Diizinkan *</label>
                    <div style="display:flex;flex-wrap:wrap;gap:.4rem;padding:.6rem;border-radius:.75rem;background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);max-height:10rem;overflow-y:auto;">
                        @foreach($stations as $stOpt)
                            @php $isUWStChecked = in_array($stOpt->kode, $work_allowed_stations ?? [], true); @endphp
                            <label style="display:inline-flex;align-items:center;gap:.35rem;padding:.28rem .58rem;border-radius:.5rem;cursor:pointer;font-size:.76rem;font-weight:700;border:1px solid {{ $isUWStChecked ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }};background:{{ $isUWStChecked ? 'var(--cbm-lavender-surface)' : 'var(--cbm-card-bg)' }};color:{{ $isUWStChecked ? 'var(--cbm-lavender-text)' : 'var(--cbm-text)' }};">
                                <input type="checkbox" wire:model.live="work_allowed_stations" value="{{ $stOpt->kode }}" style="accent-color:var(--cbm-blue);width:.85rem;height:.85rem;">
                                <span>{{ $stOpt->kode }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('work_allowed_stations') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            @endif
            @php
                $showAiecAocField = strtoupper(trim((string) $station)) === 'CGK'
                    || in_array(\App\Helpers\RoleHelper::LEADER_AIEC, $selectedRoles ?? [], true)
                    || in_array(\App\Helpers\RoleHelper::STOKER_AIEC, $selectedRoles ?? [], true);
            @endphp
            @if($showAiecAocField)
            <div class="cbm-form-group" style="grid-column:1/-1;">
                <label class="cbm-form-label" for="u-aiec-aoc">AOC AIEC Khusus CGK</label>
                <div class="cbm-select-wrap">
                    <select id="u-aiec-aoc" wire:model="aiec_aoc" class="cbm-form-select">
                        <option value="">-- Semua AOC CGK --</option>
                        @foreach($aiecAocOptions as $aocCode => $aocLabel)
                            <option value="{{ $aocCode }}">{{ $aocLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <span class="mod-hint-inline">Khusus CGK untuk mengunci akses stok AIEC Leader dan Stoker ke JT, ID, atau IU. Kosongkan jika boleh akses ketiganya.</span>
                @error('aiec_aoc') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            @endif
            @php
                $showAttendanceAllShifts = array_intersect($selectedRoles ?? [], \App\Helpers\RoleHelper::LEADER_ROLES) !== []
                    || $attendance_all_shifts;
            @endphp
            @if($showAttendanceAllShifts)
            <div class="cbm-form-group" style="grid-column:1/-1;">
                <label class="cbm-form-label" for="u-att-all-shifts">Akses Semua Shift di Daily Attendance (Leader Tunggal / Multi-STA)</label>
                <label style="display:flex;align-items:flex-start;gap:.55rem;padding:.65rem .8rem;border-radius:.75rem;cursor:pointer;background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);">
                    <input id="u-att-all-shifts" type="checkbox" wire:model="attendance_all_shifts" style="accent-color:var(--cbm-blue);width:1rem;height:1rem;margin-top:.12rem;flex-shrink:0;">
                    <span style="font-size:.82rem;font-weight:700;color:var(--cbm-text);line-height:1.4;">
                        Izinkan input absensi Shift Pagi, Siang, &amp; Malam (termasuk saat jadwal OFF)
                    </span>
                </label>
                <span class="mod-hint-inline">Aktifkan untuk leader tunggal (mis. BTH) atau leader yang pegang 2 STA &amp; 2 shift tetapi masuk pagi terus (mis. AIEC MDC &amp; AMQ) agar dapat menginput absensi Shift Pagi maupun Shift Malam (termasuk saat jadwal OFF).</span>
                @error('attendance_all_shifts') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            @endif
            <div class="cbm-form-group" style="grid-column:1/-1;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-bottom:.35rem;">
                    <label class="cbm-form-label" for="u-supervisor" style="margin:0;">Atasan Langsung</label>
                    <button type="button" wire:click="fillSupervisorFromEmployee" class="mod-btn-outline mod-btn-sm" style="padding:.2rem .55rem;font-size:.72rem;">
                        Tarik dari Employee
                    </button>
                </div>
                <div class="cbm-select-wrap">
                    <select id="u-supervisor" wire:model.live="supervisor_id" class="cbm-form-select">
                        <option value="">-- Tanpa atasan langsung --</option>
                        @foreach($supervisorOptions as $sup)
                            @php
                                $supRoles = $sup->roles->pluck('name')->implode(', ');
                                $supLabel = implode(' · ', array_filter(
                                    [$sup->name, $sup->nik, $supRoles, $sup->korhub],
                                    static fn ($val): bool => trim((string) $val) !== ''
                                ));
                            @endphp
                            <option value="{{ $sup->id }}">{{ $supLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <span class="mod-hint-inline">
                    {{ $employeeSupervisorHint !== '' ? $employeeSupervisorHint : 'Leader diarahkan ke PIC divisinya, sedangkan PIC diarahkan ke Korhub wilayah.' }}
                </span>
                @error('supervisor_id') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group" style="grid-column:1/-1;">
                <label class="cbm-form-label">Role / Hak Akses * <span style="font-weight:500;color:var(--cbm-text-muted);font-size:.75rem;">(Bisa pilih lebih dari 1 untuk Dual Role, mis. KORHUB + PIC CBM Development &amp; General)</span></label>
                <div style="display:flex;flex-wrap:wrap;gap:.45rem;padding:.65rem;border-radius:.75rem;background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);max-height:11rem;overflow-y:auto;">
                    @foreach($roles as $r)
                        @php $isChecked = in_array($r->name, $selectedRoles ?? [], true); @endphp
                        <label style="display:inline-flex;align-items:center;gap:.4rem;padding:.35rem .65rem;border-radius:.55rem;cursor:pointer;font-size:.78rem;font-weight:600;border:1px solid {{ $isChecked ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }};background:{{ $isChecked ? 'var(--cbm-lavender-surface)' : 'var(--cbm-card-bg)' }};color:{{ $isChecked ? 'var(--cbm-lavender-text)' : 'var(--cbm-text)' }};transition:all .15s ease;">
                            <input type="checkbox" wire:model.live="selectedRoles" value="{{ $r->name }}" style="accent-color:var(--cbm-blue);width:.9rem;height:.9rem;cursor:pointer;">
                            <span>{{ $r->name }}</span>
                        </label>
                    @endforeach
                </div>
                @error('role') <span class="mod-field-error">{{ $message }}</span> @enderror
                @error('selectedRoles') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group" style="grid-column:1/-1;margin-bottom:0;">
                <label class="cbm-form-label" for="u-status">Status akun *</label>
                <div class="cbm-select-wrap">
                    <select id="u-status" wire:model="status" class="cbm-form-select">
                        <option value="active">Aktif — dapat login</option>
                        <option value="inactive">Nonaktif — tidak dapat login</option>
                    </select>
                </div>
                @error('status') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>

        @unless($isEditMode)
            <div class="mod-hint mod-hint-ok" style="margin:1rem 0 0;">
                Password awal akun baru adalah <code>{{ $defaultPassword }}</code>. Pengguna wajib menggantinya saat login pertama.
            </div>
        @endunless
    </x-master.modal>
</div>
