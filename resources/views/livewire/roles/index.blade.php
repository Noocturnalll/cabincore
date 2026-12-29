<div>
    <x-master.page-header 
        title="Roles & Permissions" 
        subtitle="Kelola role pengguna dan hak akses per modul." 
        accent="lavender" 
        eyebrow="System & Security" 
        :create-label="$canManageRoles ? 'Tambah Role' : null" 
    />

    <x-flash />

    {{-- Stats Overview --}}
    <div class="mod-stats">
        <div class="mod-stat">
            <div class="mod-stat-label">Total Role</div>
            <div class="mod-stat-value" style="color:var(--cbm-text);">{{ $totalRoles }}</div>
            <div class="mod-stat-sub">terdaftar</div>
        </div>
        <div class="mod-stat">
            <div class="mod-stat-label">Total Hak Akses</div>
            <div class="mod-stat-value" style="color:var(--cbm-blue);">{{ $totalPermissions }}</div>
            <div class="mod-stat-sub">terdaftar</div>
        </div>
        <div class="mod-stat">
            <div class="mod-stat-label">Pengaturan Akses</div>
            <div class="mod-stat-value" style="color:var(--cbm-status-success-text);font-size:1.15rem;font-weight:800;">Per Role</div>
            <div class="mod-stat-sub">diatur lewat matriks hak akses</div>
        </div>
    </div>

    {{-- Roles Card --}}
    <div class="mod-card mod-card-accent-purple" style="margin-top:1.25rem;">
        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="search" placeholder="Cari nama role..." aria-label="Cari role">
                </div>
                @if($search)
                    <button type="button" wire:click="$set('search', '')" class="mod-btn-outline mod-btn-sm">Reset</button>
                @endif
                <span wire:loading wire:target="search" class="cbm-spinner" aria-label="Memuat"></span>
            </div>
            <div class="mod-meta">
                <span class="mod-record-count">{{ number_format($roles->total()) }} role terdaftar</span>
            </div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th style="width:26%;">NAMA ROLE</th>
                        <th style="width:14%;">PENGGUNA</th>
                        <th style="width:16%;">HAK AKSES</th>
                        <th style="width:20%;">SCOPE STATION</th>
                        <th style="text-align:right;width:24%;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $role)
                        <tr wire:key="role-{{ $role->id }}">
                            <td>
                                <div style="display:flex;align-items:center;gap:.75rem;">
                                    <div style="width:2.25rem;height:2.25rem;border-radius:.625rem;background:var(--cbm-lavender-surface);border:1px solid var(--cbm-lavender-border);color:var(--cbm-lavender-text);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.85rem;flex-shrink:0;">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.1rem;height:1.1rem;color:var(--cbm-lavender-text);">
                                            <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="mod-aircraft-name" style="font-weight:800;font-size:.95rem;">
                                            {{ $role->name }}
                                            @if($role->name === \App\Helpers\RoleHelper::SUPER_ADMIN)
                                                <span class="mod-badge-closed" style="margin-left:.35rem;font-size:.7rem;">Akses Penuh</span>
                                            @endif
                                        </div>
                                        <div class="mod-aircraft-sub">Guard: <code>{{ $role->guard_name }}</code></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="mod-badge-progress" style="background:rgba(59,130,246,.1);color:var(--cbm-blue);border-color:rgba(59,130,246,.25);font-weight:700;">
                                    {{ $role->users_count }} pengguna
                                </span>
                            </td>
                            <td>
                                @if($role->name === \App\Helpers\RoleHelper::SUPER_ADMIN)
                                    <span class="mod-badge-closed" style="background:rgba(16,185,129,.1);color:#10b981;border-color:rgba(16,185,129,.3);">Semua Hak Akses</span>
                                @else
                                    <span class="mod-badge-open" style="font-weight:700;">
                                        {{ $role->permissions_count }} hak akses
                                    </span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $scopeBadge = $roleScopeBadges[$role->id] ?? ['label' => 'Default', 'tone' => 'default', 'work_label' => null, 'work_tone' => null];
                                    $toneCss = static fn (string $tone): string => match ($tone) {
                                        'all' => 'background:rgba(16,185,129,.12);color:#059669;border-color:rgba(16,185,129,.3);',
                                        'korhub' => 'background:rgba(139,92,246,.12);color:#7c3aed;border-color:rgba(139,92,246,.3);',
                                        'custom' => 'background:rgba(59,130,246,.12);color:#2563eb;border-color:rgba(59,130,246,.3);',
                                        'single' => 'background:rgba(245,158,11,.12);color:#d97706;border-color:rgba(245,158,11,.3);',
                                        'readonly' => 'background:rgba(239,68,68,.12);color:#dc2626;border-color:rgba(239,68,68,.3);',
                                        default => 'background:rgba(100,116,139,.1);color:var(--cbm-text-muted);border-color:var(--cbm-card-border);',
                                    };
                                @endphp
                                <div style="display:flex;flex-direction:column;gap:.25rem;align-items:flex-start;">
                                    <span class="mod-badge-progress" style="{{ $toneCss($scopeBadge['tone']) }}font-weight:700;font-size:.72rem;">
                                        Lihat: {{ $scopeBadge['label'] }}
                                    </span>
                                    @if(! empty($scopeBadge['work_label']))
                                        <span class="mod-badge-progress" style="{{ $toneCss($scopeBadge['work_tone'] ?? 'default') }}font-weight:700;font-size:.68rem;">
                                            {{ $scopeBadge['work_label'] }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <div style="display:flex;justify-content:flex-end;gap:.5rem;align-items:center;">
                                    @if(! $canManageRoles)
                                        <span class="mod-aircraft-sub" style="font-style:italic;">Mode Read-Only</span>
                                    @elseif($role->name !== \App\Helpers\RoleHelper::SUPER_ADMIN)
                                        <button type="button" wire:click="openPermissionsMatrix({{ $role->id }})" class="mod-action-btn" style="background:var(--cbm-lavender-surface);color:var(--cbm-lavender-text);border-color:var(--cbm-lavender-border);font-weight:700;">
                                            Atur Hak Akses
                                        </button>
                                        <button type="button" wire:click="editRole({{ $role->id }})" class="mod-action-btn">
                                            Edit
                                        </button>
                                        @if($role->users_count === 0)
                                            <button type="button" wire:click="deleteRole({{ $role->id }})" wire:confirm="Hapus role '{{ $role->name }}'?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">
                                                Hapus
                                            </button>
                                        @endif
                                    @else
                                        <span class="mod-aircraft-sub" style="font-style:italic;">Dilindungi sistem</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                Tidak ada role yang sesuai pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($roles->hasPages())
            <div class="mod-pagination" style="padding:.75rem 1.25rem;border-top:1px solid var(--cbm-divider);">
                {{ $roles->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Tambah / Edit Role --}}
    <x-master.modal :show="$isRoleModalOpen" :title="$isEditRoleMode ? 'Edit Role' : 'Tambah Role Baru'" submit-label="Simpan Role" submit="saveRole" close="closeRoleModal">
        <div style="display:flex;flex-direction:column;gap:1.1rem;">
            <div class="cbm-form-group" style="margin-bottom:0;">
                <label class="cbm-form-label" for="role-name">Nama Role *</label>
                <input id="role-name" wire:model="roleName" type="text" class="cbm-form-input" placeholder="Contoh: Admin All">
                <span class="mod-hint-inline">Nama role tidak boleh sama dengan role lain.</span>
                @error('roleName') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>

            <div class="cbm-form-group" style="margin-bottom:0;">
                <label class="cbm-form-label" for="role-sta-scope">Scope Lihat / Monitoring Station</label>
                <div class="cbm-select-wrap">
                    <select id="role-sta-scope" wire:model.live="roleStaScopeMode" class="cbm-form-select">
                        @foreach($stationScopeOptions as $modeKey => $modeLabel)
                            <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <span class="mod-hint-inline">Menentukan station mana saja yang bisa dilihat/dipantau role ini, terpisah dari station base di akun pengguna.</span>
                @error('roleStaScopeMode') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>

            @if($roleStaScopeMode === \App\Services\Auth\StationScopeService::MODE_CUSTOM_STAS)
                <div class="cbm-form-group" style="margin-bottom:0;">
                    <label class="cbm-form-label">Pilih Station Lihat yang Diizinkan *</label>
                    <div style="display:flex;flex-wrap:wrap;gap:.4rem;padding:.6rem;border-radius:.75rem;background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);max-height:11rem;overflow-y:auto;">
                        @foreach($stationOptions as $stOpt)
                            @php $isStChecked = in_array($stOpt->kode, $roleAllowedStations ?? [], true); @endphp
                            <label style="display:inline-flex;align-items:center;gap:.35rem;padding:.28rem .58rem;border-radius:.5rem;cursor:pointer;font-size:.76rem;font-weight:700;border:1px solid {{ $isStChecked ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }};background:{{ $isStChecked ? 'var(--cbm-lavender-surface)' : 'var(--cbm-card-bg)' }};color:{{ $isStChecked ? 'var(--cbm-lavender-text)' : 'var(--cbm-text)' }};">
                                <input type="checkbox" wire:model.live="roleAllowedStations" value="{{ $stOpt->kode }}" style="accent-color:var(--cbm-blue);width:.85rem;height:.85rem;">
                                <span>{{ $stOpt->kode }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('roleAllowedStations') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            @endif

            <div class="cbm-form-group" style="margin-bottom:0;">
                <label class="cbm-form-label" for="role-work-sta-scope">Scope Pengerjaan / Input-Edit Station</label>
                <div class="cbm-select-wrap">
                    <select id="role-work-sta-scope" wire:model.live="roleWorkStaScopeMode" class="cbm-form-select">
                        @foreach($workStationScopeOptions as $modeKey => $modeLabel)
                            <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <span class="mod-hint-inline">Menentukan station mana yang boleh dikerjakan (input, ubah, close, hapus). Contoh: Lihat Semua STA, Kerja hanya CGK.</span>
                @error('roleWorkStaScopeMode') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>

            @if($roleWorkStaScopeMode === \App\Services\Auth\StationScopeService::MODE_CUSTOM_STAS)
                <div class="cbm-form-group" style="margin-bottom:0;">
                    <label class="cbm-form-label">Pilih Station Pengerjaan yang Diizinkan *</label>
                    <div style="display:flex;flex-wrap:wrap;gap:.4rem;padding:.6rem;border-radius:.75rem;background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);max-height:11rem;overflow-y:auto;">
                        @foreach($stationOptions as $stOpt)
                            @php $isWStChecked = in_array($stOpt->kode, $roleWorkAllowedStations ?? [], true); @endphp
                            <label style="display:inline-flex;align-items:center;gap:.35rem;padding:.28rem .58rem;border-radius:.5rem;cursor:pointer;font-size:.76rem;font-weight:700;border:1px solid {{ $isWStChecked ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }};background:{{ $isWStChecked ? 'var(--cbm-lavender-surface)' : 'var(--cbm-card-bg)' }};color:{{ $isWStChecked ? 'var(--cbm-lavender-text)' : 'var(--cbm-text)' }};">
                                <input type="checkbox" wire:model.live="roleWorkAllowedStations" value="{{ $stOpt->kode }}" style="accent-color:var(--cbm-blue);width:.85rem;height:.85rem;">
                                <span>{{ $stOpt->kode }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('roleWorkAllowedStations') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            @endif
        </div>
    </x-master.modal>

    {{-- Modal Matrix Hak Akses Per Modul (No Access / Read-Only / CRUD) --}}
    <x-master.modal :show="$isMatrixModalOpen" title="Matriks Hak Akses: {{ $matrixRoleName }}" submit-label="Simpan Hak Akses" submit="savePermissions" close="closeMatrixModal" max-width="72rem">
        @php
            $totalModulesCount = count($moduleAccess);
            $activeReadCount = count(array_filter($moduleAccess, fn (string $v): bool => $v === 'read'));
            $activeCrudCount = count(array_filter($moduleAccess, fn (string $v): bool => $v === 'crud'));
            $activeModulesCount = $activeReadCount + $activeCrudCount;
        @endphp
        <div style="display:flex;flex-direction:column;gap:1.15rem;max-height:74vh;overflow-y:auto;padding-right:.35rem;">
            <div class="mod-hint mod-hint-ok" style="margin:0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;">
                <div style="line-height:1.45;">
                    Atur akses tiap modul untuk role <strong>{{ $matrixRoleName }}</strong>.
                    <span style="color:var(--cbm-text-muted);font-size:.82rem;"><strong>No Access</strong> memblokir rute, <strong>Read-Only</strong> hanya lihat &amp; ekspor, <strong>CRUD</strong> tambah, ubah &amp; hapus.</span>
                </div>
                <div style="display:flex;gap:.45rem;align-items:center;flex-wrap:wrap;">
                    <span class="mod-badge-closed" style="background:var(--cbm-lavender-surface);color:var(--cbm-lavender-text);border-color:var(--cbm-lavender-border);font-size:.78rem;font-weight:700;">
                        {{ $activeModulesCount }} / {{ $totalModulesCount }} modul aktif
                    </span>
                    <span class="mod-badge-progress" style="font-size:.75rem;font-weight:700;background:rgba(59,130,246,.12);color:#2563eb;border-color:rgba(59,130,246,.3);">
                        {{ $activeReadCount }} Read-Only
                    </span>
                    <span class="mod-badge-closed" style="font-size:.75rem;font-weight:700;">
                        {{ $activeCrudCount }} CRUD
                    </span>
                </div>
            </div>

            {{-- Scope Lihat & Scope Pengerjaan Station pada Role --}}
            <div style="padding:.85rem 1rem;background:var(--cbm-card-bg);border:1px solid var(--cbm-card-border);border-radius:.875rem;display:flex;flex-direction:column;gap:.75rem;">
                <div>
                    <div style="font-weight:800;font-size:.9rem;color:var(--cbm-text);">Scope Akses Station (Lihat vs Pengerjaan)</div>
                    <div style="font-size:.77rem;color:var(--cbm-text-muted);">Pisahkan cakupan monitoring (lihat semua STA) dengan cakupan pengerjaan (input/edit hanya di STA tanggung jawabnya).</div>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));gap:.85rem;">
                    <div>
                        <label for="matrix-sta-scope" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Scope Lihat / Monitoring</label>
                        <div class="cbm-select-wrap">
                            <select id="matrix-sta-scope" wire:model.live="matrixStaScopeMode" class="cbm-form-select" aria-label="Scope lihat station role">
                                @foreach($stationScopeOptions as $modeKey => $modeLabel)
                                    <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('matrixStaScopeMode') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="matrix-work-sta-scope" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Scope Pengerjaan / Input-Edit</label>
                        <div class="cbm-select-wrap">
                            <select id="matrix-work-sta-scope" wire:model.live="matrixWorkStaScopeMode" class="cbm-form-select" aria-label="Scope pengerjaan station role">
                                @foreach($workStationScopeOptions as $modeKey => $modeLabel)
                                    <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('matrixWorkStaScopeMode') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                @if($matrixStaScopeMode === \App\Services\Auth\StationScopeService::MODE_CUSTOM_STAS)
                    <div>
                        <div style="font-size:.73rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text-muted);">Station Lihat yang Diizinkan *</div>
                        <div style="display:flex;flex-wrap:wrap;gap:.4rem;padding:.6rem;border-radius:.7rem;background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);max-height:9.5rem;overflow-y:auto;">
                            @foreach($stationOptions as $stOpt)
                                @php $isMStChecked = in_array($stOpt->kode, $matrixAllowedStations ?? [], true); @endphp
                                <label style="display:inline-flex;align-items:center;gap:.35rem;padding:.26rem .55rem;border-radius:.48rem;cursor:pointer;font-size:.75rem;font-weight:700;border:1px solid {{ $isMStChecked ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }};background:{{ $isMStChecked ? 'var(--cbm-lavender-surface)' : 'var(--cbm-card-bg)' }};color:{{ $isMStChecked ? 'var(--cbm-lavender-text)' : 'var(--cbm-text)' }};">
                                    <input type="checkbox" wire:model.live="matrixAllowedStations" value="{{ $stOpt->kode }}" style="accent-color:var(--cbm-blue);width:.85rem;height:.85rem;">
                                    <span>{{ $stOpt->kode }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('matrixAllowedStations') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                @endif

                @if($matrixWorkStaScopeMode === \App\Services\Auth\StationScopeService::MODE_CUSTOM_STAS)
                    <div>
                        <div style="font-size:.73rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text-muted);">Station Pengerjaan yang Diizinkan *</div>
                        <div style="display:flex;flex-wrap:wrap;gap:.4rem;padding:.6rem;border-radius:.7rem;background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);max-height:9.5rem;overflow-y:auto;">
                            @foreach($stationOptions as $stOpt)
                                @php $isMWStChecked = in_array($stOpt->kode, $matrixWorkAllowedStations ?? [], true); @endphp
                                <label style="display:inline-flex;align-items:center;gap:.35rem;padding:.26rem .55rem;border-radius:.48rem;cursor:pointer;font-size:.75rem;font-weight:700;border:1px solid {{ $isMWStChecked ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }};background:{{ $isMWStChecked ? 'var(--cbm-lavender-surface)' : 'var(--cbm-card-bg)' }};color:{{ $isMWStChecked ? 'var(--cbm-lavender-text)' : 'var(--cbm-text)' }};">
                                    <input type="checkbox" wire:model.live="matrixWorkAllowedStations" value="{{ $stOpt->kode }}" style="accent-color:var(--cbm-blue);width:.85rem;height:.85rem;">
                                    <span>{{ $stOpt->kode }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('matrixWorkAllowedStations') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                @endif
            </div>

            {{-- Toolbar: Search & Global Quick Actions --}}
            <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:.75rem 1rem;background:var(--cbm-card-bg);border:1px solid var(--cbm-card-border);border-radius:.875rem;">
                <div class="mod-field mod-field-search" style="flex:1;min-width:16rem;max-width:28rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.250ms="permissionSearch" class="mod-search-input" type="search" placeholder="Cari nama modul, grup, atau kode akses..." aria-label="Cari hak akses">
                </div>
                <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
                    <button type="button" wire:click="setAllModulesAccess('crud')" class="mod-action-btn" style="font-size:.78rem;font-weight:700;color:#059669;background:rgba(16,185,129,.1);border-color:rgba(16,185,129,.3);">
                        Semua CRUD
                    </button>
                    <button type="button" wire:click="setAllModulesAccess('read')" class="mod-action-btn" style="font-size:.78rem;font-weight:700;color:#2563eb;background:rgba(59,130,246,.1);border-color:rgba(59,130,246,.3);">
                        Semua Read-Only
                    </button>
                    <button type="button" wire:click="setAllModulesAccess('none')" class="mod-action-btn" style="font-size:.78rem;font-weight:700;color:#ef4444;background:rgba(239,68,68,.1);border-color:rgba(239,68,68,.25);">
                        Kosongkan Semua
                    </button>
                </div>
            </div>

            @forelse($moduleGroups as $groupKey => $group)
                @php
                    $groupTotal = count($group['modules']);
                    $groupActive = 0;
                    foreach ($group['modules'] as $gm) {
                        if (($moduleAccess[$gm['key']] ?? 'none') !== 'none') {
                            $groupActive++;
                        }
                    }
                @endphp
                <div style="background:var(--cbm-bg-subtle, rgba(255,255,255,.02));border:1px solid var(--cbm-card-border);border-radius:1rem;padding:1.05rem;display:flex;flex-direction:column;gap:.8rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;border-bottom:1px solid var(--cbm-card-border);padding-bottom:.7rem;">
                        <div>
                            <div style="display:flex;align-items:center;gap:.6rem;">
                                <div style="font-weight:800;font-size:.95rem;color:var(--cbm-text);">{{ $group['title'] }}</div>
                                <span class="mod-badge-progress" style="font-size:.7rem;padding:.15rem .5rem;background:rgba(59,130,246,.1);color:var(--cbm-blue);border-color:rgba(59,130,246,.25);">
                                    {{ $groupActive }} / {{ $groupTotal }} modul aktif
                                </span>
                            </div>
                            <div style="font-size:.78rem;color:var(--cbm-text-muted);margin-top:.15rem;">{{ $group['desc'] }}</div>
                        </div>
                        <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
                            <button type="button" wire:click="setCategoryAccess('{{ $groupKey }}', 'crud')" class="mod-action-btn" style="font-size:.73rem;padding:.25rem .55rem;color:#059669;border-color:rgba(16,185,129,.3);">
                                CRUD
                            </button>
                            <button type="button" wire:click="setCategoryAccess('{{ $groupKey }}', 'read')" class="mod-action-btn" style="font-size:.73rem;padding:.25rem .55rem;color:#2563eb;border-color:rgba(59,130,246,.3);">
                                Read-Only
                            </button>
                            <button type="button" wire:click="setCategoryAccess('{{ $groupKey }}', 'none')" class="mod-action-btn" style="font-size:.73rem;padding:.25rem .55rem;color:#ef4444;border-color:rgba(239,68,68,.25);">
                                Kosongkan
                            </button>
                        </div>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:.55rem;">
                        @foreach($group['modules'] as $mod)
                            @php
                                $modKey = $mod['key'];
                                $level = $moduleAccess[$modKey] ?? 'none';
                                $supportsCrud = (bool) ($mod['supports_crud'] ?? false);
                                $rowBorder = match ($level) {
                                    'crud' => 'rgba(16,185,129,.4)',
                                    'read' => 'rgba(59,130,246,.35)',
                                    default => 'var(--cbm-card-border)',
                                };
                            @endphp
                            <div wire:key="mod-row-{{ $modKey }}" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:.65rem .85rem;border-radius:.7rem;background:var(--cbm-card-bg);border:1px solid {{ $rowBorder }};">
                                <div style="min-width:14rem;flex:1;">
                                    <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                                        <span style="font-weight:700;font-size:.85rem;color:var(--cbm-text);">{{ $mod['label'] }}</span>
                                        @if(! $supportsCrud)
                                            <span style="font-size:.66rem;font-weight:700;padding:.1rem .4rem;border-radius:999px;background:rgba(100,116,139,.14);color:var(--cbm-text-muted);">Hanya Read</span>
                                        @endif
                                    </div>
                                    <div style="font-size:.75rem;color:var(--cbm-text-muted);margin-top:.15rem;">{{ $mod['description'] }}</div>
                                </div>

                                <div style="display:inline-flex;border:1px solid var(--cbm-card-border);border-radius:.55rem;overflow:hidden;flex-shrink:0;background:var(--cbm-bg-subtle, rgba(15,23,42,.03));">
                                    <button type="button"
                                        wire:click="setModuleAccess('{{ $modKey }}', 'none')"
                                        style="padding:.35rem .7rem;font-size:.74rem;font-weight:700;border:0;cursor:pointer;transition:all .12s;{{ $level === 'none' ? 'background:#ef4444;color:#fff;' : 'background:transparent;color:var(--cbm-text-muted);' }}">
                                        No Access
                                    </button>
                                    <button type="button"
                                        wire:click="setModuleAccess('{{ $modKey }}', 'read')"
                                        style="padding:.35rem .7rem;font-size:.74rem;font-weight:700;border:0;border-left:1px solid var(--cbm-card-border);cursor:pointer;transition:all .12s;{{ $level === 'read' ? 'background:#2563eb;color:#fff;' : 'background:transparent;color:var(--cbm-text-muted);' }}">
                                        Read-Only
                                    </button>
                                    @if($supportsCrud)
                                        <button type="button"
                                            wire:click="setModuleAccess('{{ $modKey }}', 'crud')"
                                            style="padding:.35rem .7rem;font-size:.74rem;font-weight:700;border:0;border-left:1px solid var(--cbm-card-border);cursor:pointer;transition:all .12s;{{ $level === 'crud' ? 'background:#059669;color:#fff;' : 'background:transparent;color:var(--cbm-text-muted);' }}">
                                            CRUD
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                    Tidak ada modul yang sesuai dengan pencarian "{{ $permissionSearch }}".
                </div>
            @endforelse

            {{-- Special Fine-Grained Capabilities --}}
            @if(! empty($specialPermissions) && trim($permissionSearch) === '')
                <div style="background:var(--cbm-bg-subtle, rgba(255,255,255,.02));border:1px solid var(--cbm-card-border);border-radius:1rem;padding:1.05rem;display:flex;flex-direction:column;gap:.8rem;">
                    <div style="border-bottom:1px solid var(--cbm-card-border);padding-bottom:.65rem;">
                        <div style="font-weight:800;font-size:.95rem;color:var(--cbm-text);">Workflow &amp; Scope Capabilities</div>
                        <div style="font-size:.78rem;color:var(--cbm-text-muted);margin-top:.15rem;">Hak akses tambahan untuk approval Workforce, proses gudang IMS, dan cakupan lintas divisi.</div>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 19rem), 1fr));gap:.55rem;">
                        @foreach($specialPermissions as $permKey => $permLabel)
                            <label wire:key="spec-{{ $permKey }}" style="display:flex;align-items:center;gap:.6rem;padding:.55rem .75rem;border-radius:.625rem;background:var(--cbm-card-bg);border:1px solid var(--cbm-card-border);cursor:pointer;">
                                <input type="checkbox" wire:model.live="selectedSpecialPermissions.{{ $permKey }}" style="width:1.05rem;height:1.05rem;accent-color:var(--cbm-blue);flex-shrink:0;">
                                <div style="min-width:0;flex:1;">
                                    <div style="font-weight:700;font-size:.8rem;color:var(--cbm-text);line-height:1.25;">{{ $permLabel }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </x-master.modal>
</div>
