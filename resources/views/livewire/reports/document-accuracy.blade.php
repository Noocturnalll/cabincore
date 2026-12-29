<div>
    @php
        $tone = [
            'green' => ['var(--cbm-status-success-text)', 'var(--cbm-status-success-bg)'],
            'yellow' => ['var(--cbm-status-warning-text)', 'var(--cbm-status-warning-bg)'],
            'red' => ['var(--cbm-status-danger-text)', 'var(--cbm-status-danger-bg)'],
            'none' => ['var(--cbm-status-neutral-text, var(--cbm-text-muted))', 'var(--cbm-status-neutral-bg, var(--cbm-bg-subtle))'],
        ];
        $statusOf = fn ($p) => \App\Services\Kpi\AchievementStatus::for($p, 100);
        $ts = $statusOf($total['percent']);

        $checkerStatus = $statusOf($checkerAccuracy);
    @endphp

    <x-master.page-header title="KPI Document Accuracy" subtitle="Rekonsiliasi dokumen CML dan NSRDI closed terhadap pencatatan eMRO." accent="blue" eyebrow="Reporting" />

    {{-- Main Sub-Tab Switcher --}}
    <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem; border-bottom: 1px solid var(--cbm-divider); padding-bottom: 0.5rem;">
        <button type="button" wire:click="setTab('kpi')" class="cbm-tab {{ $tab === 'kpi' ? 'active' : '' }}" style="display: inline-flex; align-items: center; gap: 0.4rem;">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1rem; height: 1rem;">
                <path fill-rule="evenodd" d="M1 2.75A.75.75 0 011.75 2h16.5a.75.75 0 010 1.5H18v8.75A2.75 2.75 0 0115.25 15h-1.372A7.002 7.002 0 018 19a7.002 7.002 0 01-5.878-4H1.75a.75.75 0 01-.75-.75V2.75zM15 9.75a3 3 0 11-6 0 3 3 0 016 0z" clip-rule="evenodd" />
            </svg>
            Ringkasan KPI &amp; Performa Station
        </button>
        <button type="button" wire:click="setTab('checker')" class="cbm-tab {{ $tab === 'checker' ? 'active' : '' }}" style="display: inline-flex; align-items: center; gap: 0.4rem;">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1rem; height: 1rem;">
                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
            </svg>
            Checklist eMRO Manual
            @if($checkerTotalReported > 0)
                <span class="cbm-tab-count" style="margin-left: 0.25rem;">{{ $checkerTotalReported }}</span>
            @endif
        </button>
    </div>

    @if (session()->has('success'))
        <div class="cbm-flash cbm-flash-success" role="status" x-data x-init="setTimeout(() => $el.remove(), 6000)" style="margin-bottom: 1rem;">
            {{ session('success') }}
        </div>
    @endif

    {{-- TAB 1: KPI OVERVIEW --}}
    @if($tab === 'kpi')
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

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:.75rem;margin-bottom:1rem;">
            <div class="mod-card" style="padding:.9rem 1rem;"><div class="mod-subtitle">Akurasi</div><div style="font-size:1.8rem;font-weight:700;color:{{ $tone[$ts][0] }};">{{ $total['percent'] !== null ? $total['percent'].'%' : '-' }}</div></div>
            <div class="mod-card" style="padding:.9rem 1rem;"><div class="mod-subtitle">Dilaporkan</div><div style="font-size:1.8rem;font-weight:700;">{{ number_format($total['reported']) }}</div></div>
            <div class="mod-card" style="padding:.9rem 1rem;"><div class="mod-subtitle">Tercatat</div><div style="font-size:1.8rem;font-weight:700;">{{ number_format($total['recorded']) }}</div></div>
            <div class="mod-card" style="padding:.9rem 1rem;"><div class="mod-subtitle">Terlewat</div><div style="font-size:1.8rem;font-weight:700;color:{{ $total['missed'] ? 'var(--cbm-status-danger-text)' : 'var(--cbm-text)' }};">{{ number_format($total['missed']) }}</div></div>
        </div>

        <div class="mod-card mod-card-accent-blue">
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead><tr><th>STATION</th><th style="text-align:right;">CML</th><th style="text-align:right;">NSRDI</th><th style="text-align:right;">DILAPORKAN</th><th style="text-align:right;">TERCATAT</th><th style="text-align:right;">TERLEWAT</th><th style="text-align:right;">AKURASI</th></tr></thead>
                    <tbody>
                        @forelse($rows as $r)
                            @php $s = $statusOf($r['percent']); @endphp
                            <tr wire:key="da-{{ $r['station'] }}">
                                <td><strong>{{ $r['station'] }}</strong></td>
                                <td style="text-align:right;">{{ number_format($r['cml']) }}</td>
                                <td style="text-align:right;">{{ number_format($r['nsrdi']) }}</td>
                                <td style="text-align:right;">{{ number_format($r['reported']) }}</td>
                                <td style="text-align:right;">{{ number_format($r['recorded']) }}</td>
                                <td style="text-align:right;color:{{ $r['missed'] ? 'var(--cbm-status-danger-text)' : 'var(--cbm-text-muted)' }};">{{ $r['missed'] }}</td>
                                <td style="text-align:right;"><span style="display:inline-block;padding:.15rem .55rem;border-radius:999px;font-size:.75rem;font-weight:600;color:{{ $tone[$s][0] }};background:{{ $tone[$s][1] }};">{{ $r['percent'] !== null ? $r['percent'].'%' : '-' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><div class="mod-empty"><div class="mod-empty-title">Belum ada data pada periode ini</div><div class="mod-empty-sub">Gunakan tab Pemeriksaan eMRO Manual untuk memverifikasi dokumen closed.</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($notes->isNotEmpty())
            <div class="mod-card" style="margin-top:1rem;">
                <div style="padding:.75rem 1rem;font-weight:600;">Dokumen terlewat pada periode ini</div>
                <div class="mod-table-wrap">
                    <table class="mod-table">
                        <thead><tr><th>DATE</th><th>STATION</th><th style="text-align:right;">CML</th><th style="text-align:right;">NSRDI</th><th>REMARKS</th></tr></thead>
                        <tbody>
                            @foreach($notes as $n)
                                <tr wire:key="dn-{{ $n->id }}"><td>{{ $n->work_date->format('d M Y') }}</td><td>{{ $n->station }}</td><td style="text-align:right;">{{ $n->cml_missed }}</td><td style="text-align:right;">{{ $n->nsrdi_missed }}</td><td class="mod-subtitle">{{ $n->remarks ?? '-' }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    {{-- TAB 2: MANUAL EMRO CHECKER (CHECKLIST + 1-CLICK COPY + SAVE) --}}
    @if($tab === 'checker')
        {{-- Station & Date Filter Bar --}}
        <div class="mod-card" style="padding: 1rem 1.25rem; margin-bottom: 1rem;">
            <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between;">
                <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: center;">
                    <div>
                        <label style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted); display: block; margin-bottom: 0.25rem;">Station</label>
                        <select wire:model.live="checkerStation" class="cbm-form-input" style="min-width: 9rem;">
                            @foreach($stations as $stn)
                                <option value="{{ $stn }}">{{ $stn }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted); display: block; margin-bottom: 0.25rem;">Work Date</label>
                        <input type="date" wire:model.live="checkerDate" class="cbm-form-input" style="min-width: 10rem;">
                    </div>

                    <div>
                        <label style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted); display: block; margin-bottom: 0.25rem;">Cari No Doc / Reg</label>
                        <input type="text" wire:model.live.debounce.300ms="searchDoc" placeholder="Contoh: CML-102..." class="cbm-form-input" style="min-width: 12rem;">
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div style="display: flex; gap: 0.5rem; align-items: flex-end;">
                    <button type="button" wire:click="toggleAll(true)" class="mod-btn-outline" style="font-size: 0.75rem; padding: 0.45rem 0.75rem;" title="Tandai semua ada di eMRO">
                        Centang Semua
                    </button>
                    <button type="button" wire:click="toggleAll(false)" class="mod-btn-outline" style="font-size: 0.75rem; padding: 0.45rem 0.75rem;" title="Hapus semua centang">
                        Lepas Semua
                    </button>
                    <button type="button" wire:click="saveVerification" class="mod-btn-primary" style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.5rem 1rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1rem; height: 1rem;">
                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                        </svg>
                        Simpan Verifikasi eMRO
                    </button>
                </div>
            </div>
        </div>

        {{-- Realtime Metrics Card --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 0.75rem; margin-bottom: 1rem;">
            <div class="mod-card" style="padding: 0.9rem 1rem;">
                <div class="mod-subtitle">Akurasi Realtime</div>
                <div style="font-size: 1.8rem; font-weight: 700; color: {{ $tone[$checkerStatus][0] }};">
                    {{ $checkerAccuracy }}%
                </div>
                <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.2rem;">
                    {{ $checkerAccuracy >= 100.0 ? '100% Seluruh dokumen tercatat di eMRO' : 'Ada dokumen belum tercatat di eMRO' }}
                </div>
            </div>
            <div class="mod-card" style="padding: 0.9rem 1rem;">
                <div class="mod-subtitle">Total Closed Dilaporkan</div>
                <div style="font-size: 1.8rem; font-weight: 700; color: var(--cbm-text);">
                    {{ $checkerTotalReported }}
                </div>
                <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.2rem;">
                    CML: <strong>{{ $checkerCmlCount }}</strong> | NSRDI: <strong>{{ $checkerNsrdiCount }}</strong>
                </div>
            </div>
            <div class="mod-card" style="padding: 0.9rem 1rem;">
                <div class="mod-subtitle">Tercatat di eMRO</div>
                <div style="font-size: 1.8rem; font-weight: 700; color: var(--cbm-status-success-text);">
                    {{ $checkerVerifiedCount }}
                </div>
                <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.2rem;">
                    Dicentang sebagai valid di eMRO
                </div>
            </div>
            <div class="mod-card" style="padding: 0.9rem 1rem;">
                <div class="mod-subtitle">Belum Ada di eMRO</div>
                <div style="font-size: 1.8rem; font-weight: 700; color: {{ $checkerMissedCount > 0 ? 'var(--cbm-status-danger-text)' : 'var(--cbm-status-success-text)' }};">
                    {{ $checkerMissedCount }}
                </div>
                <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.2rem;">
                    Perlu dibuatkan dokumen eMRO
                </div>
            </div>
        </div>

        {{-- Document Checklist Table --}}
        <div class="mod-card">
            <div style="padding: 0.75rem 1rem; border-bottom: 1px solid var(--cbm-divider); display: flex; justify-content: space-between; align-items: center;">
                <div style="font-weight: 700; font-size: 0.875rem;">
                    Daftar Dokumen Closed Station {{ $checkerStation }} &mdash; {{ \Carbon\Carbon::parse($checkerDate)->format('d F Y') }}
                </div>
                <div style="font-size: 0.75rem; color: var(--cbm-text-muted);">
                    Menampilkan {{ $checkerDocs->count() }} dokumen
                </div>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th style="width: 3.5rem; text-align: center;">eMRO</th>
                            <th style="width: 6rem;">TYPE</th>
                            <th style="width: 15rem;">NO DOKUMEN</th>
                            <th style="width: 7rem;">A/C REG</th>
                            <th>DESKRIPSI PEKERJAAN</th>
                            <th style="width: 10rem; text-align: right;">STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($checkerDocs as $item)
                            @php
                                $isVerified = !empty($verifiedDocMap[$item['doc_number']]);
                            @endphp
                            <tr wire:key="chk-{{ $item['type'] }}-{{ $item['doc_number'] }}"
                                style="{{ $isVerified ? 'background: rgba(16, 185, 129, 0.05);' : '' }}">
                                {{-- Checkbox --}}
                                <td style="text-align: center;">
                                    <label style="cursor: pointer; display: inline-flex; align-items: center; justify-content: center;" title="Centang jika ada di eMRO">
                                        <input type="checkbox"
                                               wire:click="toggleDoc('{{ $item['doc_number'] }}')"
                                               {{ $isVerified ? 'checked' : '' }}
                                               style="width: 1.2rem; height: 1.2rem; cursor: pointer; accent-color: var(--cbm-status-success);">
                                    </label>
                                </td>

                                {{-- Type Badge --}}
                                <td>
                                    <span style="display: inline-block; padding: 0.15rem 0.5rem; border-radius: 0.375rem; font-size: 0.72rem; font-weight: 800;
                                        background: {{ $item['type'] === 'CML' ? 'var(--cbm-status-info-bg)' : 'var(--cbm-lavender-surface)' }};
                                        color: {{ $item['type'] === 'CML' ? 'var(--cbm-status-info-text)' : 'var(--cbm-lavender-text)' }};">
                                        {{ $item['type'] }}
                                    </span>
                                </td>

                                {{-- Document Number with 1-Click Copy (Point 1) --}}
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;" x-data="{ copied: false }">
                                        <span style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-weight: 700; font-size: 0.875rem; color: var(--cbm-text);">
                                            {{ $item['doc_number'] }}
                                        </span>
                                        <button type="button"
                                                @click="navigator.clipboard.writeText('{{ $item['doc_number'] }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="mod-action-btn"
                                                style="padding: 0.15rem 0.4rem; height: auto; font-size: 0.6875rem; display: inline-flex; align-items: center; gap: 0.25rem; border-radius: 0.375rem;"
                                                title="Klik untuk salin nomor dokumen">
                                            <svg x-show="!copied" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 0.8rem; height: 0.8rem;">
                                                <path d="M7 3.5A1.5 1.5 0 018.5 2h3.879a1.5 1.5 0 011.06.44l3.122 3.12a1.5 1.5 0 01.439 1.061V16.5A1.5 1.5 0 0115.5 18h-7A1.5 1.5 0 017 16.5v-13z" />
                                                <path d="M4.5 6A1.5 1.5 0 003 7.5v11A1.5 1.5 0 004.5 20h7a1.5 1.5 0 001.5-1.5v-1h-1.5a2 2 0 01-2-2V7H4.5z" />
                                            </svg>
                                            <span x-show="!copied">Copy</span>
                                            <svg x-show="copied" x-cloak xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 0.8rem; height: 0.8rem; color: var(--cbm-status-success-text);">
                                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                                            </svg>
                                            <span x-show="copied" x-cloak style="color: var(--cbm-status-success-text); font-weight: 700;">Copied</span>
                                        </button>
                                    </div>
                                </td>

                                {{-- AC Reg --}}
                                <td>
                                    <span style="font-weight: 600; font-size: 0.8125rem;">
                                        {{ $item['ac_reg'] ?: '-' }}
                                    </span>
                                </td>

                                {{-- Description --}}
                                <td>
                                    <div style="font-size: 0.8125rem; color: var(--cbm-text-sub); max-width: 28rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $item['description'] }}">
                                        {{ $item['description'] ?: 'Tidak ada deskripsi' }}
                                    </div>
                                </td>

                                {{-- Status Badge (Point 3) --}}
                                <td style="text-align: right;">
                                    @if($isVerified)
                                        <span style="display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: var(--cbm-status-success-bg); color: var(--cbm-status-success-text);">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 0.75rem; height: 0.75rem;">
                                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                                            </svg>
                                            In eMRO
                                        </span>
                                    @else
                                        <span style="display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: var(--cbm-status-warning-bg); color: var(--cbm-status-warning-text);">
                                            Pending eMRO
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">Tidak ada dokumen closed dilaporkan</div>
                                        <div class="mod-empty-sub">Tidak ada log CML atau NSRDI closed untuk Station {{ $checkerStation }} pada tanggal {{ \Carbon\Carbon::parse($checkerDate)->format('d F Y') }}.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($checkerDocs->isNotEmpty())
                <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--cbm-divider); display: flex; justify-content: flex-end; gap: 0.75rem; background: var(--cbm-bg-subtle);">
                    <button type="button" wire:click="saveVerification" class="mod-btn-primary" style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.6rem 1.25rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1.1rem; height: 1.1rem;">
                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                        </svg>
                        Simpan Verifikasi eMRO
                    </button>
                </div>
            @endif
        </div>
    @endif
</div>
