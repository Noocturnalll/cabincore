@php
    $cPanels = $carpetLayout['panels'] ?? [];
    $isWide = ($carpetLayout['fuselage_type'] ?? '') === 'widebody';
    $vbParts = explode(' ', (string) ($carpetLayout['viewbox'] ?? '0 0 1080 302'));
    $vbW = (int) ($vbParts[2] ?? 1080);
    $vbH = (int) ($vbParts[3] ?? 302);
    $carpetPanelsJson = base64_encode(json_encode($cPanels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]');
@endphp

<div
    class="ach-blueprint-card"
    data-carpet-panels="{{ $carpetPanelsJson }}"
    x-data="{
        panels: [],
        selectedPanel: null,
        showPnTable: false,
        pnSearch: '',
        copiedPn: '',
        init() {
            try {
                const b64 = this.$el.dataset.carpetPanels || '';
                if (b64) {
                    const bin = atob(b64);
                    const bytes = new Uint8Array(bin.length);
                    for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
                    this.panels = JSON.parse(new TextDecoder('utf-8').decode(bytes));
                }
            } catch (e) {
                this.panels = [];
            }
        },
        selectPanel(p) {
            if (this.selectedPanel && this.selectedPanel.code === p.code) {
                this.selectedPanel = null;
                this.clearPicked();
                return;
            }
            this.selectedPanel = p;
            this.pickCarpetPanel(p.code, p.pn, 'Karpet Panel ' + p.code + ' (' + p.zone + ')');
        },
        selectAllCarpet() {
            this.selectedPanel = null;
            this.pickZone('carpet', 'Semua Riwayat Karpet & Flooring');
        },
        copyPn(pn) {
            if (!pn) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(pn).then(() => {
                    this.copiedPn = pn;
                    setTimeout(() => { if (this.copiedPn === pn) this.copiedPn = ''; }, 1800);
                });
            }
        },
        get filteredPnPanels() {
            const q = this.pnSearch.trim().toLowerCase();
            if (!q) return this.panels;
            return this.panels.filter(p =>
                String(p.code || '').toLowerCase().includes(q)
                || String(p.pn || '').toLowerCase().includes(q)
                || String(p.zone || '').toLowerCase().includes(q)
                || String(p.iw || '').toLowerCase().includes(q)
            );
        }
    }"
>
    {{-- Header --}}
    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.85rem; flex-wrap: wrap;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                <span style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text);">
                    Denah Karpet Kabin &bull; {{ $selectedReg }}
                </span>
                @if(!empty($carpetLayout['is_official_pdf']))
                    <span class="ach-status-pill ach-status-closed" style="font-size: 0.65rem;">
                        Official Drawing: {{ $carpetLayout['drawing_no'] }}
                    </span>
                @else
                    <span class="ach-sta-chip" style="font-size: 0.66rem;">
                        {{ $carpetLayout['drawing_no'] }}
                    </span>
                @endif
                <span class="ach-sta-chip" style="font-size: 0.66rem; background: rgba(53, 91, 245, 0.1); color: var(--cbm-blue);">
                    {{ count($cPanels) }} Panel Interaktif
                </span>
            </div>
            <p style="font-size: 0.72rem; color: var(--cbm-text-muted); margin: 0.25rem 0 0;">
                <strong>{{ $carpetLayout['title'] }}</strong> &bull;
                Kit PN: <code style="font-size: 0.7rem;">{{ $carpetLayout['kit_pn'] }}</code> &bull;
                Material: {{ $carpetLayout['raw_material'] }} &bull;
                Total Area: <strong>{{ $carpetLayout['total_area'] }}</strong>
            </p>
            <p style="font-size: 0.69rem; color: var(--cbm-text-muted); margin: 0.15rem 0 0;">
                Effectivity: {{ $carpetLayout['effectivity'] }}
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
            <button
                type="button"
                @click="selectAllCarpet()"
                class="ach-zone-btn"
                :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'carpet' }"
                title="Tampilkan seluruh riwayat pekerjaan & temuan karpet pada pesawat ini"
            >
                Riwayat Karpet ({{ $carpetGeneralStats['total'] ?? 0 }})
                @if(($carpetGeneralStats['open'] ?? 0) > 0)
                    <span class="ach-z-badge">{{ $carpetGeneralStats['open'] }}</span>
                @endif
            </button>
            <button
                type="button"
                @click="showPnTable = !showPnTable"
                class="mod-btn-outline"
                style="padding: 0.3rem 0.7rem; font-size: 0.72rem;"
            >
                <span x-text="showPnTable ? 'Sembunyikan Tabel Part Number' : 'Tabel Part Number (' + panels.length + ')'"></span>
            </button>
        </div>
    </div>

    {{-- Interactive SVG Aircraft Carpet Floorplan --}}
    <div style="margin-top: 0.9rem; overflow-x: auto; padding: 0.65rem; border-radius: 0.9rem; background: var(--cbm-bg-subtle); border: 1px solid var(--cbm-card-border);">
        <div style="min-width: {{ $isWide ? '980px' : '860px' }};">
            <svg viewBox="{{ $carpetLayout['viewbox'] }}" style="width: 100%; height: auto; display: block;" role="img" aria-label="{{ $carpetLayout['title'] }}">
                <defs>
                    <linearGradient id="carpetShellGrad-{{ $carpetLayout['family'] }}" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="rgba(148,163,184,0.16)" />
                        <stop offset="50%" stop-color="rgba(148,163,184,0.06)" />
                        <stop offset="100%" stop-color="rgba(148,163,184,0.16)" />
                    </linearGradient>
                </defs>

                {{-- Fuselage Aerodynamic Outline --}}
                @if($isWide)
                    <path
                        d="M 12,178 C 12,92 52,14 110,14 L 1125,14 C 1175,14 1218,75 1222,178 C 1218,281 1175,342 1125,342 L 110,342 C 52,342 12,264 12,178 Z"
                        fill="url(#carpetShellGrad-{{ $carpetLayout['family'] }})"
                        stroke="rgba(148,163,184,0.55)"
                        stroke-width="2"
                    />
                    {{-- Cockpit Windshield --}}
                    <path d="M 28,150 L 52,130 L 58,155 L 40,170 Z M 28,206 L 52,226 L 58,201 L 40,186 Z" fill="rgba(53,91,245,0.22)" stroke="rgba(53,91,245,0.55)" stroke-width="1.2" />
                    {{-- Door Labels --}}
                    <text x="90" y="10" font-size="8.5" font-weight="800" fill="var(--cbm-text-muted)" text-anchor="middle">DOOR 1R</text>
                    <text x="438" y="10" font-size="8.5" font-weight="800" fill="var(--cbm-text-muted)" text-anchor="middle">DOOR 2R</text>
                    <text x="945" y="10" font-size="8.5" font-weight="800" fill="var(--cbm-text-muted)" text-anchor="middle">DOOR 3R/4R</text>
                    <text x="90" y="353" font-size="8.5" font-weight="800" fill="var(--cbm-text-muted)" text-anchor="middle">DOOR 1L</text>
                    <text x="438" y="353" font-size="8.5" font-weight="800" fill="var(--cbm-text-muted)" text-anchor="middle">DOOR 2L</text>
                    <text x="945" y="353" font-size="8.5" font-weight="800" fill="var(--cbm-text-muted)" text-anchor="middle">DOOR 3L/4L</text>
                @else
                    <path
                        d="M 10,151 C 10,74 52,18 112,18 L 966,18 C 1020,18 1064,74 1070,151 C 1064,228 1020,284 966,284 L 112,284 C 52,284 10,228 10,151 Z"
                        fill="url(#carpetShellGrad-{{ $carpetLayout['family'] }})"
                        stroke="rgba(148,163,184,0.55)"
                        stroke-width="2"
                    />
                    {{-- Cockpit Windshield --}}
                    <path d="M 28,128 L 52,110 L 58,132 L 40,145 Z M 28,174 L 52,192 L 58,170 L 40,157 Z" fill="rgba(53,91,245,0.22)" stroke="rgba(53,91,245,0.55)" stroke-width="1.2" />
                    {{-- FWD & AFT Entry Door Labels --}}
                    <text x="112" y="12" font-size="8.5" font-weight="800" fill="var(--cbm-text-muted)" text-anchor="middle">FWD EXIT (1R)</text>
                    <text x="432" y="12" font-size="8.5" font-weight="800" fill="#10b981" text-anchor="middle">OVERWING EXIT RH</text>
                    <text x="942" y="12" font-size="8.5" font-weight="800" fill="var(--cbm-text-muted)" text-anchor="middle">AFT EXIT (2R)</text>
                    <text x="112" y="297" font-size="8.5" font-weight="800" fill="var(--cbm-text-muted)" text-anchor="middle">FWD ENTRY (1L)</text>
                    <text x="432" y="297" font-size="8.5" font-weight="800" fill="#10b981" text-anchor="middle">OVERWING EXIT LH</text>
                    <text x="942" y="297" font-size="8.5" font-weight="800" fill="var(--cbm-text-muted)" text-anchor="middle">AFT ENTRY (2L)</text>
                @endif

                {{-- FWD / AFT Direction Indicators --}}
                <text x="54" y="{{ $isWide ? 181 : 154 }}" font-size="8.5" font-weight="900" fill="var(--cbm-text-muted)" text-anchor="middle">FWD</text>
                <text x="{{ $isWide ? 1196 : 1030 }}" y="{{ $isWide ? 181 : 154 }}" font-size="8.5" font-weight="900" fill="var(--cbm-text-muted)" text-anchor="middle">AFT</text>

                {{-- Interactive Carpet Panels --}}
                @foreach($cPanels as $pIdx => $p)
                    @php
                        $pCode = (string) $p['code'];
                        $pStat = $carpetPanelStats[strtoupper($pCode)] ?? null;
                        $pOpen = (int) ($pStat['open'] ?? 0);
                        $pClosed = (int) ($pStat['closed'] ?? 0);
                        $cx = $p['x'] + ($p['w'] / 2);
                        $cy = $p['y'] + ($p['h'] / 2);
                        $isVerticalText = ($p['w'] <= 34 && $p['h'] >= 70);
                        $fontSize = $p['w'] < 32 ? 7.5 : ($p['h'] <= 20 ? 8 : 10);
                    @endphp
                    <g
                        style="cursor: pointer;"
                        @click="selectPanel(panels[{{ $pIdx }}])"
                    >
                        <title>{{ $pCode }} | PN: {{ $p['pn'] }} | Dimensi: {{ $p['dim'] }} | {{ $p['zone'] }}{{ $pOpen > 0 ? " ({$pOpen} Defect Open)" : ($pClosed > 0 ? " ({$pClosed} Closed)" : '') }}</title>
                        <rect
                            x="{{ $p['x'] }}"
                            y="{{ $p['y'] }}"
                            width="{{ $p['w'] }}"
                            height="{{ $p['h'] }}"
                            rx="3"
                            fill="{{ $p['color'] }}"
                            :fill-opacity="selectedPanel && selectedPanel.code === '{{ $pCode }}' ? 0.98 : 0.82"
                            :stroke="selectedPanel && selectedPanel.code === '{{ $pCode }}' ? '#355BF5' : '{{ $pOpen > 0 ? '#ef4444' : ($pClosed > 0 ? '#10b981' : '#1e293b') }}'"
                            :stroke-width="selectedPanel && selectedPanel.code === '{{ $pCode }}' ? 2.8 : {{ $pOpen > 0 ? 2.2 : 1.1 }}"
                        />
                        <text
                            x="{{ $cx }}"
                            y="{{ $cy + 3 }}"
                            font-size="{{ $fontSize }}"
                            font-weight="900"
                            fill="#0f172a"
                            text-anchor="middle"
                            style="pointer-events: none; user-select: none;"
                            @if($isVerticalText) transform="rotate(-90 {{ $cx }} {{ $cy }})" @endif
                        >{{ $pCode }}</text>

                        @if($pOpen > 0)
                            <circle cx="{{ $p['x'] + $p['w'] - 6 }}" cy="{{ $p['y'] + 6 }}" r="4.5" fill="#ef4444" stroke="#ffffff" stroke-width="1.2" />
                        @elseif($pClosed > 0)
                            <circle cx="{{ $p['x'] + $p['w'] - 6 }}" cy="{{ $p['y'] + 6 }}" r="4" fill="#10b981" stroke="#ffffff" stroke-width="1.1" />
                        @endif
                    </g>
                @endforeach
            </svg>
        </div>

        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap; margin-top: 0.5rem; font-size: 0.7rem; color: var(--cbm-text-muted);">
            <span>Klik panel karpet di atas untuk melihat <strong>Part Number resmi</strong>, <strong>dimensi (cm)</strong>, kode <strong>Interchangeable (I.W)</strong>, dan riwayat defect terkait.</span>
            <div style="display: inline-flex; align-items: center; gap: 0.75rem;">
                <span style="display: inline-flex; align-items: center; gap: 0.3rem;"><span style="width: 9px; height: 9px; border-radius: 999px; background: #ef4444; display: inline-block;"></span> Defect Open</span>
                <span style="display: inline-flex; align-items: center; gap: 0.3rem;"><span style="width: 9px; height: 9px; border-radius: 999px; background: #10b981; display: inline-block;"></span> Pernah Dikerjakan (Closed)</span>
            </div>
        </div>
    </div>

    {{-- Instant Selected Carpet Panel Specification Card --}}
    <div
        x-show="selectedPanel !== null"
        x-cloak
        x-transition.opacity.duration.150ms
        style="margin-top: 0.85rem; padding: 0.9rem 1.1rem; border-radius: 0.85rem; background: rgba(53, 91, 245, 0.06); border: 1.5px solid rgba(53, 91, 245, 0.32);"
    >
        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                <span
                    style="display: inline-flex; align-items: center; justify-content: center; min-width: 2.5rem; height: 2.1rem; padding: 0 0.6rem; border-radius: 0.55rem; font-weight: 900; font-size: 0.88rem; color: #0f172a; border: 1.5px solid rgba(15, 23, 42, 0.25);"
                    :style="{ background: selectedPanel ? selectedPanel.color : 'transparent' }"
                    x-text="selectedPanel ? selectedPanel.code : ''"
                ></span>
                <div>
                    <div style="font-size: 0.86rem; font-weight: 800; color: var(--cbm-text);" x-text="selectedPanel ? ('Panel Karpet ' + selectedPanel.code + ' — ' + selectedPanel.zone) : ''"></div>
                    <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.15rem; display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                        <span>Part Number: <strong style="color: var(--cbm-blue); font-family: monospace;" x-text="selectedPanel ? selectedPanel.pn : '-'"></strong></span>
                        <button
                            type="button"
                            @click="selectedPanel && copyPn(selectedPanel.pn)"
                            class="mod-btn-outline"
                            style="padding: 0.12rem 0.48rem; font-size: 0.67rem;"
                            x-text="selectedPanel && copiedPn === selectedPanel.pn ? 'Tersalin ✓' : 'Salin PN'"
                        ></button>
                        <span>&bull; Dimensi: <strong x-text="selectedPanel ? selectedPanel.dim : '-'"></strong></span>
                        <span>&bull; Luas: <strong x-text="selectedPanel ? selectedPanel.area : '-'"></strong></span>
                        <span>&bull; Jalur: <strong x-text="selectedPanel ? selectedPanel.lane : '-'"></strong></span>
                        <span>&bull; I.W (Interchangeable): <strong x-text="selectedPanel ? selectedPanel.iw : '-'"></strong></span>
                    </div>
                </div>
            </div>
            <button
                type="button"
                @click="selectedPanel = null; clearPicked();"
                class="mod-btn-outline"
                style="padding: 0.24rem 0.6rem; font-size: 0.7rem;"
            >
                Tutup Panel
            </button>
        </div>
    </div>

    {{-- Instant Carpet Defect Inspector (reuses shared Alpine inspector panel) --}}
    @include('livewire.aircraft.partials.location-inspector-panel', ['panelScope' => 'carpet'])

    {{-- Collapsible Official Part Number Catalog Table --}}
    <div x-show="showPnTable" x-cloak x-transition.opacity.duration.150ms style="margin-top: 0.95rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.65rem; flex-wrap: wrap; margin-bottom: 0.6rem;">
            <strong style="font-size: 0.8rem; color: var(--cbm-text);">
                Daftar Part Number &amp; Dimensi Karpet ({{ $carpetLayout['drawing_no'] }})
            </strong>
            <input
                type="search"
                x-model="pnSearch"
                class="cbm-form-input"
                placeholder="Cari kode panel (mis. D1, EFG2), Part Number, atau zona..."
                style="width: 100%; max-width: 20rem; padding: 0.35rem 0.75rem; font-size: 0.78rem;"
            >
        </div>
        <div class="mod-table-wrap" style="max-height: 20rem; overflow-y: auto; border: 1px solid var(--cbm-card-border); border-radius: 0.75rem;">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>KODE PANEL</th>
                        <th>PART NUMBER</th>
                        <th>DIMENSI</th>
                        <th>LUAS</th>
                        <th>ZONA &amp; JALUR</th>
                        <th>INTERCHANGEABLE (I.W)</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="p in filteredPnPanels" :key="p.code + '-' + p.pn">
                        <tr
                            @click="selectPanel(p)"
                            style="cursor: pointer;"
                            :style="{ background: selectedPanel && selectedPanel.code === p.code ? 'rgba(53, 91, 245, 0.1)' : '' }"
                        >
                            <td>
                                <span
                                    style="display: inline-flex; align-items: center; padding: 0.14rem 0.5rem; border-radius: 0.4rem; font-weight: 800; font-size: 0.75rem; color: #0f172a; border: 1px solid rgba(15,23,42,0.2);"
                                    :style="{ background: p.color }"
                                    x-text="p.code"
                                ></span>
                            </td>
                            <td style="font-family: monospace; font-weight: 700; color: var(--cbm-blue);" x-text="p.pn"></td>
                            <td x-text="p.dim"></td>
                            <td x-text="p.area"></td>
                            <td>
                                <div style="font-weight: 700; font-size: 0.78rem;" x-text="p.zone"></div>
                                <div style="font-size: 0.7rem; color: var(--cbm-text-muted);" x-text="p.lane"></div>
                            </td>
                            <td style="font-size: 0.76rem; color: var(--cbm-text-muted);" x-text="p.iw"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
