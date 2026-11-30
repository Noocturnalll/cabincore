<div>
    <x-master.page-header
        title="Compliance & KPI Settings"
        subtitle="Atur station dan shift wajib lapor Briefing/5R serta definisi kategori, indikator, dan target KPI Scorecard."
        accent="blue"
        eyebrow="Master Data"
        :create-label="$canManage ? ($activeTab === 'compliance' ? 'Tambah Station Compliance' : 'Tambah Indikator KPI') : null"
    />

    <x-flash />

    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem; margin-bottom:1rem;">
        <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
            <button type="button" wire:click="setTab('compliance')" class="mod-action-btn" style="{{ $activeTab === 'compliance' ? 'background:var(--cbm-blue,#3b82f6);color:#fff;border-color:var(--cbm-blue,#3b82f6);font-weight:700;' : '' }}">
                Station &amp; Shift Compliance ({{ $complianceRows->count() }})
            </button>
            <button type="button" wire:click="setTab('kpi')" class="mod-action-btn" style="{{ $activeTab === 'kpi' ? 'background:var(--cbm-blue,#3b82f6);color:#fff;border-color:var(--cbm-blue,#3b82f6);font-weight:700;' : '' }}">
                Definisi KPI Scorecard ({{ $kpiRows->count() }})
            </button>
        </div>
        <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
            <a href="{{ route('master.data', 'shift') }}" wire:navigate class="mod-action-btn">Shift &amp; Jam Efektif &rarr;</a>
            <a href="{{ route('master.hub') }}" wire:navigate class="mod-action-btn">&larr; Pusat Master</a>
        </div>
    </div>

    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.250ms="search" class="mod-search-input" type="search" placeholder="{{ $activeTab === 'compliance' ? 'Cari kode station...' : 'Cari kategori atau nama KPI...' }}" aria-label="Cari">
                </div>
            </div>
            <div class="mod-meta"><span class="mod-record-count">{{ $activeTab === 'compliance' ? $complianceRows->count().' station' : $kpiRows->count().' indikator KPI' }}</span></div>
        </div>

        @if($activeTab === 'compliance')
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>STATION</th>
                            <th>SHIFT WAJIB LAPOR</th>
                            <th>MULAI BERLAKU</th>
                            <th>STATUS</th>
                            @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($complianceRows as $row)
                            <tr wire:key="comp-{{ $row->id }}" style="{{ $row->is_active ? '' : 'opacity:.55;' }}">
                                <td><div class="mod-aircraft-name">{{ $row->station_code }}</div></td>
                                <td>
                                    <div style="display:flex; gap:.35rem; flex-wrap:wrap;">
                                        @foreach((array) ($row->shifts ?? []) as $sh)
                                            <span class="mod-badge-info">{{ $sh }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>{{ $row->since_date?->format('d M Y') ?? '-' }}</td>
                                <td>
                                    @if($row->is_active)
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Aktif</span>
                                    @else
                                        <span class="mod-badge-inactive">Nonaktif</span>
                                    @endif
                                </td>
                                @if($canManage)
                                    <td style="text-align:right;">
                                        <div style="display:flex;justify-content:flex-end;gap:.45rem;">
                                            <button type="button" wire:click="editCompliance({{ $row->id }})" class="mod-action-btn">Edit</button>
                                            <button type="button" wire:click="toggleCompliance({{ $row->id }})" class="mod-action-btn">{{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            <button type="button" wire:click="deleteCompliance({{ $row->id }})" wire:confirm="Hapus station {{ $row->station_code }} dari jadwal compliance?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManage ? 5 : 4 }}"><div class="mod-empty"><div class="mod-empty-title">Belum ada station compliance</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>KATEGORI</th>
                            <th>INDIKATOR KPI</th>
                            <th>PERIODE</th>
                            <th>SATUAN</th>
                            <th>TARGET</th>
                            <th>SUMBER</th>
                            <th>STATUS</th>
                            @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kpiRows as $row)
                            <tr wire:key="kpi-{{ $row->id }}" style="{{ $row->is_active ? '' : 'opacity:.55;' }}">
                                <td style="font-size:.82rem; font-weight:600;">{{ $row->category_label }}</td>
                                <td>
                                    <div style="font-weight:600;">{{ $row->name }}</div>
                                    <div style="font-size:.72rem; color:var(--cbm-text-muted);">{{ $row->kpi_key }}</div>
                                </td>
                                <td><span class="mod-badge-neutral">{{ $row->cadence === 'quarter' ? 'Kuartalan' : ($row->cadence === 'year' ? 'Tahunan' : 'Bulanan') }}</span></td>
                                <td>{{ $row->unit === 'percent' ? '%' : ($row->unit === 'score' ? 'Skor' : 'Jumlah') }}</td>
                                <td><strong>{{ rtrim(rtrim(number_format($row->target, 2, '.', ''), '0'), '.') }}{{ $row->unit === 'percent' ? '%' : '' }}</strong></td>
                                <td style="font-size:.78rem; color:var(--cbm-text-muted);">{{ $row->source === 'manual' ? 'Input Manual' : 'Otomatis ('.$row->source.')' }}</td>
                                <td>
                                    @if($row->is_active)
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Aktif</span>
                                    @else
                                        <span class="mod-badge-inactive">Nonaktif</span>
                                    @endif
                                </td>
                                @if($canManage)
                                    <td style="text-align:right;">
                                        <div style="display:flex;justify-content:flex-end;gap:.45rem;">
                                            <button type="button" wire:click="editKpi({{ $row->id }})" class="mod-action-btn">Edit</button>
                                            <button type="button" wire:click="toggleKpi({{ $row->id }})" class="mod-action-btn">{{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            <button type="button" wire:click="deleteKpi({{ $row->id }})" wire:confirm="Hapus indikator KPI ini?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManage ? 8 : 7 }}"><div class="mod-empty"><div class="mod-empty-title">Belum ada indikator KPI</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Modal Compliance --}}
    <x-master.modal :show="$isCompOpen" :title="$compId ? 'Edit Station Compliance' : 'Tambah Station Compliance'" subtitle="Tentukan station dan shift yang wajib setor bukti Briefing, Attendant List, dan 5R." submit="saveCompliance" max-width="28rem">
        <div class="cbm-form-group">
            <label class="cbm-form-label" for="cmp-sta">Kode Station *</label>
            <input id="cmp-sta" type="text" wire:model="station_code" class="cbm-form-input" maxlength="10" placeholder="CGK" list="cmp-airports" style="text-transform:uppercase;">
            <datalist id="cmp-airports">
                @foreach($airports as $ap)<option value="{{ $ap->kode }}">{{ $ap->nama }}</option>@endforeach
            </datalist>
            @error('station_code') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="cbm-form-group">
            <label class="cbm-form-label">Shift Wajib Lapor *</label>
            <div style="display:flex; gap:1rem; flex-wrap:wrap; padding:.35rem 0;">
                @foreach($shiftOptions as $sh)
                    <label style="display:flex;align-items:center;gap:.4rem;font-size:.86rem;">
                        <input type="checkbox" wire:model="selected_shifts" value="{{ $sh }}"> {{ $sh }}
                    </label>
                @endforeach
            </div>
            @error('selected_shifts') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>
        <div style="display:grid; grid-template-columns: 2fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="cmp-since">Mulai Berlaku *</label>
                <input id="cmp-since" type="date" wire:model="since_date" class="cbm-form-input">
                @error('since_date') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="cmp-sort">Urutan</label>
                <input id="cmp-sort" type="number" wire:model="comp_sort_order" class="cbm-form-input" min="0">
            </div>
        </div>
        <label style="display:flex;align-items:center;gap:.45rem;font-size:.85rem;">
            <input type="checkbox" wire:model="comp_active"> Aktif
        </label>
    </x-master.modal>

    {{-- Modal KPI --}}
    <x-master.modal :show="$isKpiOpen" :title="$kpiId ? 'Edit Indikator KPI' : 'Tambah Indikator KPI'" subtitle="Perubahan langsung tampil di KPI Scorecard dan Laporan Bulanan." submit="saveKpi" max-width="34rem">
        <div style="display:grid; grid-template-columns: 1fr 2fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="kpi-key">Kode KPI *</label>
                <input id="kpi-key" type="text" wire:model="kpi_key" class="cbm-form-input" placeholder="dispatch_reliability">
                @error('kpi_key') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="kpi-name">Nama Indikator KPI *</label>
                <input id="kpi-name" type="text" wire:model="kpi_name" class="cbm-form-input" placeholder="Dispatch Reliability">
                @error('kpi_name') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        <div style="display:grid; grid-template-columns: 1fr 2fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="kpi-cat-key">Kode Kategori *</label>
                <input id="kpi-cat-key" type="text" wire:model="category_key" class="cbm-form-input" placeholder="operational_reliability">
                @error('category_key') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="kpi-cat-label">Nama Kategori KPI *</label>
                <input id="kpi-cat-label" type="text" wire:model="category_label" class="cbm-form-input" placeholder="Operational Reliability & Control">
                @error('category_label') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="kpi-cadence">Periode *</label>
                <div class="cbm-select-wrap">
                    <select id="kpi-cadence" wire:model="cadence" class="cbm-form-select">
                        <option value="month">Bulanan</option>
                        <option value="quarter">Kuartalan</option>
                        <option value="year">Tahunan</option>
                    </select>
                </div>
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="kpi-unit">Satuan *</label>
                <div class="cbm-select-wrap">
                    <select id="kpi-unit" wire:model="unit" class="cbm-form-select">
                        <option value="percent">Persentase (%)</option>
                        <option value="count">Jumlah (Angka)</option>
                        <option value="score">Skor</option>
                    </select>
                </div>
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="kpi-target">Target *</label>
                <input id="kpi-target" type="number" step="any" wire:model="target" class="cbm-form-input">
                @error('target') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="kpi-annual">Target Tahunan (Opsional)</label>
                <input id="kpi-annual" type="number" step="any" wire:model="annual_target" class="cbm-form-input">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="kpi-src">Sumber Data</label>
                <input id="kpi-src" type="text" wire:model="source" class="cbm-form-input" placeholder="manual">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="kpi-sort">Urutan</label>
                <input id="kpi-sort" type="number" wire:model="kpi_sort_order" class="cbm-form-input" min="0">
            </div>
        </div>
        <label style="display:flex;align-items:center;gap:.45rem;font-size:.85rem;">
            <input type="checkbox" wire:model="kpi_active"> Aktif
        </label>
    </x-master.modal>
</div>
