<div
    x-data="{
        activeSection: '{{ $tab ?: 'ops' }}',
        jumpTo(id) {
            this.activeSection = id;
            const el = document.getElementById('dash-' + id);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },
        updateSpy() {
            const ids = ['ops', 'kpi', 'scorecard', 'monthly'];
            let current = this.activeSection;
            for (const id of ids) {
                const el = document.getElementById('dash-' + id);
                if (el && el.getBoundingClientRect().top <= 160) {
                    current = id;
                }
            }
            this.activeSection = current;
        }
    }"
    x-init="
        const initial = '{{ $tab }}';
        if (initial && initial !== 'ops') {
            $nextTick(() => {
                const el = document.getElementById('dash-' + initial);
                if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
            });
        }
    "
    x-on:scroll.window.passive="updateSpy()"
    x-on:dashboard-export-ready.window="
        if ($event.detail && $event.detail.url) {
            if ($event.detail.openInNewTab) {
                window.open($event.detail.url, '_blank', 'noopener');
            } else {
                const link = document.createElement('a');
                link.href = $event.detail.url;
                link.setAttribute('download', '');
                document.body.appendChild(link);
                link.click();
                link.remove();
            }
        }
    "
>
    {{-- Sticky Quick-Jump Bar + Action Buttons --}}
    <div style="position:sticky; top:0; z-index:30; background:var(--cbm-bg, #0f1117); padding:.55rem 0 .75rem; margin-bottom:1rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,.08)); display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap;">
        @if($canKpi)
            <nav role="tablist" aria-label="Navigasi bagian Dashboard" style="display:flex; align-items:center; gap:.35rem; overflow-x:auto; max-width:100%; padding-bottom:.1rem;">
                @php
                    $navItems = [
                        'ops' => 'Operations',
                        'kpi' => 'KPI Summary',
                        'scorecard' => 'KPI Scorecard',
                        'monthly' => 'Monthly Report',
                    ];
                @endphp
                @foreach($navItems as $secId => $secLabel)
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeSection === '{{ $secId }}' ? 'true' : 'false'"
                        x-on:click="jumpTo('{{ $secId }}')"
                        class="cbm-tab"
                        :class="activeSection === '{{ $secId }}' ? 'active' : ''"
                        style="white-space:nowrap; cursor:pointer;"
                    >
                        {{ $secLabel }}
                    </button>
                @endforeach
            </nav>
        @else
            <div></div>
        @endif

        <div style="display:flex; align-items:center; gap:.45rem; flex-wrap:wrap;">
            @if(!empty($lastSyncedLabel))
                <span class="mod-subtitle" style="font-size:.74rem; margin-right:.2rem;" title="Terakhir disinkronkan dari ringkasan modul">
                    Sinkron: {{ $lastSyncedLabel }}
                </span>
            @endif
            <button type="button" wire:click="syncNow" wire:loading.attr="disabled" wire:target="syncNow" class="mod-btn-outline" style="padding:.38rem .78rem; font-size:.76rem;">
                <span wire:loading.remove wire:target="syncNow">Sinkronkan</span>
                <span wire:loading wire:target="syncNow">Menyinkronkan...</span>
            </button>
            @if($canExport)
                <button type="button" wire:click="openExportModal" class="mod-btn-primary" style="display:inline-flex; align-items:center; gap:.38rem; padding:.4rem .86rem; font-size:.76rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:.95rem;height:.95rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                    Export Laporan
                </button>
            @endif
            @if(Route::has('master.ppt-themes') && auth()->user()?->canAny(['master.view', 'security.roles.view']))
                <a href="{{ route('master.ppt-themes') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none; padding:.38rem .72rem; font-size:.76rem;" title="Atur Background/Tema PPT Perusahaan">
                    Tema PPT
                </a>
            @endif
        </div>
    </div>

    {{-- Executive Export Modal --}}
    @if($showExportModal)
        @php
            $canFullMatrix = in_array($exportPeriod, ['monthly', 'yearly'], true);
        @endphp
        <div
            class="cbm-modal-overlay"
            wire:keydown.escape="closeExportModal"
        >
            <div class="cbm-modal-panel" style="max-width:640px;">
                {{-- Modal Header --}}
                <div class="cbm-modal-header">
                    <div>
                        <div style="font-size:.68rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--cbm-blue, #5B7FFF);">Executive Dashboard Export</div>
                        <h3 class="cbm-modal-title" style="margin:.15rem 0 .12rem;">Export Laporan Terstruktur</h3>
                        <p class="cbm-modal-subtitle" style="margin:0;">Dilengkapi grafik ringkas, analisis performa, dan rekomendasi tindak lanjut.</p>
                    </div>
                    <button type="button" wire:click="closeExportModal" class="cbm-modal-close" aria-label="Tutup">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                    </button>
                </div>

                <div class="cbm-modal-body" style="display:flex; flex-direction:column; gap:1.05rem;">
                    {{-- 1. Period Selector --}}
                    <div>
                        <label style="display:block; font-size:.73rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; margin-bottom:.45rem; color:var(--cbm-text-muted);">1. Pilih Periode Laporan</label>
                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(105px, 1fr)); gap:.45rem;">
                            @foreach([
                                'daily' => ['Daily', '1 Hari'],
                                'weekly' => ['Weekly', '7 Hari'],
                                'biweekly' => ['Biweekly', '14 Hari'],
                                'monthly' => ['Monthly', '1 Bulan'],
                                'yearly' => ['Yearly', '1 Tahun'],
                            ] as $pKey => [$pTitle, $pSub])
                                <button
                                    type="button"
                                    wire:click="$set('exportPeriod', '{{ $pKey }}')"
                                    style="text-align:left; padding:.6rem .7rem; border-radius:9px; cursor:pointer; font-family:inherit; border:1.5px solid {{ $exportPeriod === $pKey ? 'var(--cbm-blue, #5B7FFF)' : 'var(--cbm-border)' }}; background:{{ $exportPeriod === $pKey ? 'var(--cbm-status-info-bg)' : 'var(--cbm-card-bg)' }}; color:var(--cbm-text);"
                                >
                                    <div style="font-size:.82rem; font-weight:800;">{{ $pTitle }}</div>
                                    <div style="font-size:.69rem; color:var(--cbm-text-muted);">{{ $pSub }}</div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- 2. Date / Month / Year Controls --}}
                    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:.75rem; flex-wrap:wrap; padding:.75rem .9rem; border-radius:9px; background:var(--cbm-card-bg-subtle); border:1px solid var(--cbm-border);">
                        <div style="display:flex; gap:.65rem; flex-wrap:wrap; align-items:flex-end;">
                            @if(in_array($exportPeriod, ['daily', 'weekly', 'biweekly'], true))
                                <div>
                                    <label style="display:block; font-size:.7rem; font-weight:700; margin-bottom:.25rem; color:var(--cbm-text-muted);">Tanggal Referensi</label>
                                    <input type="date" wire:model.live="exportDate" class="mod-input" style="font-size:.8rem; padding:.38rem .6rem;">
                                </div>
                            @elseif($exportPeriod === 'monthly')
                                <div>
                                    <label style="display:block; font-size:.7rem; font-weight:700; margin-bottom:.25rem; color:var(--cbm-text-muted);">Bulan</label>
                                    <select wire:model.live="exportMonth" class="mod-input" style="font-size:.8rem; padding:.38rem .6rem;">
                                        @foreach([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $mNum => $mName)
                                            <option value="{{ $mNum }}">{{ $mName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label style="display:block; font-size:.7rem; font-weight:700; margin-bottom:.25rem; color:var(--cbm-text-muted);">Tahun</label>
                                    <input type="number" min="2020" max="2100" wire:model.live="exportYear" class="mod-input" style="font-size:.8rem; padding:.38rem .6rem; width:92px;">
                                </div>
                            @else
                                <div>
                                    <label style="display:block; font-size:.7rem; font-weight:700; margin-bottom:.25rem; color:var(--cbm-text-muted);">Tahun</label>
                                    <input type="number" min="2020" max="2100" wire:model.live="exportYear" class="mod-input" style="font-size:.8rem; padding:.38rem .6rem; width:110px;">
                                </div>
                            @endif
                        </div>
                        <div style="text-align:right;">
                            <div style="font-size:.66rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted);">Rentang Aktif</div>
                            <div style="font-size:.82rem; font-weight:800; color:var(--cbm-blue, #5B7FFF);">{{ $exportPeriodPreview }}</div>
                        </div>
                    </div>

                    {{-- 3. Output Format --}}
                    <div>
                        <label style="display:block; font-size:.73rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; margin-bottom:.45rem; color:var(--cbm-text-muted);">2. Pilih Format &amp; Tampilan</label>
                        <div style="display:grid; gap:.5rem;">
                            <button
                                type="button"
                                @if($canFullMatrix) wire:click="$set('exportFormat', 'pptx_full')" @else disabled @endif
                                style="display:flex; justify-content:space-between; align-items:center; gap:.5rem; text-align:left; padding:.72rem .9rem; border-radius:9px; font-family:inherit; cursor:{{ $canFullMatrix ? 'pointer' : 'not-allowed' }}; opacity:{{ $canFullMatrix ? '1' : '.52' }}; border:1.5px solid {{ $exportFormat === 'pptx_full' && $canFullMatrix ? 'var(--cbm-status-success, #3DDC97)' : 'var(--cbm-border)' }}; background:{{ $exportFormat === 'pptx_full' && $canFullMatrix ? 'var(--cbm-status-success-bg)' : 'var(--cbm-card-bg)' }}; color:var(--cbm-text);"
                            >
                                <div>
                                    <div style="font-size:.85rem; font-weight:800;">PPTX CBM Monthly Reported (UPGRO Lengkap)</div>
                                    <div style="font-size:.73rem; color:var(--cbm-text-muted);">Format resmi UPGRO lengkap: Cover, TOC, grafik AOC &amp; Kuartal, matriks JAN–DES, Daily Check, Fumigasi, Risk, Manpower &amp; 5R.</div>
                                </div>
                                @if($canFullMatrix)
                                    <span style="font-size:.66rem; font-weight:800; padding:.18rem .52rem; border-radius:999px; background:var(--cbm-lime, #D2FC59); color:var(--cbm-lime-text, #17161B); white-space:nowrap;">Rekomendasi Monthly</span>
                                @else
                                    <span style="font-size:.66rem; font-weight:700; padding:.18rem .48rem; border-radius:999px; background:var(--cbm-status-neutral-bg); color:var(--cbm-status-neutral-text); white-space:nowrap;">Khusus Monthly/Yearly</span>
                                @endif
                            </button>
                            <button
                                type="button"
                                wire:click="$set('exportFormat', 'pptx_executive')"
                                style="display:flex; justify-content:space-between; align-items:center; gap:.5rem; text-align:left; padding:.72rem .9rem; border-radius:9px; cursor:pointer; font-family:inherit; border:1.5px solid {{ $exportFormat === 'pptx_executive' ? 'var(--cbm-blue, #5B7FFF)' : 'var(--cbm-border)' }}; background:{{ $exportFormat === 'pptx_executive' ? 'var(--cbm-status-info-bg)' : 'var(--cbm-card-bg)' }}; color:var(--cbm-text);"
                            >
                                <div>
                                    <div style="font-size:.85rem; font-weight:800;">PPTX Executive Clean (Ringkasan 9 Slide)</div>
                                    <div style="font-size:.73rem; color:var(--cbm-text-muted);">Cocok untuk Daily / Weekly / Biweekly: kartu KPI ringkas, grafik tajam &amp; action plan.</div>
                                </div>
                            </button>
                            <button
                                type="button"
                                wire:click="$set('exportFormat', 'pdf')"
                                style="display:flex; justify-content:space-between; align-items:center; gap:.5rem; text-align:left; padding:.72rem .9rem; border-radius:9px; cursor:pointer; font-family:inherit; border:1.5px solid {{ $exportFormat === 'pdf' ? 'var(--cbm-status-warning, #FFB84D)' : 'var(--cbm-border)' }}; background:{{ $exportFormat === 'pdf' ? 'var(--cbm-status-warning-bg)' : 'var(--cbm-card-bg)' }}; color:var(--cbm-text);"
                            >
                                <div>
                                    <div style="font-size:.85rem; font-weight:800;">PDF Executive Report (A4 Landscape)</div>
                                    <div style="font-size:.73rem; color:var(--cbm-text-muted);">Siap cetak atau dikirim dengan diagram PNG, ringkasan manajemen, tabel ringkas &amp; tanda tangan.</div>
                                </div>
                            </button>
                        </div>
                    </div>

                    @if(is_array($exportCoverage))
                        @php
                            $covTotal = array_sum($exportCoverage);
                            $covSparse = $covTotal === 0 || ($exportCoverage['wo'] === 0 && $exportCoverage['dmi'] === 0 && $exportCoverage['cleaning'] === 0);
                        @endphp
                        <div style="padding:.68rem .85rem; border-radius:9px; border:1px solid {{ $covSparse ? 'var(--cbm-status-warning, #FFB84D)' : 'var(--cbm-border)' }}; background:{{ $covSparse ? 'var(--cbm-status-warning-bg)' : 'var(--cbm-card-bg-subtle)' }}; font-size:.74rem; color:var(--cbm-text);">
                            <div style="font-weight:800; margin-bottom:.25rem;">
                                {{ $covSparse ? 'Catatan Ketersediaan Data Periode Ini' : 'Ringkasan Data Periode Ini' }}
                            </div>
                            <div style="display:flex; flex-wrap:wrap; gap:.45rem .85rem; color:var(--cbm-text-muted);">
                                <span>WO: <strong style="color:var(--cbm-text);">{{ number_format($exportCoverage['wo']) }}</strong></span>
                                <span>NSRDI: <strong style="color:var(--cbm-text);">{{ number_format($exportCoverage['nsrdi']) }}</strong></span>
                                <span>DMI: <strong style="color:var(--cbm-text);">{{ number_format($exportCoverage['dmi']) }}</strong></span>
                                <span>Cleaning: <strong style="color:var(--cbm-text);">{{ number_format($exportCoverage['cleaning']) }}</strong></span>
                                <span>Fumigation: <strong style="color:var(--cbm-text);">{{ number_format($exportCoverage['fumigation']) }}</strong></span>
                            </div>
                            @if($covSparse)
                                <div style="margin-top:.28rem; font-size:.7rem; color:var(--cbm-status-warning-text, #92400E);">
                                    Sebagian modul belum memiliki data pada rentang tanggal yang dipilih — slide terkait akan otomatis menampilkan status pending.
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- 4. Optional Editorial Polish (only shown when server service is configured) --}}
                    @if($exportFormat !== 'pptx_full' && $geminiConfigured)
                        <label style="display:flex; align-items:flex-start; gap:.65rem; padding:.7rem .85rem; border-radius:9px; border:1px solid var(--cbm-lavender-border); background:var(--cbm-lavender-surface); color:var(--cbm-lavender-text); cursor:pointer;">
                            <input type="checkbox" wire:model="exportUseAi" style="margin-top:.2rem;">
                            <div style="flex:1;">
                                <div style="font-size:.82rem; font-weight:700;">Perhalus Ringkasan Eksekutif</div>
                                <div style="font-size:.72rem; opacity:.86; margin-top:.12rem;">Optimalkan gaya bahasa laporan untuk presentasi manajemen tanpa mengubah angka.</div>
                            </div>
                        </label>
                    @endif

                    {{-- Status / Error Feedback --}}
                    @if($exportError)
                        <div style="padding:.7rem .9rem; border-radius:8px; background:var(--cbm-status-danger-bg); border:1px solid var(--cbm-status-danger); color:var(--cbm-status-danger-text); font-size:.8rem; font-weight:600;">
                            {{ $exportError }}
                        </div>
                    @endif
                    @if($exportStatusMessage && $exportDownloadUrl)
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap; padding:.75rem .9rem; border-radius:8px; background:var(--cbm-status-success-bg); border:1px solid var(--cbm-status-success); color:var(--cbm-status-success-text); font-size:.8rem; font-weight:600;">
                            <span>✓ {{ $exportStatusMessage }}</span>
                            <a href="{{ $exportDownloadUrl }}" {{ $exportFormat === 'pdf' ? 'target=_blank rel=noopener' : '' }} class="mod-btn-outline" style="text-decoration:none; padding:.3rem .7rem; font-size:.74rem; border-color:var(--cbm-status-success); color:var(--cbm-status-success-text);">
                                {{ $exportFormat === 'pdf' ? 'Buka PDF' : 'Download Ulang' }}
                            </a>
                        </div>
                    @endif
                </div>

                {{-- Modal Footer --}}
                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeExportModal" class="mod-btn-outline">Tutup</button>
                    <button type="button" wire:click="generateExport" wire:loading.attr="disabled" wire:target="generateExport" class="mod-btn-primary" style="display:inline-flex; align-items:center; gap:.45rem;">
                        <span wire:loading.remove wire:target="generateExport">Generate &amp; Download</span>
                        <span wire:loading wire:target="generateExport">Menyusun data &amp; grafik... Mohon tunggu</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- 1. OPERATIONS --}}
    <section id="dash-ops" style="scroll-margin-top:4.75rem; margin-bottom:2rem;">
        <livewire:dashboard wire:key="hub-ops" />
    </section>

    {{-- 2. KPI SUMMARY --}}
    @if($canKpi)
        <section id="dash-kpi" style="scroll-margin-top:4.75rem; margin-bottom:2rem; padding-top:1.25rem; border-top:2px solid var(--cbm-card-border, rgba(255,255,255,.08));">
            @if($tab === 'kpi')
                <livewire:reports.kpi-dashboard wire:key="hub-kpi" />
            @else
                <livewire:reports.kpi-dashboard lazy wire:key="hub-kpi" />
            @endif
        </section>

        {{-- 3. KPI SCORECARD --}}
        <section id="dash-scorecard" style="scroll-margin-top:4.75rem; margin-bottom:2rem; padding-top:1.25rem; border-top:2px solid var(--cbm-card-border, rgba(255,255,255,.08));">
            @if($tab === 'scorecard')
                <livewire:reports.kpi-scorecard wire:key="hub-scorecard" />
            @else
                <livewire:reports.kpi-scorecard lazy wire:key="hub-scorecard" />
            @endif
        </section>

        {{-- 4. MONTHLY REPORT --}}
        <section id="dash-monthly" style="scroll-margin-top:4.75rem; margin-bottom:2rem; padding-top:1.25rem; border-top:2px solid var(--cbm-card-border, rgba(255,255,255,.08));">
            @if($tab === 'monthly')
                <livewire:reports.monthly-report wire:key="hub-monthly" />
            @else
                <livewire:reports.monthly-report lazy wire:key="hub-monthly" />
            @endif
        </section>
    @endif
</div>
