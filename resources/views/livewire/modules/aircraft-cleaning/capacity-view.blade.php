<div>
    {{-- Ringkasan KPI Kapasitas --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        {{-- Card 1: Total Deep Cleaning (Hero Blue Card #3F5FE0) --}}
        <div class="mod-card" style="padding: 1.15rem; background: var(--cbm-blue-card, #3F5FE0); border-color: rgba(91, 127, 255, 0.45); color: #F5F5F7;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem;">
                <div>
                    <div style="font-size: 0.72rem; font-weight: 700; color: rgba(245, 245, 247, 0.85); text-transform: uppercase; letter-spacing: 0.05em;">
                        Deep Cleaning (DC Total)
                    </div>
                    <div style="font-size: 1.7rem; font-weight: 800; color: #F5F5F7; margin-top: 0.3rem; font-variant-numeric: tabular-nums;">
                        {{ $summary['dc_actual'] }} <span style="font-size: 0.9rem; font-weight: 600; color: rgba(245, 245, 247, 0.75);">/ {{ $summary['dc_target'] }} A/C</span>
                    </div>
                </div>
                <span style="background: rgba(255, 255, 255, 0.2); color: #FFFFFF; font-weight: 800; font-size: 0.78rem; padding: 0.22rem 0.55rem; border-radius: 999px; font-variant-numeric: tabular-nums;">
                    {{ $summary['dc_pct'] ?? 0 }}%
                </span>
            </div>
            <div style="font-size: 0.72rem; color: rgba(245, 245, 247, 0.78); margin-top: 0.45rem;">
                Gabungan target DCI &amp; DCE seluruh station RON.
            </div>
        </div>

        {{-- Card 2: DCI Interior --}}
        <div class="mod-card" style="padding: 1.15rem;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem;">
                <div>
                    <div style="font-size: 0.72rem; font-weight: 700; color: var(--cbm-status-success-text, #7BEBB8); text-transform: uppercase; letter-spacing: 0.05em;">
                        DCI (Interior)
                    </div>
                    <div style="font-size: 1.7rem; font-weight: 800; color: var(--cbm-text, #F5F5F7); margin-top: 0.3rem; font-variant-numeric: tabular-nums;">
                        {{ $summary['dci_actual'] }} <span style="font-size: 0.9rem; font-weight: 600; color: var(--cbm-text-muted, #A09FAB);">/ {{ $summary['dci_target'] }} A/C</span>
                    </div>
                </div>
                <span class="mod-badge-closed" style="font-size: 0.7rem;">Interior</span>
            </div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted, #A09FAB); margin-top: 0.45rem;">
                Target deep cleaning kabin, kursi, karpet &amp; lavatory.
            </div>
        </div>

        {{-- Card 3: DCE Exterior (Dark Lavender Surface #2E2D4D) --}}
        <div class="mod-card mod-card-lavender" style="padding: 1.15rem;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem;">
                <div>
                    <div style="font-size: 0.72rem; font-weight: 700; color: var(--cbm-lavender-text, #DAD9FB); text-transform: uppercase; letter-spacing: 0.05em;">
                        DCE (Exterior)
                    </div>
                    <div style="font-size: 1.7rem; font-weight: 800; color: var(--cbm-text, #F5F5F7); margin-top: 0.3rem; font-variant-numeric: tabular-nums;">
                        {{ $summary['dce_actual'] }} <span style="font-size: 0.9rem; font-weight: 600; color: var(--cbm-lavender-text, #DAD9FB); opacity: 0.75;">/ {{ $summary['dce_target'] }} A/C</span>
                    </div>
                </div>
                <span class="mod-badge-lavender" style="font-size: 0.7rem;">Exterior</span>
            </div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted, #A09FAB); margin-top: 0.45rem;">
                Target pencucian bodi pesawat, sayap &amp; landing gear.
            </div>
        </div>

        {{-- Card 4: General Cleaning (GC) --}}
        <div class="mod-card" style="padding: 1.15rem;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem;">
                <div>
                    <div style="font-size: 0.72rem; font-weight: 700; color: var(--cbm-status-warning-text, #FFD08A); text-transform: uppercase; letter-spacing: 0.05em;">
                        General Cleaning (GC)
                    </div>
                    <div style="font-size: 1.7rem; font-weight: 800; color: var(--cbm-text, #F5F5F7); margin-top: 0.3rem; font-variant-numeric: tabular-nums;">
                        {{ $summary['gc_actual'] }} <span style="font-size: 0.9rem; font-weight: 600; color: var(--cbm-text-muted, #A09FAB);">/ {{ $summary['gc_target'] }} A/C</span>
                    </div>
                </div>
                <span class="mod-badge-progress" style="font-size: 0.75rem; font-variant-numeric: tabular-nums;">
                    {{ $summary['gc_target'] > 0 ? round(($summary['gc_actual'] / $summary['gc_target']) * 100, 1) : 0 }}%
                </span>
            </div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted, #A09FAB); margin-top: 0.45rem;">
                Kuota rutin harian pembersihan malam RON.
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="mod-card" style="padding: 0.9rem 1.25rem; margin-bottom: 1.25rem; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem;">
        <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.4rem;">
                <label style="font-size: 0.78rem; font-weight: 700; color: var(--cbm-text-muted, #A09FAB);">Tanggal:</label>
                <input type="date" wire:model.live="date" class="cbm-input-control" style="font-weight: 700; font-variant-numeric: tabular-nums;">
            </div>
            <div style="display: flex; align-items: center; gap: 0.35rem;">
                <button type="button" wire:click="$set('date', '{{ now()->toDateString() }}')" class="{{ $date === now()->toDateString() ? 'mod-btn-primary' : 'mod-btn-outline' }}" style="padding: 0.35rem 0.75rem; font-size: 0.76rem;">
                    Hari Ini
                </button>
                <button type="button" wire:click="$set('date', '{{ now()->subDay()->toDateString() }}')" class="{{ $date === now()->subDay()->toDateString() ? 'mod-btn-primary' : 'mod-btn-outline' }}" style="padding: 0.35rem 0.75rem; font-size: 0.76rem;">
                    Kemarin
                </button>
            </div>
            <div>
                <select wire:model.live="stationFilter" class="cbm-select-control">
                    <option value="">Semua Station RON</option>
                    @foreach($allStations as $sta)
                        <option value="{{ $sta }}">{{ $sta }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="font-size: 0.76rem; color: var(--cbm-text-muted, #A09FAB);">
            Acuan: <strong>AIEC Report 2026 (CAPABILITY AIEC)</strong>
        </div>
    </div>

    {{-- Gambar 3: DCIE REPORT <TANGGAL> (Tampilan Meeting AIEC) --}}
    @include('livewire.modules.partials.dcie-report-table', ['dcie' => $dcieReport, 'allowRemarkEdit' => true])

    {{-- Modal Edit Remarks Harian DCIE --}}
    <x-master.modal :show="$showDcieRemarkModal" title="Edit Remarks DCIE ({{ $dcieRemarkStation }})" subtitle="Kosongkan untuk kembali memakai keterangan otomatis." submit="saveDcieRemark" close="closeDcieRemarkModal" max-width="28rem">
        <div class="cbm-form-group" style="margin-bottom:0;">
            <label class="cbm-form-label" for="aiec-dcie-rem">Remarks {{ $dcieRemarkStation }} ({{ $date }})</label>
            <input id="aiec-dcie-rem" type="text" wire:model="dcieRemarkText" class="cbm-form-input" placeholder="Contoh: NOT ACHIEVED, A/C OPEN DCE NILL RON RC">
            @error('dcieRemarkText') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>
    </x-master.modal>

    {{-- Tabel Kapasitas Harian Station RON --}}
    <div class="mod-card" style="margin-bottom: 1.5rem;">
        <div class="mod-card-header">
            <div>
                <h3 class="mod-card-title">Kapasitas Harian RON vs Realisasi per Station</h3>
                <p class="mod-card-subtitle">Target kuota DCI, DCE, dan General Cleaning per station.</p>
            </div>
            <span class="mod-badge-info" style="font-size: 0.72rem; font-variant-numeric: tabular-nums;">
                {{ \Carbon\Carbon::parse($date)->translatedFormat('d F Y') }}
            </span>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table capacity-table">
                <thead>
                    <tr>
                        <th style="width: 72px;">STATION</th>
                        <th>HUB / PANGKALAN</th>
                        <th style="text-align: center;">TGT DCI</th>
                        <th style="text-align: center;">REAL DCI</th>
                        <th style="text-align: center;">TGT DCE</th>
                        <th style="text-align: center;">REAL DCE</th>
                        <th style="text-align: center;">TOTAL DC</th>
                        <th style="text-align: center;">TGT GC</th>
                        <th style="text-align: center;">REAL GC</th>
                        <th style="width: 140px; text-align: center;">CAPAIAN DC</th>
                        <th style="text-align: center;">STATUS</th>
                        <th>KETERANGAN</th>
                        <th style="text-align: center;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stationRows as $row)
                        @php
                            $statusBadgeClass = match($row['badge']) {
                                'green' => 'mod-badge-closed',
                                'amber' => 'mod-badge-progress',
                                'blue' => 'mod-badge-info',
                                'red' => 'mod-badge-open',
                                default => 'mod-badge-inactive',
                            };
                            $dcPct = $row['dc_pct'] ?? 0;
                        @endphp
                        <tr wire:key="cap-row-{{ $row['station'] }}">
                            <td>
                                <span class="mod-badge-info" style="font-weight: 800; font-size: 0.78rem;">
                                    {{ $row['station'] }}
                                </span>
                            </td>
                            <td style="text-align: left; font-weight: 700; color: var(--cbm-text, #F5F5F7);">
                                {{ $row['name'] }}
                            </td>
                            <td style="text-align: center; font-weight: 700; color: var(--cbm-status-success-text, #7BEBB8);">
                                {{ $row['dci_target'] }}
                            </td>
                            <td style="text-align: center; font-weight: 800; color: var(--cbm-text, #F5F5F7);">
                                {{ $row['dci_actual'] }}
                            </td>
                            <td style="text-align: center; font-weight: 700; color: var(--cbm-lavender-text, #DAD9FB);">
                                {{ $row['dce_target'] }}
                            </td>
                            <td style="text-align: center; font-weight: 800; color: var(--cbm-text, #F5F5F7);">
                                {{ $row['dce_actual'] }}
                            </td>
                            <td style="text-align: center; font-weight: 800; color: {{ $row['dc_actual'] >= $row['dc_target'] && $row['dc_target'] > 0 ? 'var(--cbm-status-success, #3DDC97)' : 'var(--cbm-text, #F5F5F7)' }};">
                                {{ $row['dc_actual'] }} / {{ $row['dc_target'] }}
                            </td>
                            <td style="text-align: center; font-weight: 700; color: var(--cbm-status-warning-text, #FFD08A);">
                                {{ $row['gc_target'] }}
                            </td>
                            <td style="text-align: center; font-weight: 800; color: var(--cbm-text, #F5F5F7);">
                                {{ $row['gc_actual'] }}
                            </td>
                            <td style="text-align: center;">
                                @if($row['dc_target'] > 0)
                                    <div style="display: flex; align-items: center; gap: 0.45rem; justify-content: center;">
                                        <div style="flex: 1; background: var(--cbm-border, #34333C); height: 6px; border-radius: 999px; overflow: hidden; min-width: 60px;">
                                            <div style="background: {{ $dcPct >= 100 ? '#3DDC97' : ($dcPct >= 50 ? '#5B7FFF' : '#FFB84D') }}; width: {{ min(100, $dcPct) }}%; height: 100%; border-radius: 999px;"></div>
                                        </div>
                                        <span style="font-size: 0.74rem; font-weight: 700; color: {{ $dcPct >= 100 ? 'var(--cbm-status-success-text, #7BEBB8)' : 'var(--cbm-text-muted, #A09FAB)' }}; width: 40px; text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $dcPct }}%
                                        </span>
                                    </div>
                                @else
                                    <span style="font-size: 0.74rem; color: var(--cbm-text-sub, #6B6A75);">-</span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                <span class="{{ $statusBadgeClass }}">
                                    {{ $row['status'] }}
                                </span>
                            </td>
                            <td style="text-align: left; font-size: 0.76rem; color: var(--cbm-text-muted, #A09FAB);">
                                {{ $row['notes'] ?: '-' }}
                            </td>
                            <td style="text-align: center;">
                                <button type="button" wire:click="openEditModal('{{ $row['station'] }}')" class="mod-btn-outline" style="padding: 0.25rem 0.6rem; font-size: 0.72rem;" title="Edit target kapasitas">
                                    Edit
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" style="text-align: center; padding: 2rem; color: var(--cbm-text-muted, #A09FAB);">
                                Belum ada data kapasitas station.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Rekap Performa per Maskapai / AOC --}}
    <div class="mod-card" style="margin-bottom: 1.5rem;">
        <div class="mod-card-header">
            <div>
                <h3 class="mod-card-title">Realisasi Deep Cleaning per Operator (AOC)</h3>
                <p class="mod-card-subtitle">Status DCE &amp; DCI per maskapai sesuai format DASHBOARD DCIE.</p>
            </div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table mod-table-nosticky">
                <thead>
                    <tr>
                        <th rowspan="2" style="vertical-align: middle;">AOC / OPERATOR</th>
                        <th rowspan="2" style="vertical-align: middle;">FLEET</th>
                        <th colspan="4" style="text-align: center; background: var(--cbm-lavender-surface, #2E2D4D); color: var(--cbm-lavender-text, #DAD9FB); border-bottom: 1px solid var(--cbm-lavender-border, #423F73);">
                            DCE (EXTERIOR)
                        </th>
                        <th colspan="4" style="text-align: center; background: rgba(61, 220, 151, 0.08); color: var(--cbm-status-success-text, #7BEBB8); border-bottom: 1px solid var(--cbm-border, #34333C);">
                            DCI (INTERIOR)
                        </th>
                        <th colspan="2" style="text-align: center; background: var(--cbm-status-info-bg, #1E2447); color: var(--cbm-status-info-text, #9DB2FF); border-bottom: 1px solid var(--cbm-border, #34333C);">
                            TOTAL DCIE
                        </th>
                    </tr>
                    <tr>
                        <th style="text-align: center;">CLOSED</th>
                        <th style="text-align: center;">OPEN</th>
                        <th style="text-align: center;">TOTAL</th>
                        <th style="text-align: center;">%</th>
                        <th style="text-align: center;">CLOSED</th>
                        <th style="text-align: center;">OPEN</th>
                        <th style="text-align: center;">TOTAL</th>
                        <th style="text-align: center;">%</th>
                        <th style="text-align: center;">TOTAL</th>
                        <th style="text-align: center;">% SELESAI</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($aocData as $aoc)
                        <tr wire:key="aoc-row-{{ $aoc['key'] }}">
                            <td style="font-weight: 700; color: var(--cbm-text, #F5F5F7); text-align: left;">
                                {{ $aoc['label'] }}
                            </td>
                            <td style="font-size: 0.78rem; color: var(--cbm-text-muted, #A09FAB); text-align: left;">
                                {{ $aoc['fleet'] }}
                            </td>
                            <td style="text-align: center; font-weight: 700; color: var(--cbm-status-success-text, #7BEBB8);">{{ $aoc['dce_closed'] }}</td>
                            <td style="text-align: center; font-weight: 700; color: {{ $aoc['dce_open'] > 0 ? 'var(--cbm-status-danger-text, #FF9E9E)' : 'var(--cbm-text-sub, #6B6A75)' }};">{{ $aoc['dce_open'] }}</td>
                            <td style="text-align: center; font-weight: 800; color: var(--cbm-text, #F5F5F7);">{{ $aoc['dce_total'] }}</td>
                            <td style="text-align: center; font-weight: 700; color: {{ $aoc['dce_pct'] >= 100 ? 'var(--cbm-status-success-text, #7BEBB8)' : 'var(--cbm-status-warning-text, #FFD08A)' }};">{{ $aoc['dce_pct'] }}%</td>

                            <td style="text-align: center; font-weight: 700; color: var(--cbm-status-success-text, #7BEBB8);">{{ $aoc['dci_closed'] }}</td>
                            <td style="text-align: center; font-weight: 700; color: {{ $aoc['dci_open'] > 0 ? 'var(--cbm-status-danger-text, #FF9E9E)' : 'var(--cbm-text-sub, #6B6A75)' }};">{{ $aoc['dci_open'] }}</td>
                            <td style="text-align: center; font-weight: 800; color: var(--cbm-text, #F5F5F7);">{{ $aoc['dci_total'] }}</td>
                            <td style="text-align: center; font-weight: 700; color: {{ $aoc['dci_pct'] >= 100 ? 'var(--cbm-status-success-text, #7BEBB8)' : 'var(--cbm-status-warning-text, #FFD08A)' }};">{{ $aoc['dci_pct'] }}%</td>

                            <td style="text-align: center; font-weight: 800; color: var(--cbm-blue, #5B7FFF);">{{ $aoc['total_ac'] }}</td>
                            <td style="text-align: center; font-weight: 800; color: {{ $aoc['overall_pct'] >= 100 ? 'var(--cbm-status-success-text, #7BEBB8)' : 'var(--cbm-status-warning-text, #FFD08A)' }};">
                                {{ $aoc['overall_pct'] }}%
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Edit Target Kapasitas Station --}}
    @if($showEditModal)
        <div class="cbm-modal-overlay" wire:click.self="closeEditModal" style="display: flex;">
            <div class="cbm-modal-panel" style="max-width: 480px;">
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Edit Target Kapasitas — {{ $editStation }}</div>
                        <div class="cbm-modal-subtitle">Atur kuota pembersihan harian (RON) untuk station ini.</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeEditModal">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="saveCapacity">
                    <div class="cbm-modal-body" style="display: flex; flex-direction: column; gap: 0.95rem;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--cbm-status-success-text, #7BEBB8); margin-bottom: 0.25rem;">
                                    Target DCI (Interior) *
                                </label>
                                <input type="number" wire:model="editDci" min="0" max="50" class="cbm-input-control" style="width: 100%; font-weight: 700;" required>
                                @error('editDci') <span style="color: #FF6B6B; font-size: 0.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--cbm-lavender-text, #DAD9FB); margin-bottom: 0.25rem;">
                                    Target DCE (Exterior) *
                                </label>
                                <input type="number" wire:model="editDce" min="0" max="50" class="cbm-input-control" style="width: 100%; font-weight: 700;" required>
                                @error('editDce') <span style="color: #FF6B6B; font-size: 0.72rem;">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--cbm-status-warning-text, #FFD08A); margin-bottom: 0.25rem;">
                                Target GC (General Cleaning) *
                            </label>
                            <input type="number" wire:model="editGc" min="0" max="100" class="cbm-input-control" style="width: 100%; font-weight: 700;" required>
                            @error('editGc') <span style="color: #FF6B6B; font-size: 0.72rem;">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.78rem; font-weight: 700; color: var(--cbm-text, #F5F5F7); margin-bottom: 0.25rem;">
                                Keterangan
                            </label>
                            <input type="text" wire:model="editRemarks" placeholder="Contoh: Main Hub - Dual Shift RON" class="cbm-input-control" style="width: 100%;">
                        </div>
                    </div>

                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeEditModal" class="mod-btn-outline">Batal</button>
                        <button type="submit" class="mod-btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
