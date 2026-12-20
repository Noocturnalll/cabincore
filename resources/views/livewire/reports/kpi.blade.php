<div>
    @php
        $chip = [
            'green' => ['var(--cbm-status-success-text)', 'var(--cbm-status-success-bg)', 'Tercapai'],
            'yellow' => ['var(--cbm-status-warning-text)', 'var(--cbm-status-warning-bg)', 'Kurang ≤10%'],
            'red' => ['var(--cbm-status-danger-text)', 'var(--cbm-status-danger-bg)', 'Kurang >10%'],
            'none' => ['var(--cbm-text-muted)', 'var(--cbm-bg-subtle, rgba(148,163,184,.12))', 'Belum ada data'],
        ];
        $st = $manHours['status'];
    @endphp

    <x-master.page-header title="KPI & Man Hours" subtitle="Output modul dan man hours vs kapasitas. Minggu Kamis–Rabu." accent="blue" eyebrow="Reporting" />

    <div class="mod-card" style="padding:.9rem 1rem;margin-bottom:1rem;display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between;">
        <div style="display:flex;gap:.4rem;">
            @foreach(['day' => 'Harian', 'week' => 'Mingguan', 'month' => 'Bulanan'] as $k => $l)
                <button type="button" wire:click="setKind('{{ $k }}')" class="cbm-tab {{ $kind === $k ? 'active' : '' }}">{{ $l }}</button>
            @endforeach
        </div>
        <div style="display:flex;gap:.5rem;align-items:center;">
            <button type="button" wire:click="shift(-1)" class="mod-action-btn" aria-label="Periode sebelumnya">‹</button>
            <strong>{{ $period->label() }}</strong>
            <button type="button" wire:click="shift(1)" class="mod-action-btn" aria-label="Periode berikutnya">›</button>
            <input type="date" wire:model.live="date" class="cbm-form-input" style="width:auto;" aria-label="Tanggal acuan">
        </div>
    </div>

    <div class="mod-card mod-card-accent-blue" style="margin-bottom:1rem;">
        <div style="padding:1rem;display:grid;grid-template-columns:repeat(auto-fit,minmax(12rem,1fr));gap:1rem;">
            <div>
                <div class="mod-subtitle">Kapasitas man hours</div>
                <div style="font-size:1.6rem;font-weight:700;">{{ number_format($manHours['capacity']['hours'], 1) }} jam</div>
                <div class="mod-subtitle">
                    @if($manHours['capacity']['source'] === 'roster')
                        Roster: rata-rata {{ $manHours['capacity']['technicians'] }} MP/hari × {{ $manHours['capacity']['days'] }} hari, jam efektif Pagi/Siang {{ config('kpi.effective_hours_by_shift.PAGI') }} · Malam {{ config('kpi.effective_hours_by_shift.MALAM') }}
                    @else
                        Master Capacity: {{ $manHours['capacity']['technicians'] }} teknisi × {{ rtrim(rtrim(number_format($manHours['capacity']['hours_per_tech_day'], 1), '0'), '.') }} jam efektif × {{ $manHours['capacity']['days'] }} hari (roster belum diimpor untuk periode ini)
                    @endif
                </div>
            </div>
            <div>
                <div class="mod-subtitle">Terpakai (tercatat)</div>
                <div style="font-size:1.6rem;font-weight:700;">{{ number_format($manHours['total_used'], 1) }} jam</div>
            </div>
            <div>
                <div class="mod-subtitle">Utilisasi</div>
                <div style="font-size:1.6rem;font-weight:700;">{{ $manHours['utilisation'] !== null ? $manHours['utilisation'].'%' : '-' }}</div>
                <span style="display:inline-block;padding:.15rem .55rem;border-radius:999px;font-size:.75rem;font-weight:600;color:{{ $chip[$st][0] }};background:{{ $chip[$st][1] }};">{{ $chip[$st][2] }}</span>
            </div>
        </div>
        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead><tr><th>MODUL</th><th style="text-align:right;">MAN HOURS</th><th style="text-align:right;">DATA</th><th>SUMBER JAM</th></tr></thead>
                <tbody>
                    @foreach($manHours['used'] as $key => $m)
                        <tr>
                            <td>{{ $m['label'] }}</td>
                            <td style="text-align:right;">{{ $m['hours'] === null ? '-' : number_format($m['hours'], 1) }}</td>
                            <td style="text-align:right;">{{ $m['timed'] }} / {{ $m['records'] }} berjam</td>
                            <td class="mod-subtitle">
                                @if($key === 'cleaning') Jam mulai → selesai
                                @else Laporan leader (MP × jam) atau kolom MAN HOUR
                                @endif
                                @if($m['records'] > $m['timed'])<span style="color:var(--cbm-status-warning-text);"> · {{ $m['records'] - $m['timed'] }} data belum ada jam</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mod-card mod-card-accent-purple" style="margin-bottom:1rem;">
        <div style="padding:1rem;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:1rem;border-bottom:1px solid var(--cbm-divider);">
            <div>
                <div style="font-size:.95rem;font-weight:800;color:var(--cbm-text);">Kapasitas Available Man-Hours per Unit Kerja</div>
                <div class="mod-subtitle">Dihitung dari Karyawan Aktif (Employee Database) &times; Effective Days/Tahun &times; Effective Hours/Hari per Unit Kerja.</div>
            </div>
            <div style="display:flex;gap:1.25rem;flex-wrap:wrap;">
                <div>
                    <div class="mod-subtitle">Total Available / Hari</div>
                    <div style="font-size:1.25rem;font-weight:800;color:var(--cbm-text);font-variant-numeric:tabular-nums;">{{ number_format($unitCapacity['totals']['daily_available_hours'], 1) }} jam</div>
                </div>
                <div>
                    <div class="mod-subtitle">Total Available / Tahun</div>
                    <div style="font-size:1.25rem;font-weight:800;color:var(--cbm-text);font-variant-numeric:tabular-nums;">{{ number_format($unitCapacity['totals']['annual_available_hours'], 1) }} jam</div>
                </div>
            </div>
        </div>
        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>UNIT KERJA</th>
                        <th style="text-align:right;">KARYAWAN AKTIF</th>
                        <th style="text-align:right;">EFFECTIVE DAYS / THN</th>
                        <th style="text-align:right;">EFFECTIVE HOURS / HARI</th>
                        <th style="text-align:right;">AVAILABLE / HARI</th>
                        <th style="text-align:right;">AVAILABLE ({{ $unitCapacity['period_days'] }} HARI)</th>
                        <th style="text-align:right;">AVAILABLE / TAHUN</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($unitCapacity['units'] as $unit)
                        <tr>
                            <td style="font-weight:700;">{{ $unit['name'] }}</td>
                            <td style="text-align:right;">{{ number_format($unit['active_employees']) }}</td>
                            <td style="text-align:right;">{{ number_format($unit['effective_days_per_year']) }} hari</td>
                            <td style="text-align:right;">{{ rtrim(rtrim(number_format($unit['effective_hours_per_day'], 2), '0'), '.') }} jam</td>
                            <td style="text-align:right;color:var(--cbm-text);font-weight:700;font-variant-numeric:tabular-nums;">{{ number_format($unit['daily_available_hours'], 1) }} jam</td>
                            <td style="text-align:right;font-weight:700;font-variant-numeric:tabular-nums;">{{ number_format($unit['period_available_hours'], 1) }} jam</td>
                            <td style="text-align:right;color:var(--cbm-text);font-weight:800;font-variant-numeric:tabular-nums;">{{ number_format($unit['annual_available_hours'], 1) }} jam</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="mod-subtitle" style="text-align:center;padding:1rem;">Belum ada data unit kerja aktif.</td></tr>
                    @endforelse
                </tbody>
                @if($unitCapacity['units'] !== [])
                <tfoot>
                    <tr style="font-weight:800;background:var(--cbm-nav-hover);">
                        <td>TOTAL</td>
                        <td style="text-align:right;">{{ number_format($unitCapacity['totals']['active_employees']) }}</td>
                        <td colspan="2"></td>
                        <td style="text-align:right;color:var(--cbm-text);font-variant-numeric:tabular-nums;">{{ number_format($unitCapacity['totals']['daily_available_hours'], 1) }} jam</td>
                        <td style="text-align:right;font-variant-numeric:tabular-nums;">{{ number_format($unitCapacity['totals']['period_available_hours'], 1) }} jam</td>
                        <td style="text-align:right;color:var(--cbm-text);font-variant-numeric:tabular-nums;">{{ number_format($unitCapacity['totals']['annual_available_hours'], 1) }} jam</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
        @if(($unitCapacity['unassigned_active_employees'] ?? 0) > 0)
            <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-divider);font-size:.78rem;color:var(--cbm-status-warning-text);">
                {{ number_format($unitCapacity['unassigned_active_employees']) }} karyawan aktif belum memiliki Unit Kerja / Divisi pada Employee Database.
            </div>
        @endif
    </div>

    <div class="mod-card">
        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead><tr><th>MODUL</th><th style="text-align:right;">TOTAL</th><th style="text-align:right;">CLOSED</th><th style="text-align:right;">OPEN</th><th style="text-align:right;">% CLOSED</th></tr></thead>
                <tbody>
                    @foreach($output as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td style="text-align:right;">{{ $row['total'] }}</td>
                            <td style="text-align:right;">{{ $row['closed'] }}</td>
                            <td style="text-align:right;">{{ $row['open'] }}</td>
                            <td style="text-align:right;">{{ $row['rate'] !== null ? $row['rate'].'%' : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
