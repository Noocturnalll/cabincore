{{-- Status Monitoring Tabs & Daftar Defect / Pengerjaan --}}
<div wire:key="ach-section-timeline" id="aircraft-defect-timeline" style="margin-bottom: 1.25rem;">
    <div class="wf-tabs" role="tablist" style="margin-bottom: 1rem;">
        <button type="button" wire:click="setDetailTab('all')" class="wf-tab {{ $activeTab === 'all' ? 'on' : '' }}">
            Semua
            <span class="wf-tab-count">{{ $detailStats['all'] }}</span>
        </button>
        <button type="button" wire:click="setDetailTab('open')" class="wf-tab {{ $activeTab === 'open' ? 'on' : '' }}">
            Open
            <span class="wf-tab-count" style="{{ $detailStats['open'] > 0 && $activeTab !== 'open' ? 'background: rgba(245, 158, 11, 0.2); color: #d97706;' : '' }}">
                {{ $detailStats['open'] }}
            </span>
        </button>
        <button type="button" wire:click="setDetailTab('closed')" class="wf-tab {{ $activeTab === 'closed' ? 'on' : '' }}">
            Closed
            <span class="wf-tab-count">{{ $detailStats['closed'] }}</span>
        </button>
        <button type="button" wire:click="setDetailTab('findings')" class="wf-tab {{ $activeTab === 'findings' ? 'on' : '' }}">
            Findings
            <span class="wf-tab-count">{{ $detailStats['findings'] }}</span>
        </button>
        <button type="button" wire:click="setDetailTab('nsrdi_open')" class="wf-tab {{ $activeTab === 'nsrdi_open' ? 'on' : '' }}">
            NSRDI Open
            <span class="wf-tab-count" style="{{ $detailStats['nsrdi_open'] > 0 && $activeTab !== 'nsrdi_open' ? 'background: rgba(245, 158, 11, 0.2); color: #d97706;' : '' }}">
                {{ $detailStats['nsrdi_open'] }}
            </span>
            @if(($detailStats['nsrdi_open_man_hours'] ?? 0) > 0)
                <span class="wf-tab-count" style="background: rgba(53, 91, 245, 0.12); color: var(--cbm-blue);">
                    {{ rtrim(rtrim(number_format((float) $detailStats['nsrdi_open_man_hours'], 2, '.', ''), '0'), '.') }} MH
                </span>
            @endif
        </button>
        <button type="button" wire:click="setDetailTab('cml_open')" class="wf-tab {{ $activeTab === 'cml_open' ? 'on' : '' }}">
            CML Open
            <span class="wf-tab-count" style="{{ $detailStats['cml_open'] > 0 && $activeTab !== 'cml_open' ? 'background: rgba(245, 158, 11, 0.2); color: #d97706;' : '' }}">
                {{ $detailStats['cml_open'] }}
            </span>
            @if(($detailStats['cml_open_man_hours'] ?? 0) > 0)
                <span class="wf-tab-count" style="background: rgba(53, 91, 245, 0.12); color: var(--cbm-blue);">
                    {{ rtrim(rtrim(number_format((float) $detailStats['cml_open_man_hours'], 2, '.', ''), '0'), '.') }} MH
                </span>
            @endif
        </button>
    </div>

    {{-- Detail Table Card --}}
    <div class="mod-card">
        <div class="mod-toolbar">
            <div class="mod-filters" style="align-items: center; flex-wrap: wrap;">
                <div class="mod-field mod-field-search ach-search-field">
                    <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd"/></svg>
                    <input type="text" wire:model.live.debounce.250ms="detailSearch" placeholder="Cari No. Doc, deskripsi, station, teknisi..." class="mod-search-input">
                </div>

                <select wire:model.live="detailModule" class="cbm-select-control">
                    <option value="">Semua Modul</option>
                    @foreach($detailModules as $modOpt)
                        <option value="{{ $modOpt }}">{{ $modOpt }}</option>
                    @endforeach
                </select>

                <select wire:model.live="detailStation" class="cbm-select-control">
                    <option value="">Semua Station</option>
                    @foreach($detailStations as $staOpt)
                        <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                    @endforeach
                </select>

                @if($detailSeat !== '')
                    <span class="ach-sta-chip" style="background: var(--cbm-blue); color: #fff;">
                        Kursi: {{ $detailSeat }}
                        <button type="button" wire:click="$set('detailSeat', '')" style="background:transparent;border:none;color:#fff;cursor:pointer;margin-left:0.25rem;">&times;</button>
                    </span>
                @elseif($detailZone !== '')
                    <span class="ach-sta-chip" style="background: var(--cbm-blue); color: #fff;">
                        Zona: {{ strtoupper($detailZone) }}
                        <button type="button" wire:click="$set('detailZone', '')" style="background:transparent;border:none;color:#fff;cursor:pointer;margin-left:0.25rem;">&times;</button>
                    </span>
                @endif

                @if($detailExteriorArea !== '')
                    <span class="ach-sta-chip" style="background: var(--cbm-blue); color: #fff;">
                        Eksterior: {{ strtoupper(str_replace('_', ' ', $detailExteriorArea)) }}
                        <button type="button" wire:click="resetExteriorLocation" style="background:transparent;border:none;color:#fff;cursor:pointer;margin-left:0.25rem;">&times;</button>
                    </span>
                @elseif($detailExteriorGroup !== '')
                    <span class="ach-sta-chip" style="background: var(--cbm-blue); color: #fff;">
                        Grup Eksterior: {{ strtoupper(str_replace('_', ' ', $detailExteriorGroup)) }}
                        <button type="button" wire:click="resetExteriorLocation" style="background:transparent;border:none;color:#fff;cursor:pointer;margin-left:0.25rem;">&times;</button>
                    </span>
                @endif

                @if($detailSearch !== '' || $detailModule !== '' || $detailStation !== '' || $detailZone !== '' || $detailSeat !== '' || $detailExteriorGroup !== '' || $detailExteriorArea !== '')
                    <button type="button" wire:click="resetDetailFilters" class="wf-btn wf-btn-xs">
                        Reset Filter
                    </button>
                @endif
            </div>

            <div class="mod-meta" style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                <span class="mod-record-count">
                    {{ number_format($detailTimeline->count()) }} Record
                </span>
                @if(($detailStats['filtered_man_hours'] ?? 0) > 0)
                    <span class="mod-record-count" style="background: rgba(53, 91, 245, 0.1); color: var(--cbm-blue);">
                        {{ rtrim(rtrim(number_format((float) $detailStats['filtered_man_hours'], 2, '.', ''), '0'), '.') }} MH
                    </span>
                @endif
            </div>
        </div>

        <div class="mod-table-wrap mcard-desktop-table">
            <table class="mod-table mod-table-nosticky">
                <thead>
                    <tr>
                        <th style="width: 8rem;">TANGGAL</th>
                        <th style="width: 12rem;">SUMBER &amp; MODUL</th>
                        <th>DEFECT</th>
                        <th style="width: 11rem;">STATION &amp; RESOLUTION</th>
                        <th style="width: 12rem;">INSPECTOR / TECHNICIAN</th>
                        <th style="text-align: center; width: 6.5rem;">STATUS</th>
                        <th style="text-align: center; width: 5.5rem;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($detailTimeline as $idx => $item)
                        @php
                            $isOpen = $item['state'] === 'open';
                            $isHold = str_contains($item['status'], 'HOLD') || str_contains($item['status'], 'DELAY');
                            $statusClass = ! $isOpen ? 'ach-status-closed' : ($isHold ? 'ach-status-hold' : 'ach-status-open');
                            $src = $item['source_type'] ?? 'daily';
                            $srcLabel = $item['source_label'] ?? 'Daily Report';
                        @endphp
                        <tr wire:key="det-{{ $selectedReg }}-{{ $activeTab }}-{{ $idx }}" wire:click="openJobDetail({{ $idx }})" class="ach-detail-row {{ $isOpen ? 'ach-row-open' : '' }}" style="cursor: pointer;">
                            {{-- Tanggal --}}
                            <td style="white-space: nowrap;">
                                <div style="font-weight: 700; color: var(--cbm-text);">{{ $item['date_display'] }}</div>
                                <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">{{ $item['time_meta'] }}</div>
                            </td>

                            {{-- Sumber & Modul Ref --}}
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                    <span class="ach-src-pill ach-src-{{ $src }}">
                                        {{ $srcLabel }}
                                    </span>
                                    <span class="ach-mod-pill ach-mod-{{ $item['module'] }}">{{ $item['module'] }}</span>
                                    <span style="font-family: monospace; font-size: 0.76rem; font-weight: 700; color: var(--cbm-blue);">{{ $item['doc_no'] }}</span>
                                    @if(!empty($item['photos']))
                                        <button
                                            type="button"
                                            wire:click.stop="openPhotoPreview('{{ $item['photos'][0]['url'] }}', '{{ addslashes($item['photos'][0]['label'] . ' — ' . $item['doc_no']) }}')"
                                            class="ach-photo-chip"
                                            title="Lihat bukti foto"
                                        >
                                            <svg style="width:0.72rem;height:0.72rem;" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M1 8a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 018.07 3h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0016.07 6H17a2 2 0 012 2v7a2 2 0 01-2 2H3a2 2 0 01-2-2V8zm13.5 3a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM10 14a2.5 2.5 0 100-5 2.5 2.5 0 000 5z" clip-rule="evenodd"/>
                                            </svg>
                                            <span>{{ count($item['photos']) }} Foto</span>
                                        </button>
                                    @endif
                                </div>
                                <div style="font-size: 0.71rem; color: var(--cbm-text-muted); margin-top: 0.2rem;">
                                    {{ $item['category'] }}
                                </div>
                            </td>

                            {{-- Defect --}}
                            <td style="white-space: normal; min-width: 17rem; max-width: 26rem;">
                                <div style="font-weight: 600; color: var(--cbm-text); line-height: 1.45;">
                                    {{ $item['description'] }}
                                </div>
                                @if(!empty($item['seat_no']) || (!empty($item['cabin_zone']) && $item['cabin_zone'] !== 'general'))
                                    <div style="margin-top: 0.2rem; display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                        @if(!empty($item['seat_no']))
                                            <span class="ach-sta-chip" style="font-size: 0.65rem; padding: 0.08rem 0.38rem; background: rgba(53, 91, 245, 0.1); color: var(--cbm-blue);">
                                                Kursi {{ $item['seat_no'] }}
                                            </span>
                                        @endif
                                        @if(!empty($item['cabin_component_label']))
                                            <span style="font-size: 0.68rem; font-weight: 700; color: var(--cbm-text);">
                                                &bull; {{ $item['cabin_component_label'] }}
                                            </span>
                                        @elseif(!empty($item['cabin_zone_label']))
                                            <span style="font-size: 0.68rem; color: var(--cbm-text-muted);">
                                                &bull; {{ $item['cabin_zone_label'] }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                                @if(!empty($item['remarks']))
                                    <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.22rem;">
                                        Note: {{ $item['remarks'] }}
                                    </div>
                                @endif
                                @if(!empty($item['pdf_url']))
                                    <div style="margin-top: 0.3rem;" x-on:click.stop>
                                        <a href="{{ $item['pdf_url'] }}" target="_blank" style="font-size: 0.71rem; font-weight: 700; color: var(--cbm-blue); text-decoration: none;">
                                            Laporan PDF &rarr;
                                        </a>
                                    </div>
                                @endif
                            </td>

                            {{-- Station & Resolution --}}
                            <td>
                                @if($isOpen)
                                    <div style="display: flex; align-items: center; gap: 0.3rem;">
                                        <button
                                            type="button"
                                            wire:click.stop="selectStation('{{ $item['found_station'] ?? $item['station'] }}')"
                                            class="ach-sta-chip ach-sta-filter-chip {{ $detailStation === ($item['found_station'] ?? $item['station']) ? 'is-active' : '' }}"
                                            style="border-color: #f59e0b; color: #d97706;"
                                            title="Filter station"
                                        >
                                            {{ $item['found_station'] ?? $item['station'] }}
                                        </button>
                                    </div>
                                    <div style="font-size: 0.69rem; color: #d97706; margin-top: 0.2rem; font-weight: 600;">
                                        Open &bull; Pending
                                    </div>
                                @else
                                    <div style="display: flex; align-items: center; gap: 0.3rem;">
                                        <button
                                            type="button"
                                            wire:click.stop="selectStation('{{ $item['resolved_station'] ?? $item['station'] }}')"
                                            class="ach-sta-chip ach-sta-filter-chip {{ $detailStation === ($item['resolved_station'] ?? $item['station']) ? 'is-active' : '' }}"
                                            style="border-color: rgba(16, 185, 129, 0.4); color: #10b981;"
                                            title="Filter station"
                                        >
                                            {{ $item['resolved_station'] ?? $item['station'] }}
                                        </button>
                                    </div>
                                    <div style="font-size: 0.69rem; color: #10b981; margin-top: 0.2rem; font-weight: 600;">
                                        Solved at {{ $item['resolved_station'] ?? $item['station'] }}
                                    </div>
                                @endif
                                @if(!empty($item['korhub']))
                                    <div style="font-size: 0.67rem; color: var(--cbm-text-muted); margin-top: 0.1rem;">
                                        {{ $item['korhub'] }}
                                    </div>
                                @endif
                            </td>

                            {{-- Inspector / Technician --}}
                            <td style="white-space: normal; min-width: 12rem;">
                                @if(!empty($item['performers']))
                                    <div class="ach-person-list">
                                        @foreach($item['performers'] as $person)
                                            <div class="ach-person-row">
                                                @if(!empty($person['name']))
                                                    <span class="ach-person-name">{{ $person['name'] }}</span>
                                                @endif
                                                @if(!empty($person['nik']))
                                                    <span class="ach-person-nik">{{ $person['nik'] }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span style="color: var(--cbm-text-muted); font-size: 0.78rem;">&mdash;</span>
                                @endif
                                @if(!empty($item['manpower_meta']))
                                    <div style="font-size: 0.69rem; color: var(--cbm-text-muted); margin-top: 0.22rem;">
                                        {{ $item['manpower_meta'] }}
                                    </div>
                                @endif
                                @if(!empty($item['man_hour']) && (float) $item['man_hour'] > 0)
                                    <div style="margin-top: 0.22rem;">
                                        <span style="display: inline-block; font-size: 0.66rem; font-weight: 700; padding: 0.08rem 0.4rem; border-radius: 999px; background: rgba(53, 91, 245, 0.1); color: var(--cbm-blue);">
                                            {{ rtrim(rtrim(number_format((float) $item['man_hour'], 2, '.', ''), '0'), '.') }} MH
                                        </span>
                                    </div>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td style="text-align: center;">
                                <span class="ach-status-pill {{ $statusClass }}">
                                    @if($isOpen)
                                        <span class="ach-dot-live"></span>
                                    @endif
                                    {{ $item['status'] }}
                                </span>
                            </td>

                            {{-- Aksi --}}
                            <td style="text-align: center;">
                                <button type="button" wire:click.stop="openJobDetail({{ $idx }})" class="ach-inspect-mini-btn" title="Lihat Rincian">
                                    <span>Detail</span>
                                    <svg style="width:0.7rem;height:0.7rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd"/></svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr wire:key="det-empty">
                            <td colspan="7">
                                <div class="mod-empty">
                                    @if($activeTab === 'nsrdi_open')
                                        <div class="mod-empty-title">Tidak ada item NSRDI Open untuk {{ $selectedReg }}</div>
                                        <div class="mod-empty-sub">Semua item NSRDI pada pesawat ini sudah berstatus Closed.</div>
                                    @elseif($activeTab === 'cml_open')
                                        <div class="mod-empty-title">Tidak ada item CML Open untuk {{ $selectedReg }}</div>
                                        <div class="mod-empty-sub">Semua temuan CML pada pesawat ini sudah berstatus Closed.</div>
                                    @elseif($activeTab === 'open')
                                        <div class="mod-empty-title">Tidak ada item Open untuk {{ $selectedReg }}</div>
                                        <div class="mod-empty-sub">Semua pengerjaan dan findings tercatat sudah Closed.</div>
                                    @else
                                        <div class="mod-empty-title">Belum ada data pada filter ini</div>
                                        <div class="mod-empty-sub">Ubah filter modul, station, zona denah, atau rentang waktu.</div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Expandable Bento Cards for Detail Timeline --}}
        <div class="mcard-mobile-list" aria-label="Daftar kartu riwayat defect pesawat">
            @forelse($detailTimeline as $idx => $item)
                @php
                    $isOpen = $item['state'] === 'open';
                    $isHold = str_contains($item['status'], 'HOLD') || str_contains($item['status'], 'DELAY');
                    $statusClass = ! $isOpen ? 'ach-status-closed' : ($isHold ? 'ach-status-hold' : 'ach-status-open');
                    $src = $item['source_type'] ?? 'daily';
                    $srcLabel = $item['source_label'] ?? 'Daily Report';
                    $activeSta = $isOpen ? ($item['found_station'] ?? $item['station']) : ($item['resolved_station'] ?? $item['station']);
                    $locDesc = collect([
                        ! empty($item['seat_no']) ? 'Kursi '.$item['seat_no'] : null,
                        $item['cabin_component_label'] ?? ($item['cabin_zone_label'] ?? null),
                    ])->filter()->implode(' · ');
                @endphp
                <x-mobile.card wire:key="det-card-{{ $selectedReg }}-{{ $activeTab }}-{{ $idx }}">
                    <x-slot:eyebrow>
                        <span>{{ $item['date_display'] }}</span>
                        <span class="ach-src-pill ach-src-{{ $src }}">{{ $srcLabel }}</span>
                        <span class="ach-mod-pill ach-mod-{{ $item['module'] }}">{{ $item['module'] }}</span>
                        <code>{{ $item['doc_no'] }}</code>
                    </x-slot:eyebrow>

                    <x-slot:title>{{ $item['description'] }}</x-slot:title>

                    <x-slot:subtitle>
                        {{ $isOpen ? 'Open · Pending di '.$activeSta : 'Solved at '.$activeSta }}{{ $locDesc !== '' ? ' · '.$locDesc : '' }}
                    </x-slot:subtitle>

                    <x-slot:badge>
                        <span class="ach-status-pill {{ $statusClass }}">
                            @if($isOpen)
                                <span class="ach-dot-live"></span>
                            @endif
                            {{ $item['status'] }}
                        </span>
                    </x-slot:badge>

                    <x-slot:summary>
                        <div class="mcard-stat">
                            <span class="mcard-stat-k">Station</span>
                            <span class="mcard-stat-v">{{ $activeSta ?: '-' }}</span>
                        </div>
                        <div class="mcard-stat">
                            <span class="mcard-stat-k">Waktu</span>
                            <span class="mcard-stat-v">{{ $item['time_meta'] ?: '-' }}</span>
                        </div>
                        @if(!empty($item['man_hour']) && (float) $item['man_hour'] > 0)
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Man Hour</span>
                                <span class="mcard-stat-v">{{ rtrim(rtrim(number_format((float) $item['man_hour'], 2, '.', ''), '0'), '.') }} MH</span>
                            </div>
                        @endif
                    </x-slot:summary>

                    <dl class="mcard-dl">
                        <div class="mcard-kv">
                            <dt class="mcard-k">Kategori</dt>
                            <dd class="mcard-v">{{ $item['category'] ?: '-' }}</dd>
                        </div>
                        @if(!empty($item['korhub']))
                            <div class="mcard-kv">
                                <dt class="mcard-k">Korhub</dt>
                                <dd class="mcard-v">{{ $item['korhub'] }}</dd>
                            </div>
                        @endif
                        <div class="mcard-kv mcard-dl-full">
                            <dt class="mcard-k">Teknisi / Inspector</dt>
                            <dd class="mcard-v">
                                @if(!empty($item['performers']))
                                    <div class="ach-person-list">
                                        @foreach($item['performers'] as $person)
                                            <div class="ach-person-row">
                                                @if(!empty($person['name']))
                                                    <span class="ach-person-name">{{ $person['name'] }}</span>
                                                @endif
                                                @if(!empty($person['nik']))
                                                    <span class="ach-person-nik">{{ $person['nik'] }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    &mdash;
                                @endif
                            </dd>
                        </div>
                        @if(!empty($item['remarks']))
                            <div class="mcard-kv mcard-dl-full">
                                <dt class="mcard-k">Catatan</dt>
                                <dd class="mcard-v">{{ $item['remarks'] }}</dd>
                            </div>
                        @endif
                        @if(!empty($item['pdf_url']))
                            <div class="mcard-kv mcard-dl-full">
                                <dt class="mcard-k">Dokumen</dt>
                                <dd class="mcard-v">
                                    <a href="{{ $item['pdf_url'] }}" target="_blank" style="font-weight: 700; color: var(--cbm-blue); text-decoration: none;">Buka Laporan PDF &rarr;</a>
                                </dd>
                            </div>
                        @endif
                    </dl>

                    <x-slot:actions>
                        <button type="button" wire:click="openJobDetail({{ $idx }})" class="ach-inspect-mini-btn">
                            <span>Detail</span>
                            <svg style="width:0.7rem;height:0.7rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd"/></svg>
                        </button>
                        @if(!empty($item['photos']))
                            <button
                                type="button"
                                wire:click="openPhotoPreview('{{ $item['photos'][0]['url'] }}', '{{ addslashes($item['photos'][0]['label'] . ' — ' . $item['doc_no']) }}')"
                                class="ach-photo-chip"
                            >
                                <span>{{ count($item['photos']) }} Foto</span>
                            </button>
                        @endif
                    </x-slot:actions>
                </x-mobile.card>
            @empty
                <div class="mcard-empty">
                    @if($activeTab === 'nsrdi_open')
                        <div class="mod-empty-title">Tidak ada item NSRDI Open untuk {{ $selectedReg }}</div>
                        <div class="mod-empty-sub">Semua item NSRDI pada pesawat ini sudah berstatus Closed.</div>
                    @elseif($activeTab === 'cml_open')
                        <div class="mod-empty-title">Tidak ada item CML Open untuk {{ $selectedReg }}</div>
                        <div class="mod-empty-sub">Semua temuan CML pada pesawat ini sudah berstatus Closed.</div>
                    @elseif($activeTab === 'open')
                        <div class="mod-empty-title">Tidak ada item Open untuk {{ $selectedReg }}</div>
                        <div class="mod-empty-sub">Semua pengerjaan dan findings tercatat sudah Closed.</div>
                    @else
                        <div class="mod-empty-title">Belum ada data pada filter ini</div>
                        <div class="mod-empty-sub">Ubah filter modul, station, zona denah, atau rentang waktu.</div>
                    @endif
                </div>
            @endforelse
        </div>
    </div>
</div>
