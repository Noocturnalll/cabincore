<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-purple">Aircraft Painting Data Bank</div>
            <div class="mod-title">Report of Aircraft Painting</div>
            <div class="mod-subtitle">Laporan aktivitas pengecatan pesawat (CML, NSRDIL, AFML, WO, DMI, MDDR, Jobcard) per Station &amp; Korhub.</div>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            @if(Route::has('modules.reporting'))
                <a href="{{ route('modules.reporting', ['division' => 'painting']) }}" wire:navigate class="mod-btn-primary" style="text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;">
                    + Input / Import Report Painting
                </a>
            @endif
            <button type="button" wire:click="openWaModal" class="mod-btn-primary" style="background:#238636;border-color:#2ea043;display:inline-flex;align-items:center;gap:.4rem;box-shadow:0 3px 10px rgba(35,134,54,.25);">
                Kirim Laporan WA
            </button>
            <button wire:click="exportExcel" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportExcel" style="display:inline-flex;align-items:center;justify-content:center;gap:.4rem;">
                <span wire:loading.remove wire:target="exportExcel">
                    Export Excel
                </span>
                <span wire:loading wire:target="exportExcel">
                    Mengexport...
                </span>
            </button>
        </div>
    </div>

    {{-- Main Card --}}
    <div class="mod-card mod-card-accent-purple">
        {{-- Sub-tabs --}}
        <div class="cbm-tabs" style="padding-top: 0.5rem;">
            <button type="button" wire:click="setTab('all-painting')" class="cbm-tab {{ $activeTab === 'all-painting' ? 'active' : '' }}">All Report Painting</button>
            <button type="button" wire:click="setTab('dja-painting')" class="cbm-tab {{ $activeTab === 'dja-painting' ? 'active' : '' }}">Schedule / DJA Painting</button>
            <button type="button" wire:click="setTab('unplanned-painting')" class="cbm-tab {{ $activeTab === 'unplanned-painting' ? 'active' : '' }}">Unschedule Painting</button>
            <button type="button" wire:click="setTab('afml-painting')" class="cbm-tab {{ $activeTab === 'afml-painting' ? 'active' : '' }}">AFML Painting</button>
            <button type="button" wire:click="setTab('summary')" class="cbm-tab {{ $activeTab === 'summary' ? 'active' : '' }}">Summary &amp; Rekap Korhub</button>
        </div>

        @if($heldCount > 0)
            <div class="mod-hint mod-hint-warn" style="margin:1rem 1.25rem 0;">
                <strong>{{ $heldCount }} log pengecatan DJA belum masuk arsip</strong>: sudah lewat cutoff tetapi masih Open tanpa code reason + remarks.
            </div>
        @endif

        {{-- Multi-Filter Toolbar --}}
        <div style="padding: 1rem 1.25rem 0.5rem;">
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap:.6rem; padding:.8rem; background:var(--cbm-nav-hover); border-radius:.65rem; border:1px solid var(--cbm-card-border);">
                <div style="grid-column: span 2 / span 2; min-width: 0;">
                    <label style="font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted); display:block; margin-bottom:.25rem;">Pencarian</label>
                    <input wire:model.live.debounce.300ms="search" type="search" placeholder="Reg, Doc No, Defect, Action, NIK MP..." style="width:100%; font-size:.8rem; padding:.38rem .65rem; border-radius:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); color:var(--cbm-text);" />
                </div>

                <div>
                    <label style="font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted); display:block; margin-bottom:.25rem;">Tanggal</label>
                    <input wire:model.live="dateFilter" type="date" style="width:100%; font-size:.8rem; padding:.36rem .55rem; border-radius:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); color:var(--cbm-text);" />
                </div>

                <div>
                    <label style="font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted); display:block; margin-bottom:.25rem;">Bulan</label>
                    <input wire:model.live="monthFilter" type="month" style="width:100%; font-size:.8rem; padding:.36rem .55rem; border-radius:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); color:var(--cbm-text);" />
                </div>

                <div>
                    <label style="font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted); display:block; margin-bottom:.25rem;">Korhub</label>
                    <select wire:model.live="korhubFilter" style="width:100%; font-size:.8rem; padding:.38rem .55rem; border-radius:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); color:var(--cbm-text);">
                        <option value="">Semua Korhub</option>
                        @foreach($korhubOptions as $kh)
                            <option value="{{ $kh }}">{{ $kh }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label style="font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted); display:block; margin-bottom:.25rem;">Station</label>
                    <select wire:model.live="stationFilter" style="width:100%; font-size:.8rem; padding:.38rem .55rem; border-radius:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); color:var(--cbm-text);">
                        <option value="">Semua STA</option>
                        @foreach($availableStations as $sta)
                            <option value="{{ $sta }}">{{ $sta }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label style="font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted); display:block; margin-bottom:.25rem;">Shift</label>
                    <select wire:model.live="shiftFilter" style="width:100%; font-size:.8rem; padding:.38rem .55rem; border-radius:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); color:var(--cbm-text);">
                        <option value="">All Shift</option>
                        <option value="NIGHT">NIGHT</option>
                        <option value="DAY">DAY</option>
                    </select>
                </div>

                <div>
                    <label style="font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted); display:block; margin-bottom:.25rem;">Task Type</label>
                    <select wire:model.live="taskTypeFilter" style="width:100%; font-size:.8rem; padding:.38rem .55rem; border-radius:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); color:var(--cbm-text);">
                        <option value="">All Task Type</option>
                        <option value="UNSCHEDULE">UNSCHEDULE</option>
                        <option value="SCHEDULE">SCHEDULE</option>
                    </select>
                </div>

                <div>
                    <label style="font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted); display:block; margin-bottom:.25rem;">Doc Type</label>
                    @php
                        $paintingDocTypeOptions = app(\App\Services\Master\MasterSettings::class)->options('maintenance_doc_type');
                        if (! array_key_exists('AFML', $paintingDocTypeOptions)) {
                            $paintingDocTypeOptions['AFML'] = 'AFML';
                        }
                    @endphp
                    <select wire:model.live="docTypeFilter" style="width:100%; font-size:.8rem; padding:.38rem .55rem; border-radius:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); color:var(--cbm-text);">
                        <option value="">All Doc Type</option>
                        @foreach($paintingDocTypeOptions as $docCode => $docLabel)
                            <option value="{{ $docCode }}">{{ $docLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label style="font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted); display:block; margin-bottom:.25rem;">Status</label>
                    <select wire:model.live="statusFilter" style="width:100%; font-size:.8rem; padding:.38rem .55rem; border-radius:.4rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); color:var(--cbm-text);">
                        <option value="">All Status</option>
                        <option value="Closed">CLOSED</option>
                        <option value="Open">OPEN</option>
                    </select>
                </div>

                <div style="display:flex; align-items:flex-end; gap:.5rem;">
                    <button type="button" wire:click="resetFilters" class="mod-btn-outline" style="width:100%; padding:.38rem .65rem; font-size:.78rem;">Reset</button>
                </div>
            </div>

            @if($activeTab !== 'summary')
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:.65rem; font-size:.78rem; color:var(--cbm-text-muted);">
                    @if($activeTab === 'afml-painting')
                        <span>Menampilkan khusus laporan <strong>AFML Aircraft Painting</strong> (<code>DOC TYPE = AFML</code>).</span>
                    @else
                        <span>Struktur kolom disamakan dengan format standar <strong>REPORT OF AIRCRAFT PAINTING</strong>.</span>
                    @endif
                    <strong style="color:var(--cbm-text);">
                        {{ $logs instanceof \Illuminate\Pagination\LengthAwarePaginator ? number_format($logs->total()) : count($logs) }} baris data
                    </strong>
                </div>
            @endif
        </div>

        @if($activeTab === 'summary')
            <div style="padding: 1.25rem;">
                {{-- KPI Cards --}}
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
                    <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:1.25rem;">
                        <div style="font-size:.8rem; color:var(--cbm-text-muted); font-weight:600; text-transform:uppercase;">Total Report Painting</div>
                        <div style="font-size:1.75rem; font-weight:800; color:var(--cbm-text); margin-top:.35rem;">{{ number_format($summaryData['total'] ?? 0) }}</div>
                        <div style="font-size:.75rem; color:var(--cbm-text-muted); margin-top:.25rem;">Akumulasi task pengecatan</div>
                    </div>
                    <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:1.25rem;">
                        <div style="font-size:.8rem; color:var(--cbm-text-muted); font-weight:600; text-transform:uppercase;">Closed</div>
                        <div style="font-size:1.75rem; font-weight:800; color:#34d399; margin-top:.35rem;">{{ number_format($summaryData['closed'] ?? 0) }}</div>
                        <div style="font-size:.75rem; color:#34d399; margin-top:.25rem;">Selesai dikerjakan</div>
                    </div>
                    <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:1.25rem;">
                        <div style="font-size:.8rem; color:var(--cbm-text-muted); font-weight:600; text-transform:uppercase;">Open / Hold</div>
                        <div style="font-size:1.75rem; font-weight:800; color:{{ ($summaryData['open'] ?? 0) > 0 ? '#f87171' : 'var(--cbm-text)' }}; margin-top:.35rem;">{{ number_format($summaryData['open'] ?? 0) }}</div>
                        <div style="font-size:.75rem; color:var(--cbm-text-muted); margin-top:.25rem;">Masih berjalan / tertunda</div>
                    </div>
                    <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:1.25rem;">
                        <div style="font-size:.8rem; color:var(--cbm-text-muted); font-weight:600; text-transform:uppercase;">Achievement Rate</div>
                        <div style="font-size:1.75rem; font-weight:800; color:#a78bfa; margin-top:.35rem;">{{ $summaryData['rate'] ?? 0 }}%</div>
                        <div style="font-size:.75rem; color:#a78bfa; margin-top:.25rem;">Schedule: {{ number_format($summaryData['planned'] ?? 0) }} | Unschedule: {{ number_format($summaryData['unplanned'] ?? 0) }}</div>
                    </div>
                    <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-left:3px solid #33A4FA; border-radius:.75rem; padding:1.25rem;">
                        <div style="font-size:.8rem; color:#fbbf24; font-weight:600; text-transform:uppercase;">Total AFML Painting</div>
                        <div style="font-size:1.75rem; font-weight:800; color:#fbbf24; margin-top:.35rem;">{{ number_format($summaryData['afml'] ?? 0) }}</div>
                        <div style="font-size:.75rem; color:var(--cbm-text-muted); margin-top:.25rem;">Closed: {{ number_format($summaryData['afmlClosed'] ?? 0) }} | Open: {{ number_format($summaryData['afmlOpen'] ?? 0) }}</div>
                    </div>
                </div>

                {{-- Rekapitulasi per KORHUB --}}
                @if(!empty($summaryData['byKorhub']))
                    <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:1rem; margin-bottom:1.5rem;">
                        <div style="font-weight:700; font-size:.95rem; color:var(--cbm-text); margin-bottom:.85rem; display:flex; align-items:center; justify-content:space-between;">
                            <span>Rekapitulasi Aircraft Painting per Korhub</span>
                            <span style="font-size:.75rem; color:var(--cbm-text-muted);">Pembagian wilayah KORHUB 1–7</span>
                        </div>
                        <div style="overflow-x:auto;">
                            <table class="mod-table" style="font-size:.825rem; white-space:nowrap;">
                                <thead>
                                    <tr>
                                        <th style="text-align:left;">KORHUB</th>
                                        <th style="text-align:left;">CAKUPAN STATION</th>
                                        <th style="text-align:right;">TOTAL</th>
                                        <th style="text-align:right;">AFML</th>
                                        <th style="text-align:right;">CLOSED</th>
                                        <th style="text-align:right;">OPEN</th>
                                        <th style="text-align:right;">CLOSE RATE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($summaryData['byKorhub'] as $kh)
                                        <tr>
                                            <td style="font-weight:800; color:#60a5fa;">{{ $kh['korhub'] }}</td>
                                            <td style="color:var(--cbm-text-muted); font-size:.78rem;">{{ $kh['stations'] }}</td>
                                            <td style="text-align:right; font-weight:700;">{{ number_format($kh['total']) }}</td>
                                            <td style="text-align:right; color:#fbbf24; font-weight:700;">{{ number_format($kh['afml'] ?? 0) }}</td>
                                            <td style="text-align:right; color:#34d399; font-weight:700;">{{ number_format($kh['closed']) }}</td>
                                            <td style="text-align:right; color:{{ $kh['open'] > 0 ? '#f87171' : 'var(--cbm-text-muted)' }}; font-weight:700;">{{ number_format($kh['open']) }}</td>
                                            <td style="text-align:right; font-weight:700; color:#a78bfa;">{{ $kh['rate'] }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- Matrix Station vs DOC TYPE --}}
                @if(!empty($summaryData['docTypeMatrix']))
                    <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:1rem; margin-bottom:1.5rem;">
                        <div style="font-weight:700; font-size:.95rem; color:var(--cbm-text); margin-bottom:.85rem; display:flex; align-items:center; justify-content:space-between;">
                            <span>Matriks Station vs Doc Type — CML / NSRDIL / AFML / WO / DMI / MDDR / JOBCARD</span>
                            <span style="font-size:.75rem; color:var(--cbm-text-muted);">{{ count($summaryData['docTypeMatrix']) }} station aktif</span>
                        </div>
                        <div style="overflow-x:auto;">
                            <table class="mod-table" style="font-size:.825rem; white-space:nowrap; text-align:right;">
                                <thead>
                                    <tr>
                                        <th style="text-align:left;">STATION</th>
                                        <th style="text-align:left;">KORHUB</th>
                                        @foreach($summaryData['docTypes'] as $dt)
                                            <th style="text-align:right;">{{ $dt }}</th>
                                        @endforeach
                                        <th style="text-align:right; font-weight:800; background:rgba(255,255,255,.04);">TOTAL</th>
                                        <th style="text-align:right;">CLOSED</th>
                                        <th style="text-align:right;">OPEN</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($summaryData['docTypeMatrix'] as $dm)
                                        <tr>
                                            <td style="text-align:left; font-weight:700;">{{ $dm['station'] }}</td>
                                            <td style="text-align:left;"><span class="mod-badge-info" style="font-size:.68rem;">{{ $dm['korhub'] }}</span></td>
                                            @foreach($summaryData['docTypes'] as $dt)
                                                <td style="color:{{ $dm['docs'][$dt] > 0 ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }};">
                                                    {{ $dm['docs'][$dt] ? number_format($dm['docs'][$dt]) : '-' }}
                                                </td>
                                            @endforeach
                                            <td style="font-weight:800; background:rgba(255,255,255,.04); color:#c084fc;">{{ number_format($dm['total']) }}</td>
                                            <td style="color:#34d399; font-weight:700;">{{ number_format($dm['closed']) }}</td>
                                            <td style="color:{{ $dm['open'] > 0 ? '#f87171' : 'var(--cbm-text-muted)' }}; font-weight:700;">{{ number_format($dm['open']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- Matrix Station vs Job Type --}}
                @if(!empty($summaryData['stationMatrix']))
                    <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:1rem; margin-bottom:1.5rem;">
                        <div style="font-weight:700; font-size:.95rem; color:var(--cbm-text); margin-bottom:.85rem; display:flex; align-items:center; justify-content:space-between;">
                            <span>Matriks Station vs Jenis Task Pengecatan — PPO / Livery / Placard / Touch Up</span>
                            <span style="font-size:.75rem; color:var(--cbm-text-muted);">{{ count($summaryData['stationMatrix']) }} station aktif</span>
                        </div>
                        <div style="overflow-x:auto;">
                            <table class="mod-table" style="font-size:.825rem; white-space:nowrap; text-align:right;">
                                <thead>
                                    <tr>
                                        <th style="text-align:left;">STATION</th>
                                        <th style="text-align:left;">KORHUB</th>
                                        @foreach($summaryData['jobTypes'] as $jt)
                                            <th style="text-align:right;">{{ $jt }}</th>
                                        @endforeach
                                        <th style="text-align:right; font-weight:800; background:rgba(255,255,255,.04);">TOTAL</th>
                                        <th style="text-align:right;">CLOSED</th>
                                        <th style="text-align:right;">OPEN</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($summaryData['stationMatrix'] as $sm)
                                        <tr>
                                            <td style="text-align:left; font-weight:700;">{{ $sm['station'] }}</td>
                                            <td style="text-align:left;"><span class="mod-badge-info" style="font-size:.68rem;">{{ $sm['korhub'] }}</span></td>
                                            @foreach($summaryData['jobTypes'] as $jt)
                                                <td style="color:{{ $sm['types'][$jt] > 0 ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }};">
                                                    {{ $sm['types'][$jt] ? number_format($sm['types'][$jt]) : '-' }}
                                                </td>
                                            @endforeach
                                            <td style="font-weight:800; background:rgba(255,255,255,.04); color:#c084fc;">{{ number_format($sm['total']) }}</td>
                                            <td style="color:#34d399; font-weight:700;">{{ number_format($sm['closed']) }}</td>
                                            <td style="color:{{ $sm['open'] > 0 ? '#f87171' : 'var(--cbm-text-muted)' }}; font-weight:700;">{{ number_format($sm['open']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- Tables: Breakdown Station & Operator --}}
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.5rem;">
                    <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:1rem;">
                        <div style="font-weight:700; font-size:.9rem; color:var(--cbm-text); margin-bottom:.85rem; display:flex; align-items:center; justify-content:space-between;">
                            <span>Rekapitulasi per Station</span>
                            <span style="font-size:.75rem; color:var(--cbm-text-muted);">{{ count($summaryData['byStation'] ?? []) }} station</span>
                        </div>
                        <div style="overflow-x:auto;">
                            <table class="mod-table" style="font-size:.825rem; white-space:nowrap;">
                                <thead>
                                    <tr>
                                        <th>STATION</th>
                                        <th>KORHUB</th>
                                        <th style="text-align:right;">TOTAL</th>
                                        <th style="text-align:right;">AFML</th>
                                        <th style="text-align:right;">CLOSED</th>
                                        <th style="text-align:right;">OPEN</th>
                                        <th style="text-align:right;">RATE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($summaryData['byStation'] ?? [] as $st)
                                        <tr>
                                            <td style="font-weight:700;">{{ $st['station'] }}</td>
                                            <td><span class="mod-badge-info" style="font-size:.68rem;">{{ $st['korhub'] }}</span></td>
                                            <td style="text-align:right;">{{ number_format($st['total']) }}</td>
                                            <td style="text-align:right; color:#fbbf24; font-weight:600;">{{ number_format($st['afml'] ?? 0) }}</td>
                                            <td style="text-align:right; color:#34d399; font-weight:600;">{{ number_format($st['closed']) }}</td>
                                            <td style="text-align:right; color:{{ $st['open'] > 0 ? '#f87171' : 'inherit' }}; font-weight:600;">{{ number_format($st['open']) }}</td>
                                            <td style="text-align:right; font-weight:700; color:#a78bfa;">{{ $st['rate'] }}%</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" style="text-align:center; color:var(--cbm-text-muted);">Belum ada data station</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:1rem;">
                        <div style="font-weight:700; font-size:.9rem; color:var(--cbm-text); margin-bottom:.85rem; display:flex; align-items:center; justify-content:space-between;">
                            <span>Rekapitulasi per Operator / Maskapai</span>
                            <span style="font-size:.75rem; color:var(--cbm-text-muted);">{{ count($summaryData['byAoc'] ?? []) }} maskapai</span>
                        </div>
                        <div style="overflow-x:auto;">
                            <table class="mod-table" style="font-size:.825rem; white-space:nowrap;">
                                <thead>
                                    <tr>
                                        <th>OPERATOR</th>
                                        <th style="text-align:right;">TOTAL</th>
                                        <th style="text-align:right;">CLOSED</th>
                                        <th style="text-align:right;">OPEN</th>
                                        <th style="text-align:right;">RATE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($summaryData['byAoc'] ?? [] as $aoc)
                                        <tr>
                                            <td style="font-weight:700;">{{ $aoc['aoc'] }}</td>
                                            <td style="text-align:right;">{{ number_format($aoc['total']) }}</td>
                                            <td style="text-align:right; color:#34d399; font-weight:600;">{{ number_format($aoc['closed']) }}</td>
                                            <td style="text-align:right; color:{{ $aoc['open'] > 0 ? '#f87171' : 'inherit' }}; font-weight:600;">{{ number_format($aoc['open']) }}</td>
                                            <td style="text-align:right; font-weight:700; color:#a78bfa;">{{ $aoc['rate'] }}%</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" style="text-align:center; color:var(--cbm-text-muted);">Belum ada data maskapai</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- Data Table: 1-to-1 Aligned with REPORT OF AIRCRAFT PAINTING --}}
            <div class="mod-table-wrap">
                <table class="mod-table" style="white-space: nowrap; font-size: 0.8rem;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>DATE</th>
                            <th>OPERATOR</th>
                            <th>AC TYPE</th>
                            <th>AC REG</th>
                            <th>AC STATUS</th>
                            <th>STATION</th>
                            <th>SHIFT</th>
                            <th>TASK TYPE</th>
                            <th>DOC TYPE</th>
                            <th>DOC NUMBER</th>
                            <th>STATUS</th>
                            <th>DEFECT FINDING</th>
                            <th>ACTION TAKEN</th>
                            <th>START</th>
                            <th>FINISH</th>
                            <th>MP 1</th>
                            <th>MP 2</th>
                            <th>MP 3</th>
                            <th>MP 4</th>
                            <th>MP 5</th>
                            <th>MP 6</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $idx => $log)
                            @php
                                $sta = strtoupper(trim((string) ($log->act_station ?: ($log->plan_station ?: '-'))));
                                $rowDate = $log->plan_date ? $log->plan_date->format('Y-m-d') : ($log->report_date ? $log->report_date->format('Y-m-d') : '-');
                                $operatorDisplay = $log->operator_name ?: ($log->aoc ?: '-');
                                $taskTypeDisplay = $log->task_type ?: ($log->dja_id ? 'SCHEDULE' : 'UNSCHEDULE');
                                $docTypeDisplay = $log->doc_type ?: 'NSRDIL';
                                $startDisplay = $log->start_time ?: ($log->start_at ? \Carbon\Carbon::parse($log->start_at)->format('H:i') : '-');
                                $finishDisplay = $log->finish_time ?: ($log->end_at ? \Carbon\Carbon::parse($log->end_at)->format('H:i') : '-');
                            @endphp
                            <tr wire:key="paint-row-{{ $log->id }}">
                                <td style="color:var(--cbm-text-muted); font-family:monospace;">
                                    {{ $log->external_row_id ?: (($logs instanceof \Illuminate\Pagination\LengthAwarePaginator ? $logs->firstItem() : 1) + $idx) }}
                                </td>
                                <td style="font-weight:600;">{{ $rowDate }}</td>
                                <td style="font-weight:600;">{{ $operatorDisplay }}</td>
                                <td>{{ $log->type ?: '-' }}</td>
                                <td style="font-weight:800; color:var(--cbm-text);">{{ $log->aircraft_registration ?: '-' }}</td>
                                <td>
                                    @if($log->ac_status)
                                        <span style="display:inline-block; padding:.12rem .42rem; border-radius:.25rem; font-size:.68rem; font-weight:700; background:rgba(59,130,246,0.14); color:#60a5fa;">
                                            {{ $log->ac_status }}
                                        </span>
                                    @else
                                        <span style="color:var(--cbm-text-muted);">-</span>
                                    @endif
                                </td>
                                <td style="font-weight:700;">{{ $sta }}</td>
                                <td>
                                    @if($log->shift)
                                        <span style="font-size:.72rem; font-weight:700; color:{{ strtoupper($log->shift) === 'NIGHT' ? '#818cf8' : '#33A4FA' }};">
                                            {{ strtoupper($log->shift) }}
                                        </span>
                                    @else
                                        <span style="color:var(--cbm-text-muted);">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span style="font-size:.7rem; font-weight:700; padding:.12rem .42rem; border-radius:.25rem; background:{{ strtoupper($taskTypeDisplay) === 'SCHEDULE' ? 'rgba(16,185,129,0.14)' : 'rgba(148,163,184,0.14)' }}; color:{{ strtoupper($taskTypeDisplay) === 'SCHEDULE' ? '#34d399' : 'var(--cbm-text)' }};">
                                        {{ strtoupper($taskTypeDisplay) }}
                                    </span>
                                </td>
                                <td>
                                    @php $isAfmlDoc = strtoupper($docTypeDisplay) === 'AFML'; @endphp
                                    <span style="font-size:.7rem; font-weight:800; padding:.12rem .42rem; border-radius:.25rem; background:{{ $isAfmlDoc ? 'rgba(245,158,11,0.18)' : 'rgba(56,189,248,0.14)' }}; color:{{ $isAfmlDoc ? '#fbbf24' : '#38bdf8' }};">
                                        {{ $docTypeDisplay }}
                                    </span>
                                </td>
                                <td style="font-weight:700; font-family:monospace; color:var(--cbm-text-accent);">{{ $log->nsrdi_number ?: '-' }}</td>
                                <td>
                                    @if(strtolower((string) $log->status) === 'closed')
                                        <span class="mod-badge mod-badge-green">CLOSED</span>
                                    @else
                                        <span class="mod-badge mod-badge-red">OPEN</span>
                                    @endif
                                </td>
                                <td style="max-width:280px; overflow:hidden; text-overflow:ellipsis;" title="{{ $log->description }}">
                                    {{ $log->description ?: '-' }}
                                </td>
                                <td style="max-width:280px; overflow:hidden; text-overflow:ellipsis;" title="{{ $log->action_taken ?: $log->remarks }}">
                                    {{ $log->action_taken ?: ($log->remarks ?: '-') }}
                                </td>
                                <td style="font-family:monospace;">{{ $startDisplay }}</td>
                                <td style="font-family:monospace;">{{ $finishDisplay }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_1 ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_2 ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_3 ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_4 ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_5 ?: '-' }}</td>
                                <td style="font-family:monospace;">{{ $log->mp_6 ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="22">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">{{ $activeTab === 'afml-painting' ? 'Belum ada data AFML Aircraft Painting untuk filter ini' : 'Belum ada data Report Aircraft Painting untuk filter ini' }}</div>
                                        <div class="mod-empty-sub">Ubah filter pencarian/tanggal atau import file Excel Painting melalui menu Input / Import Report Painting.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs instanceof \Illuminate\Pagination\LengthAwarePaginator && $logs->hasPages())
                <div style="padding:1rem 1.25rem; border-top:1px solid var(--cbm-card-border);">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
