<div class="kd" wire:loading.class="kd-busy">
    <x-kd-styles />

    @php
        $fmt = function ($value, string $unit) {
            if ($value === null) {
                return '-';
            }
            $n = rtrim(rtrim(number_format((float) $value, 1), '0'), '.');

            return $unit === 'percent' ? $n.'%' : $n;
        };
        $color = fn (?string $status) => $status === 'HITS' ? 'var(--cbm-status-success-text)' : ($status === 'MISSES' ? 'var(--cbm-status-danger-text)' : 'var(--cbm-text-muted)');
    @endphp

    <x-master.page-header title="KPI Scorecard" subtitle="Monthly KPI scorecard by operational category. HITS when target is achieved, MISSES otherwise." accent="blue" eyebrow="Reporting" />

    <div class="kd-bar">
        <div class="kd-group">
            <div class="kd-nav">
                <button type="button" wire:click="moveYear(-1)" aria-label="Previous year">‹</button>
                <span class="kd-label">{{ $year }}</span>
                <button type="button" wire:click="moveYear(1)" aria-label="Next year">›</button>
            </div>
            <select wire:model.live="month" aria-label="Month">
                @for($m = 1; $m <= 12; $m++)<option value="{{ $m }}">{{ $monthNames[$m] }}</option>@endfor
            </select>
        </div>
        <div class="kd-group">
            <span class="kd-chip" style="color:var(--cbm-status-success-text);background:var(--cbm-status-success-bg);">HITS {{ $hits }}</span>
            <span class="kd-chip" style="color:var(--cbm-status-danger-text);background:var(--cbm-status-danger-bg);">MISSES {{ $misses }}</span>
            <button type="button" wire:click="exportExcel" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportExcel">
                <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                <span wire:loading wire:target="exportExcel">Exporting...</span>
            </button>
        </div>
    </div>

    @forelse($data as $sectionKey => $section)
        <div class="mod-card" style="margin-bottom:1rem;" wire:key="sc-{{ $sectionKey }}">
            <div style="padding:1rem 1.25rem .25rem;"><strong>{{ $section['name'] }}</strong></div>
            <div class="mod-table-wrap">
                <table class="mod-table" style="white-space:nowrap;">
                    <thead>
                        <tr>
                            <th>KPI</th>
                            <th style="text-align:right;">TARGET</th>
                            @for($m = 1; $m <= 12; $m++)
                                <th style="text-align:right;{{ $m === $month ? 'background:var(--cbm-bg-subtle, rgba(148,163,184,.12));' : '' }}">{{ strtoupper($monthNames[$m]) }}</th>
                            @endfor
                            <th style="text-align:right;">YTD</th>
                            <th style="text-align:center;">{{ strtoupper($monthNames[$month]) }}</th>
                            @if($canEdit)<th></th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($section['kpis'] as $key => $kpi)
                            @php $current = $kpi['months'][$month]; @endphp
                            <tr wire:key="sc-row-{{ $key }}">
                                <td>
                                    <strong>{{ $kpi['name'] }}</strong>
                                    @if($kpi['manual'])<div class="mod-subtitle" style="font-size:.72rem;">Input manual</div>@endif
                                </td>
                                <td style="text-align:right;">{{ $kpi['unit'] === 'percent' ? '≥ '.$fmt($kpi['target'], 'percent') : $fmt($kpi['target'], 'count') }}</td>
                                @for($m = 1; $m <= 12; $m++)
                                    @php $c = $kpi['months'][$m]; @endphp
                                    <td style="text-align:right;color:var(--cbm-text);font-variant-numeric:tabular-nums;{{ $m === $month ? 'background:var(--cbm-bg-subtle, rgba(148,163,184,.10));font-weight:700;' : '' }}"
                                        @if($c['achievement'] !== null && $kpi['unit'] === 'count') title="{{ $fmt($c['achievement'], 'percent') }} dari target" @endif>
                                        {{ $fmt($c['value'], $kpi['unit']) }}
                                    </td>
                                @endfor
                                <td style="text-align:right;font-weight:700;color:var(--cbm-text);font-variant-numeric:tabular-nums;">{{ $fmt($kpi['ytd']['value'], $kpi['unit']) }}</td>
                                <td style="text-align:center;">
                                    @if($current['status'])
                                        <span class="kd-chip" style="color:{{ $color($current['status']) }};background:{{ $current['status'] === 'HITS' ? 'var(--cbm-status-success-bg)' : 'var(--cbm-status-danger-bg)' }};">{{ $current['status'] }}</span>
                                    @else
                                        <span class="mod-subtitle">-</span>
                                    @endif
                                </td>
                                @if($canEdit)
                                    <td style="text-align:right;"><button type="button" wire:click="edit('{{ $key }}')" class="mod-action-btn">Edit</button></td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="mod-card"><div class="mod-empty"><div class="mod-empty-title">Belum ada KPI untuk peran Anda</div></div></div>
    @endforelse

    @if($editKey && $editDef)
        <div class="cbm-modal-overlay" style="display:flex;" x-data x-on:keydown.escape.window="$wire.cancelEdit()" wire:click.self="cancelEdit">
            <div class="cbm-modal-panel" @click.stop>
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">{{ $editDef['name'] }}</div>
                        <div class="cbm-modal-subtitle">Target {{ $year }}{{ $editDef['source'] === 'manual' ? ' dan nilai per bulan' : '' }}</div>
                    </div>
                    <button class="cbm-modal-close" wire:click="cancelEdit" aria-label="Close">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form wire:submit="saveEdit">
                    <div class="cbm-modal-body">
                        <label class="cbm-form-label" for="sc-target">Target {{ $editDef['unit'] === 'percent' ? 'Persen' : 'Per Bulan' }}</label>
                        <input id="sc-target" type="number" step="0.1" min="0" wire:model="editTarget" class="cbm-form-input">
                        @error('editTarget')<span style="color:var(--cbm-status-danger-text);font-size:.75rem;">{{ $message }}</span>@enderror

                        @if($editDef['source'] === 'manual')
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(6rem,1fr));gap:.6rem;margin-top:1rem;">
                                @for($m = 1; $m <= 12; $m++)
                                    <div>
                                        <label class="cbm-form-label" for="sc-m{{ $m }}">{{ $monthNames[$m] }}</label>
                                        <input id="sc-m{{ $m }}" type="number" step="0.1" min="0" wire:model="editValues.{{ $m }}" class="cbm-form-input">
                                    </div>
                                @endfor
                            </div>
                            @error('editValues.*')<span style="color:var(--cbm-status-danger-text);font-size:.75rem;">{{ $message }}</span>@enderror
                        @endif
                    </div>
                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="cancelEdit" class="mod-btn-outline">Cancel</button>
                        <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="saveEdit">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
