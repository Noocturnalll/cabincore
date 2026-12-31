@php
    $rs = $resignSummary ?? [];
    $rsAll = $rs['all_items'] ?? [];
    $rsFiltered = $rs['filtered_items'] ?? [];
    $rsPreview = $rs['preview_items'] ?? [];
    $rsMonths = $rs['by_month'] ?? [];
    $rsStations = $rs['by_station'] ?? [];
    $rsDivisions = $rs['by_division'] ?? [];
    $rsTopDiv = $rsDivisions[0] ?? null;
    $rsModalList = $resignModalRows ?? [];
    $rsTotalAll = (int) ($rs['total_all'] ?? 0);
    $rsFilteredCount = count($rsFiltered);
    $rsStaCount = count($rsStations);
@endphp

<section class="mod-card mod-card-accent-blue wf-res-section" aria-label="Monitoring Karyawan Resign">
    {{-- Header & Period Controls --}}
    <div class="wf-kh-head">
        <div>
            <div class="wf-kh-title-row">
                <strong class="wf-kh-title">Monitoring Karyawan Resign</strong>
                <span class="wf-badge {{ $rsTotalAll > 0 ? 'wf-badge-danger' : 'wf-badge-approved' }}">
                    {{ number_format($rsTotalAll) }} Karyawan Resign
                </span>
                @if($rsTotalAll > 0 && ($rs['latest_resign_label'] ?? '-') !== '-')
                    <span class="wf-cal-stat-chip wf-cal-stat-blue">
                        Resign Terbaru: {{ $rs['latest_resign_label'] }}
                    </span>
                @endif
            </div>
            <div class="wf-kh-card-meta" style="margin-top:.32rem;">
                Ringkasan jumlah, tanggal resign, sebaran STA/Korhub, masa kerja, dan alasan resign karyawan.
            </div>
        </div>

        <div class="wf-kh-controls">
            <button
                type="button"
                wire:click="setResignPeriod('all')"
                wire:loading.attr="disabled"
                class="wf-btn wf-btn-xs {{ $resignPeriod === 'all' ? 'wf-btn-primary' : '' }}"
            >
                Semua
            </button>
            <button
                type="button"
                wire:click="setResignPeriod('month')"
                wire:loading.attr="disabled"
                class="wf-btn wf-btn-xs {{ $resignPeriod === 'month' ? 'wf-btn-primary' : '' }}"
            >
                Per Bulan
            </button>
            <button
                type="button"
                wire:click="setResignPeriod('year')"
                wire:loading.attr="disabled"
                class="wf-btn wf-btn-xs {{ $resignPeriod === 'year' ? 'wf-btn-primary' : '' }}"
            >
                Tahun {{ $rs['current_year'] ?? now()->format('Y') }}
            </button>
            @if($resignPeriod === 'month')
                <input
                    type="month"
                    wire:model.live="resignMonth"
                    max="{{ $resignMaxMonth }}"
                    class="cbm-form-input"
                    style="width:auto;padding:.22rem .5rem;font-size:.8rem;"
                    aria-label="Pilih bulan resign"
                >
            @endif
            <button
                type="button"
                wire:click="openResignModal()"
                class="wf-btn wf-btn-xs"
            >
                Lihat Detail Modal
            </button>
            <a
                href="{{ route('hr.employees', array_filter(['station' => $exportStation, 'status' => 'Resign'])) }}"
                wire:navigate
                class="wf-btn wf-btn-xs"
            >
                Database Karyawan &rarr;
            </a>
        </div>
    </div>

    {{-- 4 Interactive Hover-Lift Summary Cards --}}
    <div class="wf-res-grid">
        <button
            type="button"
            wire:click="openResignModal('', '')"
            class="wf-res-card"
            aria-label="Lihat semua karyawan resign"
        >
            <span class="wf-res-card-label">Total Resign</span>
            <span class="wf-res-card-val">{{ number_format($rsTotalAll) }}</span>
            <span class="wf-res-card-sub">
                PKWTT: {{ number_format($rs['pkwtt_count'] ?? 0) }} &middot; PKWT: {{ number_format($rs['pkwt_count'] ?? 0) }} &middot; {{ $rsStaCount }} STA terdampak
            </span>
            <span class="wf-res-card-foot">
                <span>Klik untuk lihat detail</span>
                <span>&rarr;</span>
            </span>
        </button>

        <button
            type="button"
            wire:click="openResignModal('{{ $rs['current_month_ym'] ?? now()->format('Y-m') }}', '')"
            class="wf-res-card"
            aria-label="Lihat karyawan resign bulan ini"
        >
            <span class="wf-res-card-label">Resign Bulan Ini</span>
            <span class="wf-res-card-val">{{ number_format($rs['current_month_count'] ?? 0) }}</span>
            <span class="wf-res-card-sub">
                {{ $rs['current_month_label'] ?? '-' }}
                @if(($rs['latest_resign_label'] ?? '-') !== '-')
                    &middot; Terbaru: {{ $rs['latest_resign_label'] }}
                @endif
            </span>
            <span class="wf-res-card-foot">
                <span>Lihat bulan ini</span>
                <span>&rarr;</span>
            </span>
        </button>

        <button
            type="button"
            wire:click="openResignModal('', '')"
            class="wf-res-card"
            aria-label="Lihat karyawan resign tahun ini"
        >
            <span class="wf-res-card-label">Resign Tahun {{ $rs['current_year'] ?? now()->format('Y') }}</span>
            <span class="wf-res-card-val">{{ number_format($rs['current_year_count'] ?? 0) }}</span>
            <span class="wf-res-card-sub">
                Puncak: {{ $rs['peak_month_label'] ?? '-' }}
            </span>
            <span class="wf-res-card-foot">
                <span>Klik untuk analisis</span>
                <span>&rarr;</span>
            </span>
        </button>

        <button
            type="button"
            wire:click="openResignModal('', '')"
            class="wf-res-card"
            aria-label="Lihat sebaran STA dan divisi karyawan resign"
        >
            <span class="wf-res-card-label">Sebaran STA &amp; Divisi</span>
            @if(!empty($rsStations))
                <div class="wf-kh-sta-wrap" style="margin-top:.15rem;">
                    @foreach(array_slice($rsStations, 0, 5) as $stRow)
                        <span class="wf-kh-sta-pill is-affected">
                            {{ $stRow['code'] }} ({{ $stRow['count'] }})
                        </span>
                    @endforeach
                    @if(count($rsStations) > 5)
                        <span class="wf-kh-sta-pill">+{{ count($rsStations) - 5 }}</span>
                    @endif
                </div>
            @else
                <span class="wf-res-card-val" style="font-size:1.15rem;color:var(--cbm-text-sub);">Nihil</span>
            @endif
            <span class="wf-res-card-sub">
                @if($rsTopDiv)
                    Terbanyak: {{ $rsTopDiv['name'] }} ({{ $rsTopDiv['count'] }})
                @else
                    Belum ada catatan resign
                @endif
            </span>
            <span class="wf-res-card-foot">
                <span>Filter per STA</span>
                <span>&rarr;</span>
            </span>
        </button>
    </div>

    {{-- Monthly Timeline Strip --}}
    @if(!empty($rsMonths))
        <div class="wf-res-timeline">
            <span class="wf-res-timeline-label">Rekap Kapan Resign:</span>
            @foreach($rsMonths as $mRow)
                <button
                    type="button"
                    wire:click="openResignModal('{{ $mRow['ym'] }}', '')"
                    class="wf-btn wf-btn-xs"
                >
                    {{ $mRow['label'] }} ({{ $mRow['count'] }})
                </button>
            @endforeach
        </div>
    @endif

    {{-- Compact Preview Table (Desktop) --}}
    <div class="mod-table-wrap mcard-desktop-table">
        <table class="mod-table">
            <caption class="visually-hidden">Ringkasan karyawan resign terbaru beserta tanggal dan alasannya</caption>
            <thead>
                <tr>
                    <th scope="col" style="width:11rem;">TANGGAL RESIGN</th>
                    <th scope="col">STAFF (NAMA &amp; NIK)</th>
                    <th scope="col" style="width:8.5rem;">STA &amp; KORHUB</th>
                    <th scope="col">DIVISI / JABATAN</th>
                    <th scope="col" style="width:7.5rem;">KONTRAK</th>
                    <th scope="col">ALASAN RESIGN</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rsPreview as $idx => $item)
                    <tr wire:key="res-prev-{{ $item['nik'] }}-{{ $idx }}">
                        <td style="white-space:nowrap;">
                            <div style="font-weight:800;color:var(--cbm-text);">{{ $item['resign_date_label'] }}</div>
                            @if($item['relative_label'] !== '')
                                <span class="wf-badge wf-badge-neutral" style="font-size:.66rem;padding:.08rem .4rem;margin-top:.15rem;">
                                    {{ $item['relative_label'] }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <div style="font-weight:800;color:var(--cbm-text);">{{ $item['name'] }}</div>
                            <div class="mod-subtitle"><code>{{ $item['nik'] }}</code></div>
                        </td>
                        <td>
                            <span class="wf-kh-sta-pill is-affected">{{ $item['station'] }}</span>
                            @if($item['korhub'] !== '-')
                                <div style="font-size:.72rem;color:var(--cbm-text-sub);margin-top:.15rem;">{{ $item['korhub'] }}</div>
                            @endif
                        </td>
                        <td class="mod-subtitle">
                            <div>{{ $item['division'] }}</div>
                            <div style="font-size:.74rem;color:var(--cbm-text-sub);">{{ $item['position'] }}</div>
                        </td>
                        <td>
                            <span class="wf-badge wf-badge-neutral">{{ $item['contract_type'] }}</span>
                        </td>
                        <td>
                            @if($item['reason'] !== '')
                                <div style="color:var(--cbm-text);font-size:.82rem;line-height:1.4;">{{ $item['reason'] }}</div>
                            @else
                                <span class="mod-subtitle" style="font-style:italic;">Belum ada keterangan</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="mod-subtitle" style="text-align:center;padding:1.35rem;">
                            @if($resignPeriod === 'month')
                                Tidak ada karyawan resign pada periode {{ $rs['selected_month_label'] ?? $resignMonth }}.
                            @elseif($resignPeriod === 'year')
                                Tidak ada karyawan resign pada tahun {{ $rs['current_year'] ?? now()->format('Y') }}.
                            @else
                                Tidak ada karyawan berstatus resign pada cakupan station ini.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Card Fallback (Preview) --}}
    <div class="mcard-mobile-list mcard-compact" aria-label="Kartu ringkasan karyawan resign">
        @forelse($rsPreview as $idx => $item)
            <x-mobile.card wire:key="mcard-res-prev-{{ $item['nik'] }}-{{ $idx }}" tone="danger">
                <x-slot:eyebrow>
                    <span class="mcard-chip">{{ $item['station'] }}</span>
                    <code>{{ $item['nik'] }}</code>
                    <span>{{ $item['resign_date_label'] }}</span>
                </x-slot:eyebrow>
                <x-slot:title>{{ $item['name'] }}</x-slot:title>
                <x-slot:subtitle>{{ $item['division'] }} &middot; {{ $item['position'] }}</x-slot:subtitle>
                <x-slot:badge>
                    <span class="wf-badge wf-badge-neutral">{{ $item['contract_type'] }}</span>
                </x-slot:badge>
                <div class="mcard-dl">
                    <div class="mcard-kv mcard-dl-full">
                        <span class="mcard-k">Alasan Resign</span>
                        <span class="mcard-v">{{ $item['reason'] !== '' ? $item['reason'] : 'Belum ada keterangan' }}</span>
                    </div>
                </div>
            </x-mobile.card>
        @empty
            <div class="mcard-empty">Tidak ada karyawan resign pada periode ini.</div>
        @endforelse
    </div>

    @if($rsFilteredCount > 5)
        <div class="wf-res-preview-foot">
            <span class="mod-subtitle">
                Menampilkan <strong>5</strong> terbaru dari <strong>{{ number_format($rsFilteredCount) }}</strong> karyawan resign
            </span>
            <button type="button" wire:click="openResignModal()" class="wf-btn wf-btn-xs wf-btn-primary">
                Lihat Semua {{ number_format($rsFilteredCount) }} Karyawan Resign &rarr;
            </button>
        </div>
    @endif
</section>

{{-- Resign Detail Modal --}}
@if($showResignModal)
    <div
        class="wf-modal-backdrop"
        style="overscroll-behavior:contain;"
        x-data
        x-on:keydown.escape.window="$wire.closeResignModal()"
        wire:click.self="closeResignModal"
    >
        <div class="wf-modal wf-kh-modal" role="dialog" aria-modal="true" aria-labelledby="wf-res-modal-title">
            {{-- Modal Header --}}
            <div class="wf-kh-modal-head">
                <div>
                    <h3 id="wf-res-modal-title" style="margin:0;font-family:'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif;font-size:1.1rem;font-weight:800;color:var(--cbm-text);">
                        Detail Karyawan Resign
                    </h3>
                    <div class="mod-subtitle" style="margin-top:.18rem;">
                        Total {{ number_format($rsTotalAll) }} karyawan resign
                        @if($exportStation !== '')
                            &middot; Station: {{ $exportStation }}
                        @else
                            &middot; Semua Station dalam cakupan akses
                        @endif
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="closeResignModal"
                    class="wf-btn"
                    aria-label="Tutup modal detail resign"
                >
                    &times;
                </button>
            </div>

            {{-- Analysis KPI Strip --}}
            <div class="wf-kh-kpi-strip">
                <div class="wf-kh-kpi-tile">
                    <div class="wf-kh-kpi-label">Total Resign</div>
                    <div class="wf-kh-kpi-val">{{ number_format($rsTotalAll) }}</div>
                </div>
                <div class="wf-kh-kpi-tile">
                    <div class="wf-kh-kpi-label">Bulan Ini</div>
                    <div class="wf-kh-kpi-val">{{ number_format($rs['current_month_count'] ?? 0) }}</div>
                </div>
                <div class="wf-kh-kpi-tile">
                    <div class="wf-kh-kpi-label">STA Terdampak</div>
                    <div class="wf-kh-kpi-val">{{ $rsStaCount }}</div>
                </div>
                <div class="wf-kh-kpi-tile">
                    <div class="wf-kh-kpi-label">Resign Terbaru</div>
                    <div class="wf-kh-kpi-val" style="font-size:1.05rem;">{{ $rs['latest_resign_label'] ?? '-' }}</div>
                </div>
            </div>

            {{-- Interactive Modal Filters --}}
            <div class="wf-kh-filters">
                @if(!empty($rsMonths))
                    <div class="wf-kh-filter-row">
                        <span class="wf-kh-filter-label">Bulan</span>
                        <button
                            type="button"
                            wire:click="$set('resignModalMonthFilter', '')"
                            class="wf-btn wf-btn-xs {{ $resignModalMonthFilter === '' ? 'wf-btn-primary' : '' }}"
                        >
                            Semua Bulan ({{ $rsTotalAll }})
                        </button>
                        @foreach($rsMonths as $mOpt)
                            <button
                                type="button"
                                wire:click="setResignModalMonthFilter('{{ $mOpt['ym'] }}')"
                                class="wf-btn wf-btn-xs {{ $resignModalMonthFilter === $mOpt['ym'] ? 'wf-btn-primary' : '' }}"
                            >
                                {{ $mOpt['label'] }} ({{ $mOpt['count'] }})
                            </button>
                        @endforeach
                    </div>
                @endif

                @if(!empty($rsStations))
                    <div class="wf-kh-filter-row">
                        <span class="wf-kh-filter-label">STA</span>
                        <button
                            type="button"
                            wire:click="$set('resignModalStaFilter', '')"
                            class="wf-btn wf-btn-xs {{ $resignModalStaFilter === '' ? 'wf-btn-primary' : '' }}"
                        >
                            Semua STA
                        </button>
                        @foreach($rsStations as $sOpt)
                            <button
                                type="button"
                                wire:click="setResignModalStaFilter('{{ $sOpt['code'] }}')"
                                class="wf-btn wf-btn-xs {{ $resignModalStaFilter === $sOpt['code'] ? 'wf-btn-primary' : '' }}"
                            >
                                {{ $sOpt['code'] }} ({{ $sOpt['count'] }})
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="wf-kh-filter-row">
                    <span class="wf-kh-filter-label">Cari</span>
                    <input
                        type="search"
                        wire:model.live.debounce.200ms="resignModalSearch"
                        class="cbm-form-input"
                        style="flex:1 1 16rem;max-width:26rem;padding:.3rem .65rem;font-size:.8rem;"
                        placeholder="Cari nama, NIK, STA, Korhub, divisi, atau alasan..."
                        aria-label="Cari karyawan resign"
                    >
                </div>
            </div>

            {{-- Full Sticky-Header Table (Desktop) --}}
            <div class="mod-table-wrap mcard-desktop-table wf-kh-table-scroll">
                <table class="mod-table">
                    <caption class="visually-hidden">Daftar lengkap karyawan resign</caption>
                    <thead>
                        <tr>
                            <th scope="col" style="width:2.5rem;">#</th>
                            <th scope="col" style="width:9.5rem;">TANGGAL RESIGN</th>
                            <th scope="col">STAFF (NAMA &amp; NIK)</th>
                            <th scope="col" style="width:8.5rem;">STA &amp; KORHUB</th>
                            <th scope="col">DIVISI / JABATAN</th>
                            <th scope="col" style="width:8.5rem;">KONTRAK / MASA KERJA</th>
                            <th scope="col">ALASAN RESIGN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rsModalList as $rIdx => $row)
                            <tr wire:key="res-modal-row-{{ $row['nik'] }}-{{ $rIdx }}">
                                <td><strong>{{ $rIdx + 1 }}</strong></td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:800;color:var(--cbm-text);">{{ $row['resign_date_label'] }}</div>
                                    @if($row['relative_label'] !== '')
                                        <span class="wf-badge wf-badge-neutral" style="font-size:.66rem;padding:.08rem .4rem;margin-top:.15rem;">
                                            {{ $row['relative_label'] }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight:800;color:var(--cbm-text);">{{ $row['name'] }}</div>
                                    <div class="mod-subtitle"><code>{{ $row['nik'] }}</code></div>
                                </td>
                                <td>
                                    <span class="wf-kh-sta-pill is-affected">{{ $row['station'] }}</span>
                                    @if($row['korhub'] !== '-')
                                        <div style="font-size:.72rem;color:var(--cbm-text-sub);margin-top:.15rem;">{{ $row['korhub'] }}</div>
                                    @endif
                                </td>
                                <td class="mod-subtitle">
                                    <div>{{ $row['division'] }}</div>
                                    <div style="font-size:.75rem;color:var(--cbm-text-sub);">{{ $row['position'] }}</div>
                                </td>
                                <td>
                                    <span class="wf-badge wf-badge-neutral">{{ $row['contract_type'] }}</span>
                                    <div style="font-size:.73rem;color:var(--cbm-text-sub);margin-top:.18rem;">{{ $row['tenure_label'] }}</div>
                                </td>
                                <td>
                                    @if($row['reason'] !== '')
                                        <div style="color:var(--cbm-text);font-size:.83rem;line-height:1.45;">{{ $row['reason'] }}</div>
                                    @else
                                        <span class="mod-subtitle" style="font-style:italic;">Belum ada keterangan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="mod-subtitle" style="text-align:center;padding:1.5rem;">
                                    @if($rsTotalAll === 0)
                                        Tidak ada karyawan berstatus resign pada cakupan ini.
                                    @else
                                        Tidak ada data yang cocok dengan filter pencarian saat ini.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Card Fallback (Modal) --}}
            <div class="mcard-mobile-list" style="max-height:46vh;overflow-y:auto;" aria-label="Daftar kartu detail karyawan resign">
                @forelse($rsModalList as $rIdx => $row)
                    <x-mobile.card wire:key="mcard-res-modal-{{ $row['nik'] }}-{{ $rIdx }}" tone="danger">
                        <x-slot:eyebrow>
                            <span class="mcard-chip">{{ $row['station'] }}</span>
                            <code>{{ $row['nik'] }}</code>
                            <span>{{ $row['resign_date_label'] }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $row['name'] }}</x-slot:title>
                        <x-slot:subtitle>{{ $row['division'] }} &middot; {{ $row['position'] }}</x-slot:subtitle>
                        <x-slot:badge>
                            <span class="wf-badge wf-badge-neutral">{{ $row['contract_type'] }}</span>
                        </x-slot:badge>
                        <div class="mcard-dl">
                            <div class="mcard-kv">
                                <span class="mcard-k">Korhub</span>
                                <span class="mcard-v">{{ $row['korhub'] }}</span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">Masa Kerja</span>
                                <span class="mcard-v">{{ $row['tenure_label'] }}</span>
                            </div>
                            <div class="mcard-kv mcard-dl-full">
                                <span class="mcard-k">Alasan Resign</span>
                                <span class="mcard-v">{{ $row['reason'] !== '' ? $row['reason'] : 'Belum ada keterangan' }}</span>
                            </div>
                        </div>
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">
                        {{ $rsTotalAll === 0 ? 'Tidak ada karyawan resign.' : 'Tidak ada data yang cocok dengan filter.' }}
                    </div>
                @endforelse
            </div>

            {{-- Modal Footer --}}
            <div class="wf-kh-modal-foot">
                <span class="mod-subtitle">
                    Menampilkan <strong>{{ count($rsModalList) }}</strong> dari <strong>{{ $rsTotalAll }}</strong> karyawan resign
                </span>
                <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                    <a
                        href="{{ route('hr.employees', array_filter(['station' => $exportStation, 'status' => 'Resign'])) }}"
                        wire:navigate
                        class="wf-btn"
                    >
                        Buka Employee Database &rarr;
                    </a>
                    <button type="button" wire:click="closeResignModal" class="wf-btn wf-btn-primary">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endif
