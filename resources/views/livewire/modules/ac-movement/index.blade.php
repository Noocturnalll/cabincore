<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Operations</div>
            <div class="mod-title">AC Movement &amp; RON</div>
            <div class="mod-subtitle">Pergerakan pesawat di terminal dan daftar RON. Data dari Google Sheets.</div>
        </div>
        <div class="mod-actions">
            <button type="button" class="mod-btn-outline" wire:click="refreshData" wire:loading.attr="disabled" wire:target="refreshData">
                <span style="display:inline-flex;align-items:center;gap:.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:1rem;height:1rem;" wire:loading.class="animate-spin" wire:target="refreshData"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                    <span wire:loading.remove wire:target="refreshData">Refresh</span>
                    <span wire:loading wire:target="refreshData">Menyegarkan...</span>
                </span>
            </button>
        </div>
    </div>

    @if($syncSetting->spreadsheet_id)
        @if($freshness['failed'])
            <div class="cbm-flash cbm-flash-error" role="alert" style="margin-bottom:1rem;">
                <strong>Sync terakhir gagal</strong> ({{ $freshness['minutes'] !== null ? $freshness['minutes'].' menit lalu' : 'belum pernah berhasil' }}): {{ $syncSetting->last_message }}
                Data di bawah adalah data terakhir yang berhasil ditarik.
            </div>
        @elseif($freshness['stale'])
            <div class="mod-hint mod-hint-warn" role="alert">
                Data belum diperbarui {{ $freshness['minutes'] !== null ? $freshness['minutes'].' menit' : 'sama sekali' }}. Sync otomatis berjalan tiap 5 menit;
                pastikan scheduler server aktif (<code>php artisan schedule:run</code> tiap menit) atau sinkronkan manual di tab Sinkronisasi.
            </div>
        @endif
    @endif

    {{-- Main tabs --}}
    <div class="cbm-seg" role="tablist" aria-label="Tampilan">
        <button type="button" role="tab" wire:click="setMainTab('table')" class="cbm-seg-btn {{ $mainTab === 'table' ? 'active' : '' }}" aria-selected="{{ $mainTab === 'table' ? 'true' : 'false' }}">Movement Data</button>
        <button type="button" role="tab" wire:click="setMainTab('sync')" class="cbm-seg-btn {{ $mainTab === 'sync' ? 'active' : '' }}" aria-selected="{{ $mainTab === 'sync' ? 'true' : 'false' }}">Sync</button>
    </div>

    @if($mainTab === 'sync')
        {{-- Sync card --}}
        <div class="mod-card mod-card-accent-blue" style="max-width:40rem;margin:0 auto;padding:1.5rem;text-align:center;">
            <div style="width:3rem;height:3rem;border-radius:.75rem;background:rgba(59,130,246,.12);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
                <svg style="width:1.5rem;height:1.5rem;color:var(--cbm-blue);" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
            </div>
            <h3 style="font-size:1rem;font-weight:700;color:var(--cbm-text);margin-bottom:.25rem;">Google Sheets Sync</h3>
            <p style="font-size:.8125rem;color:var(--cbm-text-muted);margin-bottom:1.25rem;line-height:1.5;">
                Tarik data pergerakan pesawat dari sheet Terminal 1, Terminal 2, AC RON, dan AC STBY.
            </p>

            <form wire:submit="syncNow" style="display:flex;flex-direction:column;gap:.5rem;">
                <input type="text" wire:model="sheetUrl" placeholder="https://docs.google.com/spreadsheets/d/..." class="mod-search-input mod-input-plain" style="width:100%;text-align:left;" aria-label="Link Google Sheet">
                @error('sheetUrl') <span style="color:#f87171;font-size:.75rem;font-weight:600;text-align:left;">{{ $message }}</span> @enderror
                <button type="submit" class="mod-btn-primary" style="width:100%;justify-content:center;" wire:loading.attr="disabled" wire:target="syncNow">
                    <span wire:loading.remove wire:target="syncNow">Mulai Sinkronisasi</span>
                    <span wire:loading wire:target="syncNow"><span class="cbm-spinner"></span> Menyinkronkan...</span>
                </button>
            </form>

            @include('livewire.modules.partials.sync-status', [
                'syncSetting' => $syncSetting,
                'hint' => 'Link sheet tersimpan permanen dan auto-sync tiap 5 menit. Ganti link di atas jika sheet berubah.',
            ])
        </div>
    @else
        <div class="mod-card mod-card-accent-blue" wire:poll.60s>
            <div class="cbm-tabs">
                @foreach(['terminal1' => 'Terminal 1', 'terminal2' => 'Terminal 2', 'ron' => 'AC RON', 'standby' => 'AC STBY'] as $key => $label)
                    <button type="button" wire:click="setActiveTab('{{ $key }}')" class="cbm-tab {{ $activeTab === $key ? 'active' : '' }}">
                        {{ $label }} <span class="cbm-tab-count">{{ $counts[$key] }}</span>
                    </button>
                @endforeach
            </div>

            @php
                $shown = match ($activeTab) {
                    'terminal2' => $terminal2,
                    'ron' => $acRon,
                    'standby' => $acStandby,
                    default => $terminal1,
                };
            @endphp

            <div class="mod-toolbar">
                <div class="mod-filters">
                    <div class="mod-field mod-field-search">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="search" placeholder="Cari registrasi, flight, stand..." aria-label="Cari">
                        <button type="button" wire:click="clearSearch" class="mod-clear-btn" aria-label="Hapus pencarian" x-data x-show="$wire.search" x-cloak>&times;</button>
                    </div>
                    @if($activeTab !== 'standby')
                        <select wire:model.live="dateFilter" class="cbm-select-control" aria-label="Filter tanggal">
                            <option value="">Semua Tanggal</option>
                            @foreach($availableDates as $dOpt)
                                <option value="{{ $dOpt }}">{{ \Carbon\Carbon::parse($dOpt)->format('d M Y') }}</option>
                            @endforeach
                        </select>
                        <select wire:model.live="sortMode" class="cbm-select-control" aria-label="Urutan data">
                            <option value="date_desc">Tanggal Terbaru</option>
                            <option value="date_asc">Tanggal Terlama</option>
                            <option value="sheet">Sesuai Urutan Sheet</option>
                        </select>
                    @endif
                    @if($search !== '' || $dateFilter !== '')
                        <button type="button" wire:click="clearFilters" class="mod-btn-outline" style="padding:.38rem .75rem;font-size:.76rem;">Reset</button>
                    @endif
                    <span wire:loading wire:target="search, dateFilter, sortMode, setActiveTab" class="cbm-spinner" aria-label="Memuat"></span>
                </div>
                <div class="mod-meta">
                    <span class="mod-record-count">{{ $shown->count() }}{{ ($search !== '' || $dateFilter !== '') ? ' dari '.$counts[$activeTab] : '' }} data</span>
                    @if($syncSetting->last_synced_at)
                        <span class="mod-record-count" title="Sinkronisasi terakhir">Sync {{ $syncSetting->last_synced_at->diffForHumans() }}</span>
                    @endif
                </div>
            </div>

            <div class="mod-table-wrap">
                @if($activeTab === 'terminal1' || $activeTab === 'terminal2')
                    <table class="mod-table" style="white-space:nowrap;">
                        <thead>
                            <tr>
                                <th>NO</th><th>DATE</th><th>REG</th><th>FLT IN</th><th>STA</th><th>ETA</th>
                                <th>PLAN P/S</th><th>FLT OUT</th><th>STD</th><th>ATD</th><th>NSRDI OPEN</th><th>DESCRIPTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($shown as $row)
                                @php $nsrdis = $openNsrdis->get($row->registration, collect()); @endphp
                                <tr wire:key="mv-{{ $activeTab }}-{{ $row->id }}">
                                    <td>{{ $row->no_seq }}</td>
                                    <td>{{ $row->flight_date?->format('d M Y') }}</td>
                                    <td>
                                        @php
                                            $stretcher = $this->findStretcherMatch($row->registration, $row->flight_no_in, $row->flight_no_out);
                                        @endphp
                                        <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                                            <span class="mod-aircraft-name">{{ $row->registration }}</span>
                                            @if(trim((string) $row->registration) !== '')
                                                <button type="button"
                                                        wire:click="checkLiveRadar({{ \Illuminate\Support\Js::from($row->registration) }})"
                                                        class="mod-radar-btn"
                                                        title="Tampilkan posisi di peta radar">Radar</button>
                                            @endif
                                            @if($stretcher)
                                                <button type="button"
                                                        wire:click="showStretcherDetail({{ $stretcher->id }})"
                                                        class="mod-stretcher-btn {{ strtolower($stretcher->status) }}"
                                                        title="Stretcher terdeteksi ({{ $stretcher->status }})! Klik untuk detail tiket & informasi medis">
                                                    <span class="stretcher-pulse-dot"></span>
                                                    
                                                    <span>{{ $stretcher->status === 'REQUESTED' ? 'Req Stretcher' : ($stretcher->status === 'IN_TRANSIT' ? 'Stretcher Onboard' : 'Stretcher') }}</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $row->flight_no_in }}</td>
                                    <td>{{ $row->sta }}</td>
                                    <td>{{ $row->eta }}</td>
                                    <td>{{ $row->plan_ps }}</td>
                                    <td>{{ $row->flight_no_out }}</td>
                                    <td>{{ $row->std }}</td>
                                    <td>{{ $row->atd }}</td>
                                    <td>
                                        @forelse($nsrdis as $nsrdi)
                                            <span class="mod-badge-open" style="margin:0 .25rem .25rem 0;">{{ $nsrdi->nsrdi_number ?: '-' }}</span>
                                        @empty
                                            <span style="color:var(--cbm-text-muted);">-</span>
                                        @endforelse
                                    </td>
                                    <td style="white-space:normal;min-width:14rem;max-width:26rem;">
                                        @forelse($nsrdis as $nsrdi)
                                            <div style="margin-bottom:.25rem;">{{ $nsrdi->description ?: '-' }}</div>
                                        @empty
                                            <span style="color:var(--cbm-text-muted);">-</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="12">@include('livewire.modules.ac-movement.partials.empty', ['label' => 'data terminal'])</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($activeTab === 'ron')
                    <table class="mod-table" style="white-space:nowrap;">
                        <thead>
                            <tr><th>NO</th><th>DATE</th><th>REG</th><th>EX FLT</th><th>STA/ATA</th><th>STAND</th><th>FLT NO</th><th>ROUTE</th><th>STD</th><th>REMARKS</th></tr>
                        </thead>
                        <tbody>
                            @forelse($shown as $row)
                                <tr wire:key="ron-{{ $row->id }}">
                                    <td>{{ $row->no_seq }}</td>
                                    <td>{{ $row->ron_date?->format('d M Y') }}</td>
                                    <td>
                                        @php
                                            $stretcher = $this->findStretcherMatch($row->reg_flt, $row->ex_flt, $row->flt_no);
                                        @endphp
                                        <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                                            <span class="mod-aircraft-name">{{ $row->reg_flt }}</span>
                                            @if(trim((string) $row->reg_flt) !== '')
                                                <button type="button"
                                                        wire:click="checkLiveRadar({{ \Illuminate\Support\Js::from($row->reg_flt) }})"
                                                        class="mod-radar-btn"
                                                        title="Tampilkan posisi di peta radar">Radar</button>
                                            @endif
                                            @if($stretcher)
                                                <button type="button"
                                                        wire:click="showStretcherDetail({{ $stretcher->id }})"
                                                        class="mod-stretcher-btn {{ strtolower($stretcher->status) }}"
                                                        title="Stretcher terdeteksi ({{ $stretcher->status }})! Klik untuk detail tiket & informasi medis">
                                                    <span class="stretcher-pulse-dot"></span>
                                                    
                                                    <span>{{ $stretcher->status === 'REQUESTED' ? 'Req Stretcher' : ($stretcher->status === 'IN_TRANSIT' ? 'Stretcher Onboard' : 'Stretcher') }}</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $row->ex_flt }}</td>
                                    <td>{{ $row->sta_ata }}</td>
                                    <td>{{ $row->stand }}</td>
                                    <td>{{ $row->flt_no }}</td>
                                    <td>{{ $row->route }}</td>
                                    <td>{{ $row->std }}</td>
                                    <td style="white-space:normal;min-width:12rem;">{{ $row->remarks }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="10">@include('livewire.modules.ac-movement.partials.empty', ['label' => 'AC RON'])</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @else
                    <table class="mod-table" style="white-space:nowrap;">
                        <thead>
                            <tr><th>NO</th><th>AIRLINE</th><th>REG</th><th>STAND</th><th>PLAN RTS</th><th>REMARKS</th></tr>
                        </thead>
                        <tbody>
                            @forelse($shown as $row)
                                <tr wire:key="sb-{{ $row->id }}">
                                    <td>{{ $row->no_seq }}</td>
                                    <td>{{ $row->airline_category }}</td>
                                    <td>
                                        @php
                                            $stretcher = $this->findStretcherMatch($row->reg_flt);
                                        @endphp
                                        <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                                            <span class="mod-aircraft-name">{{ $row->reg_flt }}</span>
                                            @if(trim((string) $row->reg_flt) !== '')
                                                <button type="button"
                                                        wire:click="checkLiveRadar({{ \Illuminate\Support\Js::from($row->reg_flt) }})"
                                                        class="mod-radar-btn"
                                                        title="Tampilkan posisi di peta radar">Radar</button>
                                            @endif
                                            @if($stretcher)
                                                <button type="button"
                                                        wire:click="showStretcherDetail({{ $stretcher->id }})"
                                                        class="mod-stretcher-btn {{ strtolower($stretcher->status) }}"
                                                        title="Stretcher terdeteksi ({{ $stretcher->status }})! Klik untuk detail tiket & informasi medis">
                                                    <span class="stretcher-pulse-dot"></span>
                                                    
                                                    <span>{{ $stretcher->status === 'REQUESTED' ? 'Req Stretcher' : ($stretcher->status === 'IN_TRANSIT' ? 'Stretcher Onboard' : 'Stretcher') }}</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $row->parking }}</td>
                                    <td>{{ $row->plan_rts }}</td>
                                    <td style="white-space:normal;min-width:12rem;">{{ $row->remarks }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6">@include('livewire.modules.ac-movement.partials.empty', ['label' => 'AC STBY'])</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    @endif

    {{-- Modal Detail Stretcher Tracker --}}
    @if($isStretcherModalOpen && $selectedStretcher)
    <div class="cbm-modal-backdrop" style="position:fixed; inset:0; background:rgba(0,0,0,0.6); backdrop-filter:blur(4px); z-index:100; display:flex; align-items:center; justify-content:center; padding:1rem;" wire:keydown.escape="closeStretcherModal">
        <div class="cbm-modal-content" style="background:var(--cbm-card-bg); width:100%; max-width:34rem; border-radius:0.875rem; overflow:hidden; box-shadow:0 1.25rem 1.875rem -0.5rem rgba(0,0,0,0.3); border:1px solid var(--cbm-card-border);">
            <div style="padding:1.15rem 1.5rem; border-bottom:1px solid var(--cbm-card-border); display:flex; justify-content:space-between; align-items:center; background:rgba(139,92,246,0.06);">
                <div style="display:flex; align-items:center; gap:0.5rem;">
                    
                    <div>
                        <h3 style="margin:0; font-weight:700; font-size:1.05rem; color:var(--cbm-text);">Stretcher Request Detail</h3>
                        <div style="font-size:0.75rem; color:var(--cbm-text-muted);">Terdeteksi di AC Movement: <strong>{{ $selectedStretcher->aircraft_registration }}</strong> ({{ $selectedStretcher->flight_number }})</div>
                    </div>
                </div>
                <button type="button" wire:click="closeStretcherModal" style="background:transparent; border:none; color:var(--cbm-text-muted); cursor:pointer; font-size:1.25rem; line-height:1;" aria-label="Tutup">&times;</button>
            </div>

            <div style="padding:1.25rem 1.5rem; display:flex; flex-direction:column; gap:1rem;">
                {{-- Status Banner --}}
                <div style="display:flex; justify-content:space-between; align-items:center; padding:0.65rem 0.9rem; border-radius:0.5rem; 
                    @if($selectedStretcher->status === 'REQUESTED') background:rgba(139,92,246,0.12); border:1px solid rgba(139,92,246,0.3); color:#8b5cf6;
                    @elseif($selectedStretcher->status === 'IN_TRANSIT') background:rgba(59,130,246,0.12); border:1px solid rgba(59,130,246,0.3); color:#3b82f6;
                    @elseif($selectedStretcher->status === 'COMPLETED') background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.3); color:#10b981;
                    @else background:rgba(239,68,68,0.12); border:1px solid rgba(239,68,68,0.3); color:#ef4444; @endif">
                    <div style="display:flex; align-items:center; gap:0.4rem; font-weight:700; font-size:0.82rem;">
                        <span class="stretcher-pulse-dot" style="background:currentColor;"></span>
                        Status Tiket: {{ $selectedStretcher->status === 'REQUESTED' ? 'REQ STRETCHER (Dalam Permintaan)' : ($selectedStretcher->status === 'IN_TRANSIT' ? 'IN TRANSIT (Onboard / Terbang)' : $selectedStretcher->status) }}
                    </div>
                    <span style="font-size:0.75rem; opacity:0.85;">{{ $selectedStretcher->date?->format('d M Y') }}</span>
                </div>

                {{-- Flight & Aircraft Info Grid --}}
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem; font-size:0.82rem;">
                    <div style="background:var(--cbm-input-bg); padding:0.6rem 0.8rem; border-radius:0.5rem; border:1px solid var(--cbm-card-border);">
                        <div style="font-size:0.7rem; color:var(--cbm-text-muted); text-transform:uppercase; font-weight:600;">A/C Registration</div>
                        <div style="font-weight:700; font-size:0.95rem; color:var(--cbm-blue); margin-top:0.15rem;">{{ $selectedStretcher->aircraft_registration }}</div>
                    </div>
                    <div style="background:var(--cbm-input-bg); padding:0.6rem 0.8rem; border-radius:0.5rem; border:1px solid var(--cbm-card-border);">
                        <div style="font-size:0.7rem; color:var(--cbm-text-muted); text-transform:uppercase; font-weight:600;">Nomor Penerbangan</div>
                        <div style="font-weight:700; font-size:0.95rem; color:var(--cbm-text); margin-top:0.15rem;">{{ $selectedStretcher->flight_number }}</div>
                    </div>
                    <div style="background:var(--cbm-input-bg); padding:0.6rem 0.8rem; border-radius:0.5rem; border:1px solid var(--cbm-card-border);">
                        <div style="font-size:0.7rem; color:var(--cbm-text-muted); text-transform:uppercase; font-weight:600;">Rute Penerbangan</div>
                        <div style="font-weight:700; color:var(--cbm-text); margin-top:0.15rem;">
                            {{ $selectedStretcher->origin_station }} &rarr; {{ $selectedStretcher->destination_station }}
                        </div>
                    </div>
                    <div style="background:var(--cbm-input-bg); padding:0.6rem 0.8rem; border-radius:0.5rem; border:1px solid var(--cbm-card-border);">
                        <div style="font-size:0.7rem; color:var(--cbm-text-muted); text-transform:uppercase; font-weight:600;">Nama Pasien / Penumpang</div>
                        <div style="font-weight:700; color:var(--cbm-text); margin-top:0.15rem;">{{ $selectedStretcher->passenger_name }}</div>
                    </div>
                </div>

                {{-- Medical Notes --}}
                <div style="background:rgba(239,68,68,0.06); border:1px solid rgba(239,68,68,0.25); border-left:4px solid #ef4444; border-radius:0.5rem; padding:0.75rem 0.9rem;">
                    <div style="font-size:0.72rem; font-weight:700; color:#ef4444; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem; display:flex; align-items:center; gap:0.35rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:0.875rem;height:0.875rem;"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                        Kondisi / Catatan Medis Khusus
                    </div>
                    <div style="font-size:0.82rem; color:var(--cbm-text); line-height:1.45;">
                        {{ $selectedStretcher->medical_notes ?: 'Tidak ada catatan medis khusus.' }}
                    </div>
                </div>

                {{-- Unit Stretcher Detail --}}
                @if($selectedStretcher->stretcher)
                <div style="background:var(--cbm-input-bg); border:1px solid var(--cbm-card-border); border-radius:0.5rem; padding:0.75rem 0.9rem; font-size:0.8rem;">
                    <div style="font-size:0.7rem; color:var(--cbm-text-muted); font-weight:700; text-transform:uppercase; margin-bottom:0.4rem;">Unit Stretcher Terpasang</div>
                    <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
                        <div>
                            <span style="font-weight:700; color:var(--cbm-text);">{{ $selectedStretcher->stretcher->code }}</span>
                            <span style="color:var(--cbm-text-muted);">({{ $selectedStretcher->stretcher->name }})</span>
                        </div>
                        <div style="display:flex; gap:0.5rem;">
                            <span style="background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); padding:0.1rem 0.4rem; border-radius:0.3rem;">Type: {{ $selectedStretcher->stretcher->aircraft_type ?? 'B737' }}</span>
                            <span style="background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); padding:0.1rem 0.4rem; border-radius:0.3rem;">Kondisi: {{ $selectedStretcher->stretcher->condition ?? 'GOOD' }}</span>
                            <span style="background:rgba(16,185,129,0.1); color:#10b981; border:1px solid rgba(16,185,129,0.25); padding:0.1rem 0.4rem; border-radius:0.3rem;">Posisi: {{ $selectedStretcher->stretcher->current_station }}</span>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Operational PIC & Notes --}}
                <div style="font-size:0.78rem; color:var(--cbm-text-muted); display:flex; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
                    <div>PIC / Teknisi: <strong style="color:var(--cbm-text);">{{ $selectedStretcher->pic_name ?: '-' }}</strong></div>
                    @if($selectedStretcher->pob_unit > 0)
                        <div>POB 10 lbs: <strong style="color:var(--cbm-blue);">{{ $selectedStretcher->pob_unit }} Unit</strong></div>
                    @endif
                    <div>Seat / Posisi: <strong style="color:var(--cbm-text);">{{ $selectedStretcher->notes ?: '-' }}</strong></div>
                </div>
            </div>

            <div style="padding:1rem 1.5rem; border-top:1px solid var(--cbm-card-border); background:var(--cbm-input-bg); display:flex; justify-content:space-between; align-items:center;">
                <a href="{{ route('modules.stretcher.index') }}" class="mod-btn-outline" style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.78rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:0.875rem;height:0.875rem;"><path fill-rule="evenodd" d="M4.25 2A2.25 2.25 0 002 4.25v11.5A2.25 2.25 0 004.25 18h11.5A2.25 2.25 0 0018 15.75V4.25A2.25 2.25 0 0015.75 2H4.25zm4.03 6.28a.75.75 0 00-1.06-1.06L4.97 9.47a.75.75 0 000 1.06l2.25 2.25a.75.75 0 001.06-1.06L7.06 10.5h4.44a2 2 0 012 2v1.25a.75.75 0 001.5 0v-1.25a3.5 3.5 0 00-3.5-3.5H7.06l1.22-1.22z" clip-rule="evenodd" /></svg>
                    Buka Stretcher Tracker
                </a>
                <button type="button" wire:click="closeStretcherModal" class="mod-btn-primary" style="padding:0.45rem 1.15rem; font-size:0.82rem;">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- Stretcher Badge CSS --}}
    {{-- Modal Flight Radar --}}
    @if($isLiveRadarModalOpen && $liveRadarResult)
        @php
            $lr = $liveRadarResult;
            $lrBadge = match ($lr['status'] ?? 'not_found') {
                'airborne' => 'mod-badge-info',
                'on_ground' => 'mod-badge-warning',
                'invalid' => 'mod-badge-red',
                default => 'mod-badge-neutral',
            };
        @endphp
        <div class="cbm-modal-backdrop" style="position:fixed; inset:0; background:rgba(0,0,0,0.6); backdrop-filter:blur(4px); z-index:100; display:flex; align-items:center; justify-content:center; padding:1rem;" wire:keydown.escape="closeLiveRadarModal" wire:click.self="closeLiveRadarModal">
            <div class="cbm-modal-content" style="background:var(--cbm-card-bg); width:100%; max-width:36rem; max-height:90dvh; display:flex; flex-direction:column; border-radius:0.875rem; overflow:hidden; box-shadow:0 1.25rem 1.875rem -0.5rem rgba(0,0,0,0.3); border:1px solid var(--cbm-card-border);">
                <div style="padding:1.05rem 1.35rem; border-bottom:1px solid var(--cbm-card-border); display:flex; justify-content:space-between; align-items:center; gap:.75rem; background:rgba(63,95,224,0.06); flex-shrink:0;">
                    <div style="min-width:0;">
                        <h3 style="margin:0; font-weight:700; font-size:1.02rem; color:var(--cbm-text);">Flight Radar</h3>
                        <div style="font-size:0.76rem; color:var(--cbm-text-muted); margin-top:.12rem;">
                            <strong>{{ $liveRadarReg }}</strong>
                            @if(! empty($lr['aircraft_type'])) &middot; {{ $lr['aircraft_type'] }} @endif
                            @if(! empty($lr['flight_number'])) &middot; <strong style="color:var(--cbm-blue);">{{ $lr['flight_number'] }}</strong> @endif
                        </div>
                    </div>
                    <button type="button" wire:click="closeLiveRadarModal" style="background:transparent; border:none; color:var(--cbm-text-muted); cursor:pointer; font-size:1.35rem; line-height:1; min-width:2rem; min-height:2rem;" aria-label="Tutup">&times;</button>
                </div>
                <div style="padding:1.1rem 1.35rem; display:flex; flex-direction:column; gap:0.8rem; overflow-y:auto; -webkit-overflow-scrolling:touch; min-height:0;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.5rem;">
                        <div style="display:flex; align-items:center; gap:.45rem; flex-wrap:wrap;">
                            <span class="{{ $lrBadge }}" style="font-size:.72rem;">{{ $lr['status_label'] ?? '-' }}</span>
                            @if($lr['lat'] !== null && $lr['lon'] !== null)
                                <span style="font-size:.7rem; color:var(--cbm-text-muted); font-family:ui-monospace,monospace;">{{ number_format($lr['lat'], 3) }}, {{ number_format($lr['lon'], 3) }}</span>
                            @endif
                        </div>
                        <span style="font-size:.7rem; color:var(--cbm-text-muted);">{{ $lr['checked_at'] ?? '-' }}</span>
                    </div>

                    @if($lr['lat'] !== null && $lr['lon'] !== null)
                        @php
                            $miniMapData = \Illuminate\Support\Arr::only($lr, [
                                'lat', 'lon', 'heading_deg', 'status', 'origin_coords', 'destination_coords', 'origin', 'destination', 'registration', 'flight_number',
                            ]);
                        @endphp
                        <div wire:ignore
                             x-data="acmMiniRadarMap()"
                             data-initial="{{ e(json_encode($miniMapData)) }}"
                             style="position:relative; isolation:isolate; z-index:1; width:100%; height:205px; border-radius:0.7rem; overflow:hidden; border:1px solid var(--cbm-card-border); background:var(--cbm-bg-subtle);">
                            <div id="acmMiniRadarCanvas" style="position:relative; width:100%; height:100%; z-index:1;"></div>
                        </div>
                    @endif

                    @if(! empty($lr['origin']) || ! empty($lr['destination']))
                        <div style="border:1px solid var(--cbm-card-border); border-radius:0.68rem; background:var(--cbm-bg-subtle); padding:0.7rem 0.85rem;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:.6rem;">
                                <div>
                                    <div style="font-size:1.15rem; font-weight:800; color:var(--cbm-text); line-height:1.05;">{{ $lr['origin'] ?: '?' }}</div>
                                    <div style="font-size:.66rem; color:var(--cbm-text-muted);">{{ $lr['origin_name'] ?? 'Asal' }}</div>
                                </div>
                                <div style="position:relative; flex:1 1 auto; height:3px; background:var(--cbm-card-border); border-radius:999px;">
                                    <div style="position:absolute; left:0; top:0; bottom:0; width:{{ $lr['route_progress_pct'] ?? 50 }}%; background:var(--cbm-blue,#3F5FE0); border-radius:999px;"></div>
                                    <span style="position:absolute; top:50%; left:{{ $lr['route_progress_pct'] ?? 50 }}%; transform:translate(-50%,-50%); width:1.1rem; height:1.1rem; border-radius:999px; background:var(--cbm-blue,#3F5FE0); color:#fff; display:inline-flex; align-items:center; justify-content:center; font-size:.62rem;">&#9992;</span>
                                </div>
                                <div style="text-align:right;">
                                    <div style="font-size:1.15rem; font-weight:800; color:var(--cbm-text); line-height:1.05;">{{ $lr['destination'] ?: '?' }}</div>
                                    <div style="font-size:.66rem; color:var(--cbm-text-muted);">{{ $lr['destination_name'] ?? 'Tujuan' }}</div>
                                </div>
                            </div>
                            @if($lr['distance_to_dest_km'] !== null || $lr['eta_minutes'] !== null)
                                <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:.35rem; margin-top:.45rem; font-size:.68rem; color:var(--cbm-text-muted);">
                                    <span>{{ $lr['route_progress_pct'] !== null ? 'Progress '.$lr['route_progress_pct'].'%' : 'Rute aktif' }}</span>
                                    <span>
                                        @if($lr['distance_to_dest_km'] !== null) Sisa {{ number_format($lr['distance_to_dest_km'], 0) }} km @endif
                                        @if($lr['eta_minutes'] !== null) &middot; Est. {{ $lr['eta_minutes'] }} mnt @endif
                                    </span>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if(in_array($lr['status'] ?? '', ['airborne', 'on_ground'], true))
                        <div class="acm-radar-grid" style="font-size:0.82rem;">
                            <div style="background:var(--cbm-bg-subtle); padding:0.55rem 0.78rem; border-radius:0.55rem; border:1px solid var(--cbm-card-border);">
                                <div style="font-size:0.64rem; color:var(--cbm-text-muted); text-transform:uppercase; font-weight:700;">Lokasi Terdekat</div>
                                <div style="font-weight:700; color:var(--cbm-text); margin-top:0.15rem;">
                                    @if(! empty($lr['nearest_airport']))
                                        {{ $lr['nearest_airport']['code'] }} ({{ $lr['nearest_airport']['distance_km'] }} km)
                                    @else
                                        -
                                    @endif
                                </div>
                                <div style="font-size:.68rem; color:var(--cbm-text-muted);">{{ $lr['nearest_airport']['name'] ?? '' }}</div>
                            </div>
                            <div style="background:var(--cbm-bg-subtle); padding:0.55rem 0.78rem; border-radius:0.55rem; border:1px solid var(--cbm-card-border);">
                                <div style="font-size:0.64rem; color:var(--cbm-text-muted); text-transform:uppercase; font-weight:700;">Ketinggian</div>
                                <div style="font-weight:700; color:var(--cbm-text); margin-top:0.15rem;">
                                    @if(($lr['status'] ?? '') === 'on_ground')
                                        Di Darat
                                    @elseif($lr['altitude_ft'] !== null)
                                        {{ number_format($lr['altitude_ft']) }} ft @if(! empty($lr['flight_level'])) ({{ $lr['flight_level'] }}) @endif
                                    @else
                                        -
                                    @endif
                                </div>
                                <div style="font-size:.68rem; color:var(--cbm-text-muted);">{{ $lr['vertical_trend'] ?? 'Posisi aktual' }}</div>
                            </div>
                            <div style="background:var(--cbm-bg-subtle); padding:0.55rem 0.78rem; border-radius:0.55rem; border:1px solid var(--cbm-card-border);">
                                <div style="font-size:0.64rem; color:var(--cbm-text-muted); text-transform:uppercase; font-weight:700;">Kecepatan</div>
                                <div style="font-weight:700; color:var(--cbm-text); margin-top:0.15rem;">{{ $lr['ground_speed_kt'] !== null ? $lr['ground_speed_kt'].' kt' : '-' }}</div>
                                <div style="font-size:.68rem; color:var(--cbm-text-muted);">{{ $lr['ground_speed_kmh'] !== null ? $lr['ground_speed_kmh'].' km/jam' : '' }}</div>
                            </div>
                            <div style="background:var(--cbm-bg-subtle); padding:0.55rem 0.78rem; border-radius:0.55rem; border:1px solid var(--cbm-card-border);">
                                <div style="font-size:0.64rem; color:var(--cbm-text-muted); text-transform:uppercase; font-weight:700;">Arah &amp; Squawk</div>
                                <div style="font-weight:700; color:var(--cbm-text); margin-top:0.15rem;">{{ $lr['heading_deg'] !== null ? $lr['heading_deg'].'° '.($lr['heading_compass'] ?? '') : '-' }}</div>
                                <div style="font-size:.68rem; color:var(--cbm-text-muted);">Squawk {{ $lr['squawk'] ?? '-' }}</div>
                            </div>
                        </div>
                    @endif

                    <div style="font-size:0.78rem; color:var(--cbm-text-muted); line-height:1.45;">
                        {{ $lr['message'] ?? '' }}
                    </div>

                    <div class="acm-radar-footer">
                        <div class="acm-radar-footer-actions">
                            <button type="button" wire:click="checkLiveRadar({{ \Illuminate\Support\Js::from($liveRadarReg) }}, true)" wire:loading.attr="disabled" wire:target="checkLiveRadar" class="mod-btn-primary" style="padding:.36rem .8rem; font-size:.76rem;">Refresh</button>
                            @if(! empty($lr['map_url']))
                                <a href="{{ $lr['map_url'] }}" target="_blank" rel="noopener noreferrer" class="mod-btn-outline" style="padding:.36rem .8rem; font-size:.76rem;">Buka Peta Penuh</a>
                            @endif
                        </div>
                        <button type="button" wire:click="closeLiveRadarModal" class="mod-btn-outline acm-radar-close-btn" style="padding:.36rem .8rem; font-size:.76rem;">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script>
        if (!window.ensureCbmLeaflet) {
            window._cbmLeafletQueue = [];
            window._cbmLeafletLoading = false;
            window.ensureCbmLeaflet = function(cb) {
                const cssEl = document.getElementById('cbm-leaflet-css');
                const cssReady = !!(cssEl && cssEl.sheet);
                const jsReady = !!(window.L && typeof window.L.map === 'function');
                if (cssReady && jsReady) { cb(window.L); return; }
                window._cbmLeafletQueue.push(cb);
                if (window._cbmLeafletLoading) return;
                window._cbmLeafletLoading = true;

                let waitCss = !cssReady;
                let waitJs = !jsReady;
                const finish = () => {
                    if (waitCss || waitJs) return;
                    if (!(window.L && typeof window.L.map === 'function')) return;
                    window._cbmLeafletLoading = false;
                    const q = window._cbmLeafletQueue.splice(0);
                    q.forEach((fn) => fn(window.L));
                };

                if (waitCss) {
                    const link = cssEl || document.createElement('link');
                    if (!cssEl) {
                        link.id = 'cbm-leaflet-css';
                        link.rel = 'stylesheet';
                        link.href = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css';
                    }
                    const onCssDone = () => { waitCss = false; finish(); };
                    link.addEventListener('load', onCssDone, { once: true });
                    link.addEventListener('error', onCssDone, { once: true });
                    if (!cssEl) document.head.appendChild(link);
                }

                if (waitJs) {
                    const existingJs = document.getElementById('cbm-leaflet-js');
                    const script = existingJs || document.createElement('script');
                    if (!existingJs) {
                        script.id = 'cbm-leaflet-js';
                        script.src = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js';
                        script.async = true;
                    }
                    const onJsDone = () => { waitJs = false; finish(); };
                    script.addEventListener('load', onJsDone, { once: true });
                    script.addEventListener('error', () => {
                        window._cbmLeafletLoading = false;
                        window._cbmLeafletQueue = [];
                    }, { once: true });
                    if (!existingJs) document.head.appendChild(script);
                }

                finish();
            };
        }
        if (!window.acmMiniRadarMap) {
            window.acmMiniRadarMap = function() {
                const state = {
                    map: null,
                    layer: null,
                    tileLayer: null,
                    refLayer: null,
                    resizeObserver: null,
                    eventHandler: null,
                    data: null,
                };

                const render = (L) => {
                    const el = document.getElementById('acmMiniRadarCanvas');
                    if (!el || !state.data || state.data.lat == null || state.data.lon == null) return;
                    const isLight = document.documentElement.classList.contains('cbm-light');
                    const tileUrl = isLight
                        ? 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}'
                        : 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}';

                    if (!state.map) {
                        if (el._leaflet_id) {
                            delete el._leaflet_id;
                            el.innerHTML = '';
                        }
                        state.map = L.map(el, { zoomControl: true, attributionControl: false }).setView([state.data.lat, state.data.lon], 7);
                        state.tileLayer = L.tileLayer(tileUrl, { maxZoom: 16 }).addTo(state.map);
                        state.layer = L.layerGroup().addTo(state.map);
                        if (typeof ResizeObserver === 'function') {
                            state.resizeObserver = new ResizeObserver(() => {
                                if (state.map) state.map.invalidateSize({ animate: false });
                            });
                            state.resizeObserver.observe(el);
                        }
                    } else if (state.tileLayer) {
                        state.tileLayer.setUrl(tileUrl);
                        state.layer.clearLayers();
                    }

                    if (isLight) {
                        if (state.refLayer && state.map.hasLayer(state.refLayer)) {
                            state.map.removeLayer(state.refLayer);
                        }
                    } else {
                        if (!state.refLayer) {
                            state.refLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}', { maxZoom: 16 });
                        }
                        if (!state.map.hasLayer(state.refLayer)) {
                            state.refLayer.addTo(state.map);
                        }
                    }

                    const pt = [state.data.lat, state.data.lon];
                    const bounds = [pt];
                    if (state.data.origin_coords) {
                        const oPt = [state.data.origin_coords.lat, state.data.origin_coords.lon];
                        bounds.push(oPt);
                        L.polyline([oPt, pt], { color: '#3F5FE0', weight: 2.5 }).addTo(state.layer);
                        L.circleMarker(oPt, { radius: 4.5, color: '#10B981', fillColor: '#10B981', fillOpacity: 1 }).addTo(state.layer);
                    }
                    if (state.data.destination_coords) {
                        const dPt = [state.data.destination_coords.lat, state.data.destination_coords.lon];
                        bounds.push(dPt);
                        L.polyline([pt, dPt], { color: '#94A3B8', weight: 2, dashArray: '5, 5' }).addTo(state.layer);
                        L.circleMarker(dPt, { radius: 4.5, color: '#F59E0B', fillColor: '#F59E0B', fillOpacity: 1 }).addTo(state.layer);
                    }
                    const color = state.data.status === 'on_ground' ? '#f59e0b' : '#D2FC59';
                    const rot = Number(state.data.heading_deg || 0);
                    const icon = L.divIcon({
                        className: 'cbm-plane-icon',
                        html: '<svg viewBox="0 0 24 24" width="28" height="28" style="transform:rotate(' + rot + 'deg);filter:drop-shadow(0 2px 6px rgba(0,0,0,.5));" fill="' + color + '" stroke="#17161B" stroke-width="1.2"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 00-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>',
                        iconSize: [28, 28],
                        iconAnchor: [14, 14]
                    });
                    L.marker(pt, { icon }).addTo(state.layer);

                    setTimeout(() => {
                        if (!state.map) return;
                        state.map.invalidateSize({ animate: false });
                        if (bounds.length >= 2) {
                            state.map.fitBounds(bounds, { padding: [26, 26], maxZoom: 9 });
                        } else {
                            state.map.setView(pt, 9);
                        }
                    }, 160);
                };

                return {
                    init() {
                        try { state.data = JSON.parse(this.$el.dataset.initial || 'null'); } catch (e) { state.data = null; }
                        state.eventHandler = (e) => {
                            state.data = e.detail && e.detail.payload ? e.detail.payload : (e.detail || null);
                            window.ensureCbmLeaflet((L) => render(L));
                        };
                        window.addEventListener('acm-radar-updated', state.eventHandler);
                        window.ensureCbmLeaflet((L) => {
                            this.$nextTick(() => render(L));
                        });
                    },
                    destroy() {
                        if (state.eventHandler) {
                            window.removeEventListener('acm-radar-updated', state.eventHandler);
                            state.eventHandler = null;
                        }
                        if (state.resizeObserver) {
                            state.resizeObserver.disconnect();
                            state.resizeObserver = null;
                        }
                        if (state.map) {
                            state.map.remove();
                            state.map = null;
                        }
                    }
                };
            };
        }
    </script>

    <style>
        .mod-radar-btn {
            display: inline-flex;
            align-items: center;
            padding: 0.14rem 0.44rem;
            border-radius: 0.4rem;
            font-size: 0.64rem;
            font-weight: 700;
            border: 1px solid var(--cbm-card-border);
            background: var(--cbm-card-bg);
            color: var(--cbm-blue, #3F5FE0);
            cursor: pointer;
            font-family: inherit;
            touch-action: manipulation;
        }
        .cbm-plane-icon {
            background: transparent !important;
            border: 0 !important;
        }
        .leaflet-container .leaflet-tile {
            max-width: none !important;
            max-height: none !important;
        }
        .mod-radar-btn:hover {
            background: var(--cbm-nav-hover);
            border-color: var(--cbm-blue, #3F5FE0);
        }
        .acm-radar-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.65rem;
        }
        .acm-radar-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
            padding-top: 0.6rem;
            border-top: 1px solid var(--cbm-card-border);
        }
        .acm-radar-footer-actions {
            display: flex;
            gap: 0.45rem;
            flex-wrap: wrap;
        }
        @media (max-width: 768px) {
            .mod-radar-btn {
                padding: 0.28rem 0.56rem;
                font-size: 0.7rem;
            }
        }
        @media (max-width: 480px) {
            .acm-radar-grid {
                grid-template-columns: 1fr;
            }
            .acm-radar-footer {
                flex-direction: column;
                align-items: stretch;
            }
            .acm-radar-footer-actions {
                width: 100%;
                flex-direction: column;
            }
            .acm-radar-footer-actions > button,
            .acm-radar-footer-actions > a,
            .acm-radar-close-btn {
                width: 100%;
                justify-content: center;
                min-height: 2.35rem;
            }
        }
        .mod-stretcher-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.2rem 0.55rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            cursor: pointer;
            line-height: 1;
            border: 1px solid transparent;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            white-space: nowrap;
            text-decoration: none;
        }
        .mod-stretcher-btn.requested {
            background: rgba(139, 92, 246, 0.16);
            color: #a78bfa;
            border-color: rgba(139, 92, 246, 0.4);
            box-shadow: 0 0 10px rgba(139, 92, 246, 0.25);
        }
        .mod-stretcher-btn.requested:hover {
            background: rgba(139, 92, 246, 0.3);
            border-color: #8b5cf6;
            color: #c4b5fd;
            transform: translateY(-1px);
        }
        .cbm-light .mod-stretcher-btn.requested {
            background: rgba(124, 58, 237, 0.12);
            color: #6d28d9;
            border-color: rgba(124, 58, 237, 0.4);
        }
        .mod-stretcher-btn.in_transit {
            background: rgba(59, 130, 246, 0.16);
            color: #60a5fa;
            border-color: rgba(59, 130, 246, 0.4);
        }
        .mod-stretcher-btn.in_transit:hover {
            background: rgba(59, 130, 246, 0.3);
            transform: translateY(-1px);
        }
        .cbm-light .mod-stretcher-btn.in_transit {
            background: rgba(37, 99, 235, 0.12);
            color: #1d4ed8;
            border-color: rgba(37, 99, 235, 0.4);
        }
        .mod-stretcher-btn.completed {
            background: rgba(16, 185, 129, 0.14);
            color: #34d399;
            border-color: rgba(16, 185, 129, 0.35);
        }
        .cbm-light .mod-stretcher-btn.completed {
            background: rgba(5, 150, 105, 0.12);
            color: #047857;
            border-color: rgba(5, 150, 105, 0.35);
        }
        .stretcher-pulse-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            animation: cbm-pulse 1.8s ease-in-out infinite;
        }
    </style>
</div>
