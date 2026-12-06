<div>
    <style>
        .rot-layout { display: grid; grid-template-columns: minmax(15rem, 19rem) minmax(0, 1fr); gap: 1.25rem; align-items: start; }
        @media (max-width: 960px) { .rot-layout { grid-template-columns: 1fr; } }
        .rot-list { display: flex; flex-direction: column; gap: .625rem; max-height: calc(100vh - 14rem); overflow-y: auto; padding-right: .25rem; }
        @media (max-width: 960px) { .rot-list { max-height: 18rem; } }
        .rot-item { text-align: left; width: 100%; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-left: 3.5px solid transparent; border-radius: .875rem; padding: .875rem 1rem; cursor: pointer; font-family: inherit; transition: border-color .2s, background .2s, transform .2s, box-shadow .2s; }
        .rot-item:hover { transform: translateY(-1px); background: var(--cbm-nav-hover); }
        .rot-item.active { border-color: rgba(53, 91, 245, 0.35); border-left-color: var(--cbm-blue, #355BF5); background: rgba(53, 91, 245, 0.08); box-shadow: 0 4px 12px rgba(53, 91, 245, 0.08); }
        .rot-item.active .rot-title { color: var(--cbm-blue, #355BF5); }
        .rot-title { font-weight: 700; font-size: .875rem; color: var(--cbm-text); line-height: 1.3; word-break: break-word; }
        .rot-meta { font-size: .72rem; color: var(--cbm-text-muted); margin-top: .25rem; }
        .rot-actions { display: flex; gap: .375rem; margin-top: .625rem; }
        .rot-act { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: .3rem; padding: .35rem .5rem; border-radius: .5rem; font-size: .72rem; font-weight: 700; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg); color: var(--cbm-text); cursor: pointer; text-decoration: none; font-family: inherit; }
        .rot-act:hover { color: var(--cbm-text); background: var(--cbm-nav-hover); }
        .rot-act.danger { color: #ef4444; border-color: rgba(239,68,68,.35); }
        .rot-act svg { width: .9rem; height: .9rem; }
        .rot-viewer { padding: 0; overflow: hidden; height: calc(100vh - 14rem); min-height: 28rem; display: flex; flex-direction: column; }
        .rot-viewer-bar { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .625rem 1rem; border-bottom: 1px solid var(--cbm-divider); background: var(--cbm-nav-hover); }
        .rot-viewer iframe { flex: 1; width: 100%; border: 0; background: #fff; }
    </style>

    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-lavender">Operations</div>
            <div class="mod-title">Aircraft Rotation</div>
            <div class="mod-subtitle">Cari flight per rute dan lihat jadwal rotasi dari file Excel.</div>
        </div>
    </div>

    <x-flash />
    @if (session()->has('message'))
        <div class="cbm-flash cbm-flash-success" role="status" x-data x-init="setTimeout(() => $el.remove(), 6000)" style="margin-bottom:1rem;">{{ session('message') }}</div>
    @endif
    @if ($errors->any())
        <div class="cbm-flash cbm-flash-error" role="alert" style="margin-bottom:1rem;">{{ $errors->first() }}</div>
    @endif

    {{-- Upload --}}
    <div class="mod-card mod-card-accent-purple" style="margin-bottom:1.25rem;">
        <form action="{{ route('import.aircraft-rotation') }}" method="POST" enctype="multipart/form-data"
              x-data="{ busy: false, name: '' }" @submit="busy = true"
              style="padding:1.25rem 1.5rem;display:flex;gap:1.25rem;align-items:center;flex-wrap:wrap;">
            @csrf
            <div style="flex:1 1 16rem;min-width:0;">
                <h4 style="margin:0;font-size:1rem;color:var(--cbm-text);font-weight:700;">Upload file rotasi baru</h4>
                <p style="margin:.25rem 0 0;font-size:.8125rem;color:var(--cbm-text-muted);">
                    Format .xls / .xlsx (otomatis dirender identik Excel &amp; dikonversi ke PDF Landscape A3) atau upload .pdf langsung, maksimal 50 MB.
                </p>
            </div>
            <label class="mod-btn-outline" :style="{ opacity: busy ? '0.6' : '1', pointerEvents: busy ? 'none' : 'auto', cursor: busy ? 'default' : 'pointer' }" style="margin:0;max-width:100%;">
                <span style="display:inline-flex;align-items:center;gap:.4rem;min-width:0;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:1rem;height:1rem;flex-shrink:0;"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                    <span x-text="name || 'Pilih Excel / PDF'" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:16rem;"></span>
                </span>
                <input type="file" name="importFile" accept=".xlsx,.xls,.pdf" required style="display:none;" @change="name = $event.target.files[0]?.name || ''">
            </label>
            <button type="submit" class="mod-btn-primary" :disabled="busy || !name">
                <span x-show="!busy">Upload &amp; Render</span>
                <span x-show="busy" x-cloak style="display:inline-flex;align-items:center;gap:.4rem;"><span class="cbm-spinner"></span> Mengunggah &amp; merender...</span>
            </button>
        </form>
    </div>

    @if($rotations->isNotEmpty())
        {{-- Flight & Route Search Card --}}
        <div class="mod-card" style="margin-bottom:1.25rem;">
            <div class="mod-card-header">
                <div>
                    <h3 class="mod-card-title">Cari Flight &amp; Rute</h3>
                    <p class="mod-card-subtitle">
                        Sumber: <strong>{{ $selectedRotation?->title ?? '-' }}</strong> &middot; Contoh: <code>CGK SUB</code>, <code>798</code>, <code>JT798</code>, atau <code>PK-LHY</code>
                    </p>
                </div>
                <div style="display:flex;gap:.35rem;flex-wrap:wrap;align-items:center;">
                    @foreach(['' => 'Semua', 'JT' => 'JT · Lion', 'ID' => 'ID · Batik', 'IU' => 'IU · SAJ', 'IW' => 'IW · Wings', 'OD' => 'OD', 'SL' => 'SL'] as $code => $label)
                        <button type="button"
                                wire:click="setAirlineFilter('{{ $code }}')"
                                class="cbm-tab {{ $airlineFilter === $code ? 'active' : '' }}"
                                style="padding:.32rem .75rem;font-size:.75rem;">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="mod-toolbar">
                <div class="mod-filters" style="flex:1 1 auto;">
                    <div class="mod-field mod-field-search" style="flex:1 1 20rem;max-width:34rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <input wire:model.live.debounce.300ms="flightSearch"
                               class="mod-search-input"
                               style="width:100%;"
                               type="search"
                               placeholder="Cari rute CGK SUB, flight 798 atau JT798, atau A/C Reg"
                               aria-label="Cari flight atau rute">
                    </div>
                    @if($searchResult && $searchResult['parsed_origin'] && $searchResult['parsed_dest'])
                        <button type="button" wire:click="swapRoute" class="mod-action-btn" title="Balik arah rute">
                            Balik {{ $searchResult['parsed_dest'] }} &rarr; {{ $searchResult['parsed_origin'] }}@if($searchResult['reverse_count'] > 0) &middot; {{ $searchResult['reverse_count'] }}@endif
                        </button>
                    @endif
                    @if($flightSearch !== '' || $airlineFilter !== '')
                        <button type="button" wire:click="clearFlightSearch" class="mod-btn-outline" style="padding:.4rem .8rem;font-size:.76rem;">Reset</button>
                    @endif
                    <span wire:loading wire:target="flightSearch, airlineFilter, selectRotation, swapRoute, clearFlightSearch" class="cbm-spinner" aria-label="Mencari"></span>
                </div>
                @if($searchResult !== null)
                    <div class="mod-meta">
                        <span class="mod-record-count">{{ count($searchResult['legs']) }} flight ditemukan dari {{ number_format($searchResult['total_legs']) }} leg</span>
                    </div>
                @endif
            </div>

            @if($searchResult !== null)
                <div class="mod-table-wrap" style="max-height:24rem;">
                    <table class="mod-table" style="white-space:nowrap;">
                        <thead>
                            <tr>
                                <th>FLIGHT</th>
                                <th>MASKAPAI</th>
                                <th>RUTE</th>
                                <th>STD / ETD</th>
                                <th>STA / ETA</th>
                                <th>A/C REG</th>
                                <th>SHEET / FLEET</th>
                                <th>ROTASI HARIAN</th>
                                <th>REMARKS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($searchResult['legs'] as $leg)
                                <tr>
                                    <td>
                                        <strong style="color:var(--cbm-blue);font-size:.92rem;">{{ $leg['full_flight_no'] }}</strong>
                                        @if(! empty($leg['flight_note']))
                                            <span class="mod-badge-neutral" style="margin-left:.35rem;font-size:.68rem;">{{ $leg['flight_note'] }}</span>
                                        @endif
                                    </td>
                                    <td><span class="mod-badge-neutral">{{ $leg['airline_code'] }} &middot; {{ $leg['airline_name'] }}</span></td>
                                    <td><strong>{{ $leg['origin'] }} &rarr; {{ $leg['destination'] }}</strong></td>
                                    <td>
                                        @if(! empty($leg['original_etd']))
                                            <strong style="color:var(--cbm-blue);">{{ $leg['etd'] ?? '-' }}</strong>
                                            <div style="font-size:.66rem;color:var(--cbm-text-muted);text-decoration:line-through;">{{ $leg['original_etd'] }}</div>
                                        @else
                                            {{ $leg['etd'] ?? '-' }}
                                        @endif
                                    </td>
                                    <td>
                                        @if(! empty($leg['original_eta']))
                                            <strong style="color:var(--cbm-blue);">{{ $leg['eta'] ?? '-' }}</strong>
                                            <div style="font-size:.66rem;color:var(--cbm-text-muted);text-decoration:line-through;">{{ $leg['original_eta'] }}</div>
                                        @else
                                            {{ $leg['eta'] ?? '-' }}
                                        @endif
                                    </td>
                                    <td><span class="mod-aircraft-name">{{ $leg['registration'] }}</span></td>
                                    <td style="font-size:.78rem;color:var(--cbm-text-muted);">{{ $leg['sheet_name'] }}</td>
                                    <td style="font-size:.76rem;color:var(--cbm-text-muted);white-space:normal;min-width:14rem;">{{ $leg['rotation_chain'] }}</td>
                                    <td style="font-size:.76rem;color:var(--cbm-text-muted);white-space:normal;min-width:12rem;">{{ $leg['remarks'] ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" style="text-align:center;padding:1.75rem;color:var(--cbm-text-muted);">
                                        Tidak ada flight yang cocok dengan pencarian <strong>"{{ $flightSearch }}"</strong>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Batik Air Long Ground Time (>= 1 jam 30 menit) Connection to LGT --}}
        <div class="mod-card" style="margin-bottom:1.25rem;">
            <div class="mod-card-header" style="flex-wrap:wrap;gap:.75rem;">
                <div>
                    <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                        <h3 class="mod-card-title" style="margin:0;">LGT Batik Air &middot; Ground Time &ge; 1j 30m</h3>
                        @if($selectedScopeLabel !== '')
                            @php
                                $scopeBadgeClass = match ($selectedScope) {
                                    \App\Services\Rotation\RotationLgtSyncService::SCOPE_BATIK_LGT => 'mod-badge-info',
                                    \App\Services\Rotation\RotationLgtSyncService::SCOPE_ALL_AOC => 'mod-badge-lavender',
                                    default => 'mod-badge-neutral',
                                };
                            @endphp
                            <span class="{{ $scopeBadgeClass }}" style="font-size:.68rem;">{{ $selectedScopeLabel }}</span>
                        @endif
                    </div>
                    <p class="mod-card-subtitle">
                        Deteksi otomatis turnaround Batik Air ID minimal 1 jam 30 menit pada tanggal <strong>{{ \Carbon\Carbon::parse($batikLgtDate)->format('d M Y') }}</strong> &middot; {{ count($batikLgtCandidates) }} jadwal terdeteksi
                    </p>
                </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
                    @if(auth()->user()?->canAny(['menu.capacity', 'menu.capacity.rotation', 'menu.production', 'lgt.plan', 'lgt.manage']) && ! \App\Services\Auth\RbacTierService::isViewOnly(auth()->user()))
                        <button type="button" wire:click="syncBatikLgt" wire:loading.attr="disabled" wire:target="syncBatikLgt" class="mod-btn-primary" style="padding:.42rem .9rem;font-size:.78rem;">
                            <span wire:loading.remove wire:target="syncBatikLgt">Sinkron ke LGT</span>
                            <span wire:loading wire:target="syncBatikLgt"><span class="cbm-spinner"></span> Menyinkronkan...</span>
                        </button>
                    @endif
                    @if(auth()->user()?->can('lgt.view'))
                        <a href="{{ route('modules.lgt', ['d' => $batikLgtDate]) }}" wire:navigate class="mod-btn-outline" style="padding:.42rem .85rem;font-size:.78rem;">
                            Buka Modul LGT
                        </a>
                    @endif
                </div>
            </div>

            @if($batikLgtCandidates !== [])
                <div class="mod-table-wrap" style="max-height:20rem;">
                    <table class="mod-table" style="white-space:nowrap;">
                        <thead>
                            <tr>
                                <th>A/C REG</th>
                                <th>STATION</th>
                                <th>INBOUND</th>
                                <th>STA</th>
                                <th>OUTBOUND</th>
                                <th>STD</th>
                                <th>GROUND TIME</th>
                                <th>STATUS LGT</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($batikLgtCandidates as $cand)
                                @php
                                    $candKey = $cand['station'].'|'.$cand['aircraft_registration'].'|'.$cand['sta_time'].'|'.$cand['std_time'];
                                    $statusInfo = $batikLgtStatuses[$candKey] ?? ['status' => 'pending', 'existing_sta' => null, 'existing_std' => null];
                                    $gtHours = intdiv($cand['ground_minutes'], 60);
                                    $gtMins = str_pad((string) ($cand['ground_minutes'] % 60), 2, '0', STR_PAD_LEFT);
                                @endphp
                                <tr wire:key="batik-lgt-{{ md5($candKey) }}">
                                    <td><span class="mod-aircraft-name">{{ $cand['aircraft_registration'] }}</span></td>
                                    <td><strong>{{ $cand['station'] }}</strong></td>
                                    <td>{{ $cand['flight_in'] ?: '-' }}</td>
                                    <td>{{ $cand['sta_time'] }}</td>
                                    <td>{{ $cand['flight_out'] ?: '-' }}</td>
                                    <td>{{ $cand['std_time'] }}</td>
                                    <td><strong style="color:var(--cbm-blue);">{{ $gtHours }}j {{ $gtMins }}m</strong></td>
                                    <td>
                                        @if($statusInfo['status'] === 'synced')
                                            <span class="mod-badge-green" style="font-size:.7rem;">Tersinkron ke LGT</span>
                                        @elseif($statusInfo['status'] === 'draft_revision')
                                            <span class="mod-badge-info" style="font-size:.7rem;">Revisi Draft &middot; Sebelumnya {{ $statusInfo['existing_sta'] }} - {{ $statusInfo['existing_std'] }}</span>
                                        @elseif($statusInfo['status'] === 'protected_revision')
                                            <span class="mod-badge-warning" style="font-size:.7rem;">Revisi Jam &middot; Task Terjaga</span>
                                            <div style="font-size:.68rem;color:var(--cbm-text-muted);margin-top:.15rem;">LGT aktif {{ $statusInfo['existing_sta'] }} - {{ $statusInfo['existing_std'] }}</div>
                                        @else
                                            <span class="mod-badge-neutral" style="font-size:.7rem;">Belum di LGT</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="mod-empty" style="padding:1.5rem 1rem;">
                    <div class="mod-empty-title" style="font-size:.9rem;">Tidak ada turnaround Batik Air &ge; 1j 30m</div>
                    <div class="mod-empty-sub">Rotasi yang dipilih belum memiliki jadwal antar-flight Batik Air ID dengan durasi ground time minimal 90 menit.</div>
                </div>
            @endif
        </div>

        <div class="rot-layout" x-data="{
                current: {{ $selectedRotation?->id ?? $rotations->first()->id }},
                mode: '{{ ($selectedRotation ?? $rotations->first())->html_path ? 'excel' : 'pdf' }}',
                src(id) { return '{{ url('/rotations') }}/' + id + (this.mode === 'pdf' ? '/pdf' : '/view'); },
                pick(id, hasHtml) { this.current = id; if (!hasHtml) { this.mode = 'pdf'; } this.$wire.selectRotation(id); },
                item(id) { return document.querySelector('.rot-item[data-id=\'' + id + '\']'); },
                title() { return this.item(this.current)?.dataset.title || 'Pratinjau'; },
                hasHtml() { return this.item(this.current)?.dataset.html === '1'; },
                fallback() { this.$nextTick(() => { if (!this.item(this.current)) { this.current = Number(document.querySelector('.rot-item')?.dataset.id) || null; } }); }
             }"
             @rotation-deleted.window="fallback()">
            <div>
                <div style="font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--cbm-text-muted);margin:0 0 .5rem .25rem;">
                    Riwayat upload <span class="cbm-tab-count">{{ $total }}</span>
                </div>
                <div class="rot-list">
                    @foreach($rotations as $rotation)
                        <div class="rot-item" data-id="{{ $rotation->id }}" data-title="{{ $rotation->title }}" data-html="{{ $rotation->html_path ? '1' : '0' }}" :class="{ 'active': current === {{ $rotation->id }} }" wire:key="rot-{{ $rotation->id }}"
                             role="button" tabindex="0" @click="pick({{ $rotation->id }}, {{ $rotation->html_path ? 'true' : 'false' }})" @keydown.enter.prevent="pick({{ $rotation->id }}, {{ $rotation->html_path ? 'true' : 'false' }})">
                            <div class="rot-title">{{ $rotation->title }}</div>
                            <div class="rot-meta" style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                                @php
                                    $histScopeClass = match ($rotation->scope ?? '') {
                                        \App\Services\Rotation\RotationLgtSyncService::SCOPE_BATIK_LGT => 'mod-badge-info',
                                        \App\Services\Rotation\RotationLgtSyncService::SCOPE_ALL_AOC => 'mod-badge-lavender',
                                        default => 'mod-badge-neutral',
                                    };
                                @endphp
                                <span class="{{ $histScopeClass }}" style="font-size:.64rem;padding:.08rem .42rem;">{{ $rotation->scope_label ?? 'Rotasi' }}</span>
                                <span>
                                    {{ $rotation->created_at->format('d M Y, H:i') }}
                                    @if($rotation->size_bytes) &middot; {{ number_format($rotation->size_bytes / 1048576, 1) }} MB @endif
                                </span>
                            </div>
                            <div class="rot-actions" @click.stop>
                                <a class="rot-act" href="{{ route('rotations.view', $rotation->id) }}" target="_blank" rel="noopener" title="Buka tampilan identik Excel di tab baru">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                    Buka
                                </a>
                                <a class="rot-act" href="{{ route('rotations.pdf', ['rotation' => $rotation->id, 'download' => 1]) }}" title="Unduh versi PDF Landscape A3">
                                    PDF
                                </a>
                                <a class="rot-act" href="{{ route('rotations.download', $rotation->id) }}" title="Unduh file asli">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                    Asli
                                </a>
                                <button type="button" class="rot-act danger" wire:click="deleteRotation({{ $rotation->id }})" wire:confirm="Hapus file rotasi &quot;{{ $rotation->title }}&quot; secara permanen?" title="Hapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                    @if($total > $rotations->count())
                        <button type="button" class="mod-btn-outline" style="justify-content:center;" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore">
                            <span wire:loading.remove wire:target="loadMore">Muat lebih banyak ({{ $total - $rotations->count() }})</span>
                            <span wire:loading wire:target="loadMore"><span class="cbm-spinner"></span> Memuat...</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="mod-card rot-viewer" wire:ignore.self>
                <div class="rot-viewer-bar">
                    <span style="font-size:.8125rem;font-weight:700;color:var(--cbm-text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" x-text="title()"></span>
                    <div style="display:flex;align-items:center;gap:.4rem;flex-shrink:0;">
                        <div style="display:inline-flex;gap:.15rem;background:var(--cbm-bg-subtle);padding:.15rem;border-radius:.45rem;border:1px solid var(--cbm-card-border);">
                            <button type="button" x-show="hasHtml()" @click="mode = 'excel'" :style="{ background: mode === 'excel' ? '#2563eb' : 'transparent', color: mode === 'excel' ? '#fff' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:.32rem;padding:.2rem .55rem;font-size:.7rem;font-weight:700;cursor:pointer;">Tampilan Excel</button>
                            <button type="button" @click="mode = 'pdf'" :style="{ background: mode === 'pdf' ? '#dc2626' : 'transparent', color: mode === 'pdf' ? '#fff' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:.32rem;padding:.2rem .55rem;font-size:.7rem;font-weight:700;cursor:pointer;">Tampilan PDF</button>
                        </div>
                        <a :href="current ? src(current) : '#'" target="_blank" rel="noopener" class="rot-act" style="flex:none;padding:.3rem .625rem;">Layar penuh</a>
                    </div>
                </div>
                <template x-if="current">
                    <iframe :src="src(current)" :key="current + '-' + mode" title="Pratinjau rotasi"></iframe>
                </template>
            </div>
        </div>
    @else
        <div class="mod-card">
            <div class="mod-empty">
                <div class="mod-empty-title">Belum ada data rotasi pesawat</div>
                <div class="mod-empty-sub">Upload file Excel (.xls atau .xlsx) jadwal Aircraft Rotation di atas.</div>
            </div>
        </div>
    @endif
</div>
