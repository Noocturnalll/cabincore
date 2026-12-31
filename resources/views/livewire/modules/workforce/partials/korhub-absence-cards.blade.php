@php
    $khRecap = $korhubAbsenceRecap ?? [];
    $khList = $khRecap['korhubs'] ?? [];
    $khSum = $khRecap['summary'] ?? [];
    $khByCat = $khSum['by_category'] ?? [];
    $khCatBadgeClass = static fn (string $cat): string => match ($cat) {
        'Alpha' => 'wf-badge-danger',
        'Sakit' => 'wf-badge-sakit',
        'Cuti' => 'wf-badge-cuti',
        'Izin' => 'wf-badge-pending',
        'Assessment' => 'wf-badge-info',
        'SPD' => 'wf-badge-spd',
        'Training' => 'wf-badge-tr',
        default => 'wf-badge-neutral',
    };
    $khYesterdayShort = \Carbon\Carbon::parse($korhubYesterdayDate)->locale('id')->translatedFormat('d M');
@endphp

@if(!empty($khList))
    <section class="mod-card mod-card-accent-blue wf-kh-section" aria-label="Monitoring Ketidakhadiran Staff per Korhub">
        {{-- Header & Past-Only Date Filter --}}
        <div class="wf-kh-head">
            <div>
                <div class="wf-kh-title-row">
                    <strong class="wf-kh-title">Ketidakhadiran Staff per Korhub (Korhub 1&ndash;5)</strong>
                    <span class="wf-cal-stat-chip wf-cal-stat-blue">{{ $khRecap['date_label'] ?? $korhubAbsenceDate }}</span>
                </div>
                <div class="wf-kh-summary-row">
                    <span class="wf-badge {{ ($khSum['total_absent'] ?? 0) > 0 ? 'wf-badge-danger' : 'wf-badge-approved' }}">
                        {{ number_format($khSum['total_absent'] ?? 0) }} Tidak Masuk
                    </span>
                    <span class="wf-badge wf-badge-neutral">
                        STA Terdampak: {{ $khSum['affected_stations'] ?? 0 }}/{{ $khSum['total_stations'] ?? 0 }}
                    </span>
                    @if(($khSum['total_roster'] ?? 0) > 0)
                        <span class="wf-badge wf-badge-info">
                            Kehadiran: {{ number_format($khSum['attendance_rate'] ?? 0, 1) }}% ({{ number_format($khSum['total_working'] ?? 0) }}/{{ number_format($khSum['total_roster'] ?? 0) }})
                        </span>
                    @endif
                    @foreach($khByCat as $catName => $catCount)
                        @if($catCount > 0)
                            <span class="wf-badge {{ $khCatBadgeClass($catName) }}">
                                {{ $catName }}: {{ $catCount }}
                            </span>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="wf-kh-controls">
                <button
                    type="button"
                    wire:click="moveKorhubAbsenceDate(-1)"
                    wire:loading.attr="disabled"
                    class="wf-btn wf-btn-xs"
                    title="Mundur 1 hari"
                    aria-label="Mundur 1 hari"
                >
                    &lsaquo;
                </button>
                <input
                    type="date"
                    wire:model.live="korhubAbsenceDate"
                    max="{{ $korhubMaxDate }}"
                    class="cbm-form-input"
                    style="width:auto;padding:.25rem .55rem;font-size:.8rem;"
                    aria-label="Filter tanggal ketidakhadiran Korhub"
                >
                <button
                    type="button"
                    wire:click="moveKorhubAbsenceDate(1)"
                    wire:loading.attr="disabled"
                    @disabled($korhubAbsenceDate >= $korhubMaxDate)
                    class="wf-btn wf-btn-xs"
                    title="Maju 1 hari (maksimal hari ini)"
                    aria-label="Maju 1 hari"
                >
                    &rsaquo;
                </button>
                <button
                    type="button"
                    wire:click="setKorhubAbsenceYesterday"
                    wire:loading.attr="disabled"
                    class="wf-btn wf-btn-xs {{ $korhubAbsenceDate === $korhubYesterdayDate ? 'wf-btn-primary' : '' }}"
                >
                    Kemarin ({{ $khYesterdayShort }})
                </button>
                <button
                    type="button"
                    wire:click="setKorhubAbsenceToday"
                    wire:loading.attr="disabled"
                    class="wf-btn wf-btn-xs {{ $korhubAbsenceDate === $korhubMaxDate ? 'wf-btn-primary' : '' }}"
                >
                    Hari Ini
                </button>
            </div>
        </div>

        {{-- Korhub 1–5 Card Grid --}}
        <div class="wf-kh-grid">
            @foreach($khList as $kh)
                @php
                    $hasAbs = ($kh['absent_count'] ?? 0) > 0;
                    $nonZeroCats = array_filter($kh['by_category'] ?? [], static fn (int $v): bool => $v > 0);
                @endphp
                <button
                    type="button"
                    wire:key="kh-card-{{ $kh['key'] }}"
                    wire:click="openKorhubAbsenceModal('{{ $kh['key'] }}')"
                    class="wf-kh-card"
                    aria-label="Lihat detail ketidakhadiran {{ $kh['key'] }}"
                >
                    <div class="wf-kh-card-top">
                        <div class="wf-kh-card-heading">
                            <span class="wf-kh-card-name">{{ $kh['key'] }}</span>
                            <span class="wf-kh-card-pic {{ ($kh['pic_name'] ?? '') === '' ? 'is-empty' : '' }}" title="{{ ($kh['pic_name'] ?? '') !== '' ? $kh['pic_name'] : 'PIC Korhub belum ditentukan' }}">
                                {{ ($kh['pic_name'] ?? '') !== '' ? $kh['pic_name'] : 'Belum ditentukan' }}
                            </span>
                        </div>
                        <span class="wf-badge {{ $hasAbs ? 'wf-badge-danger' : 'wf-badge-approved' }}">
                            {{ $hasAbs ? $kh['absent_count'].' Tidak Masuk' : 'Hadir Penuh' }}
                        </span>
                    </div>

                    <div class="wf-kh-card-meta">
                        @if(($kh['total_roster'] ?? 0) > 0)
                            {{ $kh['affected_stations'] }}/{{ $kh['total_stations'] }} STA ada absen &middot; Hadir {{ $kh['working_count'] }}/{{ $kh['total_roster'] }} ({{ number_format($kh['attendance_rate'], 1) }}%)
                        @else
                            {{ $kh['affected_stations'] }}/{{ $kh['total_stations'] }} STA ada absen &middot; Belum ada data roster
                        @endif
                    </div>

                    <div class="wf-kh-sta-wrap">
                        @foreach($kh['stations'] as $sta)
                            <span class="wf-kh-sta-pill {{ $sta['absent_count'] > 0 ? 'is-affected' : '' }}">
                                {{ $sta['code'] }}@if($sta['absent_count'] > 0) ({{ $sta['absent_count'] }})@endif
                            </span>
                        @endforeach
                    </div>

                    @if(!empty($nonZeroCats))
                        <div class="wf-kh-cat-wrap">
                            @foreach($nonZeroCats as $cName => $cVal)
                                <span class="wf-badge {{ $khCatBadgeClass($cName) }}" style="font-size:.7rem;padding:.14rem .46rem;">
                                    {{ $cName }}: {{ $cVal }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    <div class="wf-kh-preview">
                        @if(!empty($kh['preview_staff']))
                            @foreach($kh['preview_staff'] as $pStaff)
                                <div class="wf-kh-preview-row">
                                    <span class="wf-kh-preview-name">{{ $pStaff['name'] }}</span>
                                    <span class="wf-kh-preview-tag">{{ $pStaff['station'] }} &middot; {{ $pStaff['category'] }}</span>
                                </div>
                            @endforeach
                            @if($kh['absent_count'] > 3)
                                <div class="wf-kh-preview-more">+{{ $kh['absent_count'] - 3 }} staff lainnya</div>
                            @endif
                        @else
                            <div class="wf-kh-preview-more" style="font-weight:600;">
                                {{ ($kh['total_roster'] ?? 0) > 0 ? 'Semua staff terjadwal hadir.' : 'Tidak ada catatan ketidakhadiran.' }}
                            </div>
                        @endif
                    </div>

                    <div class="wf-kh-card-foot">
                        <span>Klik untuk detail tabel &amp; analisis</span>
                        <span>&rarr;</span>
                    </div>
                </button>
            @endforeach
        </div>
    </section>

    {{-- Detail Modal --}}
    @if(!empty($selectedKorhubData))
        @php
            $selKh = $selectedKorhubData;
            $selRows = $selectedKorhubAbsences ?? [];
            $selCats = array_filter($selKh['by_category'] ?? [], static fn (int $v): bool => $v > 0);
        @endphp
        <div
            class="wf-modal-backdrop"
            style="overscroll-behavior:contain;"
            x-data
            x-on:keydown.escape.window="$wire.closeKorhubAbsenceModal()"
            wire:click.self="closeKorhubAbsenceModal"
        >
            <div class="wf-modal wf-kh-modal" role="dialog" aria-modal="true" aria-labelledby="wf-kh-modal-title">
                {{-- Modal Header --}}
                <div class="wf-kh-modal-head">
                    <div>
                        <h3 id="wf-kh-modal-title" style="margin:0;font-size:1.1rem;font-weight:800;color:var(--cbm-text);">
                            Detail Ketidakhadiran — {{ $selKh['key'] }}
                        </h3>
                        <div class="mod-subtitle" style="margin-top:.18rem;">
                            @if(($selKh['pic_name'] ?? '') !== '')
                                <strong>{{ $selKh['pic_name'] }}</strong> &middot;
                            @endif
                            {{ $khRecap['date_label'] ?? $korhubAbsenceDate }} &middot; STA: {{ implode(', ', $selKh['station_codes'] ?? []) }}
                        </div>
                        @if(count($khList) > 1)
                            <div class="wf-kh-switcher" role="tablist" aria-label="Pindah Korhub">
                                @foreach($khList as $switchKh)
                                    <button
                                        type="button"
                                        wire:click="openKorhubAbsenceModal('{{ $switchKh['key'] }}')"
                                        class="wf-btn wf-btn-xs {{ $switchKh['key'] === $selKh['key'] ? 'wf-btn-primary' : '' }}"
                                    >
                                        {{ $switchKh['key'] }} ({{ $switchKh['absent_count'] }})
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="closeKorhubAbsenceModal"
                        class="wf-btn"
                        aria-label="Tutup modal detail"
                    >
                        &times;
                    </button>
                </div>

                {{-- Analysis KPI Strip --}}
                <div class="wf-kh-kpi-strip">
                    <div class="wf-kh-kpi-tile">
                        <div class="wf-kh-kpi-label">Total Tidak Masuk</div>
                        <div class="wf-kh-kpi-val">{{ number_format($selKh['absent_count']) }}</div>
                    </div>
                    <div class="wf-kh-kpi-tile">
                        <div class="wf-kh-kpi-label">STA Terdampak</div>
                        <div class="wf-kh-kpi-val">{{ $selKh['affected_stations'] }}/{{ $selKh['total_stations'] }}</div>
                    </div>
                    <div class="wf-kh-kpi-tile">
                        <div class="wf-kh-kpi-label">Hadir / Total Roster</div>
                        <div class="wf-kh-kpi-val">{{ number_format($selKh['working_count']) }}/{{ number_format($selKh['total_roster']) }}</div>
                    </div>
                    <div class="wf-kh-kpi-tile">
                        <div class="wf-kh-kpi-label">Tingkat Kehadiran</div>
                        <div class="wf-kh-kpi-val">{{ number_format($selKh['attendance_rate'], 1) }}%</div>
                    </div>
                </div>

                {{-- Interactive Modal Filters --}}
                <div class="wf-kh-filters">
                    <div class="wf-kh-filter-row">
                        <span class="wf-kh-filter-label">Filter STA</span>
                        <button
                            type="button"
                            wire:click="$set('korhubModalStaFilter', '')"
                            class="wf-btn wf-btn-xs {{ $korhubModalStaFilter === '' ? 'wf-btn-primary' : '' }}"
                        >
                            Semua STA ({{ $selKh['absent_count'] }})
                        </button>
                        @foreach($selKh['stations'] as $stOpt)
                            <button
                                type="button"
                                wire:click="setKorhubModalStaFilter('{{ $stOpt['code'] }}')"
                                class="wf-btn wf-btn-xs {{ $korhubModalStaFilter === $stOpt['code'] ? 'wf-btn-primary' : '' }}"
                            >
                                {{ $stOpt['code'] }} ({{ $stOpt['absent_count'] }})
                            </button>
                        @endforeach
                    </div>

                    @if(!empty($selCats))
                        <div class="wf-kh-filter-row">
                            <span class="wf-kh-filter-label">Jenis</span>
                            <button
                                type="button"
                                wire:click="$set('korhubModalCategoryFilter', '')"
                                class="wf-btn wf-btn-xs {{ $korhubModalCategoryFilter === '' ? 'wf-btn-primary' : '' }}"
                            >
                                Semua Jenis
                            </button>
                            @foreach($selCats as $catOpt => $catOptCount)
                                <button
                                    type="button"
                                    wire:click="setKorhubModalCategoryFilter('{{ $catOpt }}')"
                                    class="wf-btn wf-btn-xs {{ $korhubModalCategoryFilter === $catOpt ? 'wf-btn-primary' : '' }}"
                                >
                                    {{ $catOpt }} ({{ $catOptCount }})
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div class="wf-kh-filter-row">
                        <span class="wf-kh-filter-label">Cari</span>
                        <input
                            type="search"
                            wire:model.live.debounce.200ms="korhubModalSearch"
                            class="cbm-form-input"
                            style="flex:1 1 16rem;max-width:26rem;padding:.3rem .65rem;font-size:.8rem;"
                            placeholder="Cari nama staff, NIK, STA, atau alasan..."
                            aria-label="Cari staff tidak masuk"
                        >
                    </div>
                </div>

                {{-- Detail Table (Desktop) --}}
                <div class="mod-table-wrap mcard-desktop-table wf-kh-table-scroll">
                    <table class="mod-table">
                        <caption class="visually-hidden">Daftar staff tidak masuk pada {{ $selKh['key'] }} tanggal {{ $korhubAbsenceDate }}</caption>
                        <thead>
                            <tr>
                                <th scope="col" style="width:2.5rem;">#</th>
                                <th scope="col" style="width:4.5rem;">STA</th>
                                <th scope="col">STAFF (NAMA &amp; NIK)</th>
                                <th scope="col">DIVISI / JABATAN</th>
                                <th scope="col" style="width:9.5rem;">JENIS</th>
                                <th scope="col">ALASAN / KETERANGAN</th>
                                <th scope="col" style="width:8.5rem;">SUMBER</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($selRows as $rIdx => $row)
                                <tr wire:key="kh-row-{{ $selKh['key'] }}-{{ $row['nik'] }}-{{ $rIdx }}">
                                    <td><strong>{{ $rIdx + 1 }}</strong></td>
                                    <td>
                                        <span class="wf-kh-sta-pill is-affected">{{ $row['station'] }}</span>
                                    </td>
                                    <td>
                                        <div style="font-weight:800;color:var(--cbm-text);">{{ $row['name'] }}</div>
                                        <div class="mod-subtitle"><code>{{ $row['nik'] }}</code></div>
                                    </td>
                                    <td class="mod-subtitle">
                                        <div>{{ $row['division'] ?: '-' }}</div>
                                        <div style="font-size:.75rem;color:var(--cbm-text-sub);">{{ $row['position'] ?: '-' }}</div>
                                    </td>
                                    <td>
                                        <span class="wf-badge {{ $khCatBadgeClass($row['category']) }}">
                                            {{ $row['category'] }} ({{ $row['code'] }})
                                        </span>
                                    </td>
                                    <td>
                                        @if(trim((string) ($row['reason'] ?? '')) !== '')
                                            <div style="color:var(--cbm-text);font-size:.83rem;line-height:1.45;">{{ $row['reason'] }}</div>
                                        @else
                                            <span class="mod-subtitle" style="font-style:italic;">Belum ada keterangan</span>
                                        @endif
                                        @if(!empty($row['period_label']) || !empty($row['request_no']))
                                            <div style="display:flex;flex-wrap:wrap;gap:.35rem;margin-top:.22rem;">
                                                @if(!empty($row['period_label']))
                                                    <span class="wf-badge wf-badge-neutral" style="font-size:.66rem;padding:.08rem .4rem;">{{ $row['period_label'] }}</span>
                                                @endif
                                                @if(!empty($row['request_no']))
                                                    <code style="font-size:.68rem;">{{ $row['request_no'] }}</code>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="wf-badge wf-badge-neutral" style="font-size:.68rem;">{{ $row['source'] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="mod-subtitle" style="text-align:center;padding:1.5rem;">
                                        @if(($selKh['absent_count'] ?? 0) === 0)
                                            Tidak ada staff yang tercatat tidak masuk di {{ $selKh['key'] }} pada tanggal ini.
                                        @else
                                            Tidak ada data yang cocok dengan filter pencarian saat ini.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Card Fallback --}}
                <div class="mcard-mobile-list" style="max-height:46vh;overflow-y:auto;" aria-label="Daftar kartu staff tidak masuk {{ $selKh['key'] }}">
                    @forelse($selRows as $rIdx => $row)
                        <x-mobile.card wire:key="mcard-kh-{{ $selKh['key'] }}-{{ $row['nik'] }}-{{ $rIdx }}" :tone="in_array($row['category'], ['Alpha', 'Sakit'], true) ? 'danger' : 'warn'">
                            <x-slot:eyebrow>
                                <span class="mcard-chip">{{ $row['station'] }}</span>
                                <code>{{ $row['nik'] }}</code>
                            </x-slot:eyebrow>
                            <x-slot:title>{{ $row['name'] }}</x-slot:title>
                            <x-slot:subtitle>{{ $row['division'] ?: '-' }} &middot; {{ $row['position'] ?: '-' }}</x-slot:subtitle>
                            <x-slot:badge>
                                <span class="wf-badge {{ $khCatBadgeClass($row['category']) }}">{{ $row['category'] }} ({{ $row['code'] }})</span>
                            </x-slot:badge>
                            <div class="mcard-dl">
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Alasan / Keterangan</span>
                                    <span class="mcard-v">{{ trim((string) ($row['reason'] ?? '')) !== '' ? $row['reason'] : 'Belum ada keterangan' }}</span>
                                </div>
                                <div class="mcard-kv">
                                    <span class="mcard-k">Sumber</span>
                                    <span class="mcard-v">{{ $row['source'] }}</span>
                                </div>
                                @if(!empty($row['period_label']))
                                    <div class="mcard-kv">
                                        <span class="mcard-k">Periode</span>
                                        <span class="mcard-v">{{ $row['period_label'] }}</span>
                                    </div>
                                @endif
                            </div>
                        </x-mobile.card>
                    @empty
                        <div class="mcard-empty">
                            {{ ($selKh['absent_count'] ?? 0) === 0 ? 'Tidak ada staff tidak masuk pada tanggal ini.' : 'Tidak ada data yang cocok dengan filter.' }}
                        </div>
                    @endforelse
                </div>

                {{-- Modal Footer --}}
                <div class="wf-kh-modal-foot">
                    <span class="mod-subtitle">
                        Menampilkan <strong>{{ count($selRows) }}</strong> dari <strong>{{ $selKh['absent_count'] }}</strong> staff tidak masuk
                    </span>
                    <button type="button" wire:click="closeKorhubAbsenceModal" class="wf-btn">Tutup</button>
                </div>
            </div>
        </div>
    @endif
@endif
