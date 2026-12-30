{{-- Aircraft Exterior Plain Technical Blueprint & Interactive 4-Angle Turntable (R11) --}}
@php
    $extGroups = \App\Support\AircraftExteriorSchema::groups();
    $extAreaMeta = [];
    foreach ($extGroups as $gKey => $gDef) {
        foreach ($gDef['areas'] as $aKey => $aDef) {
            $extAreaMeta[$aKey] = $aDef + ['group' => $gKey, 'group_label' => $gDef['label']];
        }
    }

    $liveryData = $livery ?? \App\Support\AircraftLiverySchema::resolve($selectedAircraft?->maskapai ?? null, $selectedReg ?? null);

    $layoutKey = strtoupper((string) ($oemLayout['key'] ?? $oemLayout['family'] ?? $acType ?? 'B738'));
    $isTurboprop = str_contains($layoutKey, 'ATR');
    $isWidebody = str_contains($layoutKey, 'A330') || str_contains($layoutKey, '330') || str_contains($layoutKey, '777') || str_contains($layoutKey, '787');
    $airframeBadge = $isTurboprop
        ? 'Turboprop High-Wing (ATR 72)'
        : ($isWidebody ? 'Widebody Twin-Jet (A330)' : 'Narrowbody Twin-Jet (B737 / A320)');

    $areaClass = function (string $areaKey) use ($detailExteriorArea, $exteriorAreaMap): string {
        $stat = $exteriorAreaMap[$areaKey] ?? null;
        if ($detailExteriorArea === $areaKey) {
            return 'is-active';
        }
        if ($stat && ($stat['open'] ?? 0) > 0) {
            return 'has-open';
        }
        if ($stat && ($stat['closed'] ?? 0) > 0) {
            return 'has-closed';
        }

        return '';
    };
    $areaOpen = fn (string $areaKey): int => (int) ($exteriorAreaMap[$areaKey]['open'] ?? 0);
    $areaClosed = fn (string $areaKey): int => (int) ($exteriorAreaMap[$areaKey]['closed'] ?? 0);
    $areaPaintingOpen = fn (string $areaKey): int => (int) ($exteriorAreaMap[$areaKey]['painting_open'] ?? 0);

    // Clean plain technical blueprint fills so defect highlights stand out immediately
    $plainFill = function (string $areaKey, string $neutralFill = 'rgba(148, 163, 184, 0.12)') use ($detailExteriorArea, $detailExteriorGroup, $exteriorAreaMap, $extAreaMeta): string {
        $st = $exteriorAreaMap[$areaKey] ?? null;
        $areaGroup = $extAreaMeta[$areaKey]['group'] ?? '';
        if ($detailExteriorArea === $areaKey || ($detailExteriorArea === '' && $detailExteriorGroup !== '' && $detailExteriorGroup === $areaGroup)) {
            return 'rgba(53, 91, 245, 0.42)';
        }
        if ($st && ($st['open'] ?? 0) > 0) {
            return 'rgba(245, 158, 11, 0.44)';
        }
        if ($st && ($st['closed'] ?? 0) > 0) {
            return 'rgba(16, 185, 129, 0.30)';
        }

        return $neutralFill;
    };

    $plainStroke = function (string $areaKey, string $neutralStroke = 'rgba(148, 163, 184, 0.52)') use ($detailExteriorArea, $detailExteriorGroup, $exteriorAreaMap, $extAreaMeta): string {
        $st = $exteriorAreaMap[$areaKey] ?? null;
        $areaGroup = $extAreaMeta[$areaKey]['group'] ?? '';
        if ($detailExteriorArea === $areaKey || ($detailExteriorArea === '' && $detailExteriorGroup !== '' && $detailExteriorGroup === $areaGroup)) {
            return '#355BF5';
        }
        if ($st && ($st['open'] ?? 0) > 0) {
            return '#f59e0b';
        }
        if ($st && ($st['closed'] ?? 0) > 0) {
            return '#10b981';
        }

        return $neutralStroke;
    };

    $plainStrokeWidth = function (string $areaKey, float $baseWidth = 1.4) use ($detailExteriorArea, $detailExteriorGroup, $exteriorAreaMap, $extAreaMeta): string {
        $st = $exteriorAreaMap[$areaKey] ?? null;
        $areaGroup = $extAreaMeta[$areaKey]['group'] ?? '';
        if ($detailExteriorArea === $areaKey || ($detailExteriorArea === '' && $detailExteriorGroup !== '' && $detailExteriorGroup === $areaGroup) || ($st && (($st['open'] ?? 0) > 0 || ($st['closed'] ?? 0) > 0))) {
            return '2.2';
        }

        return (string) $baseWidth;
    };

    $svgTitle = function (string $areaKey) use ($extAreaMeta, $areaOpen, $areaClosed): string {
        $label = $extAreaMeta[$areaKey]['label'] ?? strtoupper(str_replace('_', ' ', $areaKey));

        return "{$label} — {$areaOpen($areaKey)} Open, {$areaClosed($areaKey)} Closed";
    };

    $r = $isTurboprop ? 25 : ($isWidebody ? 40 : 32);
    $yTop = 170 - $r;
    $yBot = 170 + $r;
    $wsOuter = (int) round($r * 0.56);
    $wsInner = (int) round($r * 0.48);

    $sTop = $isWidebody ? 116 : 124;
    $sBot = $isWidebody ? 196 : 192;
@endphp

<div
    class="ach-blueprint-card"
    id="aircraft-exterior-blueprint"
    style="margin-top: 1rem;"
    x-data="{
        extMode: 'turntable',
        angle: 0,
        angles: ['Sisi Kiri (LH / Port)', 'Tampak Atas (Top-Down)', 'Sisi Kanan (RH / Starboard)', 'Tampak Bawah (Belly)'],
        dragging: false,
        dragMoved: false,
        startX: 0,
        dragDelta: 0,
        startDrag(e) {
            if (e.type === 'mousedown' && e.button !== 0) return;
            this.dragging = true;
            this.dragMoved = false;
            this.dragDelta = 0;
            this.startX = e.touches ? e.touches[0].clientX : e.clientX;
        },
        moveDrag(e) {
            if (!this.dragging) return;
            const x = e.touches ? e.touches[0].clientX : e.clientX;
            this.dragDelta = x - this.startX;
            if (Math.abs(this.dragDelta) > 10) {
                this.dragMoved = true;
            }
            if (Math.abs(this.dragDelta) >= 65) {
                const step = this.dragDelta > 0 ? 1 : -1;
                this.angle = (this.angle + step + 4) % 4;
                this.startX = x;
                this.dragDelta = 0;
            }
        },
        endDrag() {
            this.dragging = false;
            this.dragDelta = 0;
        },
        stepAngle(dir) {
            this.extMode = 'turntable';
            this.angle = (this.angle + dir + 4) % 4;
        }
    }"
>
    {{-- Header --}}
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <span style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text);">
                    Denah Eksterior &amp; Painting &bull; {{ $selectedReg }}
                </span>
                <span class="ach-sta-chip" style="font-size: 0.68rem; font-weight: 700; background: var(--cbm-bg-subtle); border: 1px solid var(--cbm-card-border); color: var(--cbm-text);">
                    {{ $liveryData['airline'] }} ({{ $liveryData['aoc'] }})
                </span>
                <span class="ach-sta-chip" style="font-size: 0.68rem; font-weight: 700; background: rgba(53, 91, 245, 0.1); color: var(--cbm-blue);">
                    {{ $airframeBadge }}
                </span>
                @if($detailExteriorArea !== '')
                    <span class="ach-sta-chip" style="background: var(--cbm-blue); color: #fff;">
                        Filter Eksterior: {{ $extAreaMeta[$detailExteriorArea]['label'] ?? strtoupper(str_replace('_', ' ', $detailExteriorArea)) }}
                    </span>
                @elseif($detailExteriorGroup !== '')
                    <span class="ach-sta-chip" style="background: var(--cbm-blue); color: #fff;">
                        Filter Grup Eksterior: {{ $extGroups[$detailExteriorGroup]['label'] ?? strtoupper(str_replace('_', ' ', $detailExteriorGroup)) }}
                    </span>
                @endif
            </div>
            <p style="font-size: 0.72rem; color: var(--cbm-text-muted); margin: 0.2rem 0 0;">
                Geser kanan/kiri pada denah pesawat (atau pakai slider) untuk memutar sudut pandang LH / Atas / RH / Belly. Tampilan polos agar titik defect langsung terlihat jelas.
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.65rem; font-size: 0.68rem; color: var(--cbm-text-muted); flex-wrap: wrap;">
            <span style="display: inline-flex; align-items: center; gap: 0.3rem;">
                <span style="width: 10px; height: 10px; border-radius: 2px; border: 1px solid rgba(148, 163, 184, 0.55); background: rgba(148, 163, 184, 0.14); display: inline-block;"></span>
                Normal
            </span>
            <span style="display: inline-flex; align-items: center; gap: 0.3rem; color: #d97706;">
                <span style="width: 10px; height: 10px; border-radius: 2px; border: 1px solid #f59e0b; background: rgba(245, 158, 11, 0.44); display: inline-block;"></span>
                Painting / Finding Open
            </span>
            <span style="display: inline-flex; align-items: center; gap: 0.3rem; color: #10b981;">
                <span style="width: 10px; height: 10px; border-radius: 2px; border: 1px solid #10b981; background: rgba(16, 185, 129, 0.30); display: inline-block;"></span>
                Closed
            </span>
        </div>
    </div>

    {{-- Quick Exterior Group Pills + View Angle Switcher --}}
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.65rem; flex-wrap: wrap; margin-top: 0.65rem;">
        <div class="ach-blueprint-zones" style="margin-top: 0;">
            <button
                type="button"
                @click="clearPicked()"
                class="ach-zone-btn {{ ($detailExteriorGroup === '' && $detailExteriorArea === '') ? 'is-active' : '' }}"
            >
                Semua Eksterior
            </button>
            @foreach($extGroups as $gKey => $gDef)
                @php $gStat = $exteriorGroupStats[$gKey] ?? ['open' => 0, 'closed' => 0, 'total' => 0]; @endphp
                <button
                    wire:key="ext-pill-{{ $gKey }}"
                    type="button"
                    @click="pickExtGroup('{{ $gKey }}', @js($gDef['label']))" :class="{ 'is-active': selectedKind === 'ext_group' && selectedKey === '{{ $gKey }}' }"
                    class="ach-zone-btn {{ $detailExteriorGroup === $gKey ? 'is-active' : '' }}"
                >
                    {{ $gDef['label'] }}
                    @if($gStat['open'] > 0)
                        <span class="ach-z-badge">{{ $gStat['open'] }}</span>
                    @elseif($gStat['closed'] > 0)
                        <span class="ach-z-badge" style="background: rgba(16, 185, 129, 0.2); color: #10b981;">{{ $gStat['closed'] }}</span>
                    @endif
                </button>
            @endforeach
            @if($detailExteriorGroup !== '' || $detailExteriorArea !== '')
                <button
                    type="button"
                    @click="clearPicked()"
                    style="font-size: 0.72rem; font-weight: 700; color: #ef4444; background: transparent; border: none; cursor: pointer; text-decoration: underline; margin-left: 0.35rem;"
                >
                    Reset Filter Eksterior
                </button>
            @endif
        </div>

        <div class="ach-ext-view-toggle">
            <button type="button" @click="extMode = 'turntable'; angle = 0" class="ach-ext-view-btn is-active" :class="{ 'is-active': extMode === 'turntable' && angle === 0 }">Sisi Kiri (LH)</button>
            <button type="button" @click="extMode = 'turntable'; angle = 1" class="ach-ext-view-btn" :class="{ 'is-active': extMode === 'turntable' && angle === 1 }">Tampak Atas</button>
            <button type="button" @click="extMode = 'turntable'; angle = 2" class="ach-ext-view-btn" :class="{ 'is-active': extMode === 'turntable' && angle === 2 }">Sisi Kanan (RH)</button>
            <button type="button" @click="extMode = 'turntable'; angle = 3" class="ach-ext-view-btn" :class="{ 'is-active': extMode === 'turntable' && angle === 3 }">Tampak Bawah</button>
            <button type="button" @click="extMode = 'all'" class="ach-ext-view-btn" :class="{ 'is-active': extMode === 'all' }">Atas &amp; Samping</button>
        </div>
    </div>

    {{-- Interactive Drag-to-Rotate Control Strip --}}
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap; margin-top: 0.65rem; padding: 0.45rem 0.75rem; border-radius: 0.65rem; background: var(--cbm-bg-subtle); border: 1px solid var(--cbm-card-border);">
        <div style="display: flex; align-items: center; gap: 0.45rem;">
            <button type="button" @click="stepAngle(-1)" class="ach-ext-view-btn" style="border: 1px solid var(--cbm-card-border); padding: 0.2rem 0.55rem;" title="Putar Kiri">◀ Geser Kiri</button>
            <span style="font-size: 0.72rem; font-weight: 800; color: var(--cbm-text);" x-text="extMode === 'all' ? 'Tampilan Gabungan (Sisi Kiri LH + Tampak Atas)' : angles[angle]">
                Sisi Kiri (LH / Port)
            </span>
            <button type="button" @click="stepAngle(1)" class="ach-ext-view-btn" style="border: 1px solid var(--cbm-card-border); padding: 0.2rem 0.55rem;" title="Putar Kanan">Geser Kanan ▶</button>
        </div>
        <div style="display: flex; align-items: center; gap: 0.5rem; flex: 1; max-width: 240px; min-width: 150px;">
            <span style="font-size: 0.66rem; font-weight: 700; color: var(--cbm-text-muted);">Sudut:</span>
            <input
                type="range"
                min="0"
                max="3"
                step="1"
                x-model.number="angle"
                @input="extMode = 'turntable'"
                aria-label="Putar sudut pandang pesawat eksterior"
                style="width: 100%; accent-color: var(--cbm-blue); cursor: ew-resize;"
            />
        </div>
    </div>

    {{-- Interactive Drag Canvas Wrapper --}}
    <div
        @mousedown="startDrag($event)"
        @mousemove="moveDrag($event)"
        @mouseup="endDrag()"
        @mouseleave="endDrag()"
        @touchstart.passive="startDrag($event)"
        @touchmove.passive="moveDrag($event)"
        @touchend="endDrag()"
        @click.capture="if (dragMoved) { $event.stopPropagation(); $event.preventDefault(); dragMoved = false; }"
        :style="{ cursor: dragging ? 'grabbing' : 'grab' }"
    >

    {{-- ======================================================================== --}}
    {{-- VIEW A: SIDE PROFILE ELEVATION (LH PORT = angle 0, RH STARBOARD = angle 2) --}}
    {{-- ======================================================================== --}}
    @foreach([['idx' => 0, 'side' => 'LH', 'mirror' => false, 'label' => 'Sisi Kiri (LH / Port Elevation • Entry Doors L1/L2, Vertical Fin, Engine & Landing Gear)'], ['idx' => 2, 'side' => 'RH', 'mirror' => true, 'label' => 'Sisi Kanan (RH / Starboard Elevation • Cargo Doors FWD/AFT, Service Doors R1/R2 & Landing Gear)']] as $sideCfg)
    @php
        $isRh = $sideCfg['mirror'];
        $mlgKey = $isRh ? 'mlg_rh' : 'mlg_lh';
        $tx = fn (float $x): float => $isRh ? (980 - $x) : $x;
    @endphp
    <div
        class="ach-ext-svg-wrap"
        x-show="{{ $isRh ? "extMode === 'turntable' && angle === 2" : "(extMode === 'turntable' && angle === 0) || extMode === 'all'" }}"
        @if($isRh) style="display: none;" @endif
    >
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.25rem;">
            <span style="font-size: 0.66rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: var(--cbm-text-muted);">
                {{ $sideCfg['label'] }}
            </span>
            <span style="font-size: 0.64rem; font-weight: 700; color: var(--cbm-text-muted);">↔ Drag kanan/kiri untuk putar pesawat</span>
        </div>

        <svg viewBox="0 0 980 265" style="width: 100%; min-width: 720px; height: auto; max-height: 255px; display: block; margin: 0 auto;" role="img" aria-label="Aircraft Side Profile {{ $sideCfg['side'] }} ({{ $airframeBadge }})">
            <g class="ach-ext-svg-decor" opacity="0.42">
                <line x1="22" y1="248" x2="958" y2="248" stroke="currentColor" stroke-width="1" stroke-dasharray="6 4" />
                @if($isRh)
                    <text x="26" y="20" font-size="9" font-weight="700" class="ach-ext-svg-sub">◀ TAIL / FIN (AFT)</text>
                    <text x="954" y="20" text-anchor="end" font-size="9" font-weight="700" class="ach-ext-svg-sub">NOSE (FWD) ▶</text>
                @else
                    <text x="26" y="20" font-size="9" font-weight="700" class="ach-ext-svg-sub">◀ NOSE (FWD)</text>
                    <text x="954" y="20" text-anchor="end" font-size="9" font-weight="700" class="ach-ext-svg-sub">TAIL / FIN (AFT) ▶</text>
                @endif
            </g>

            {{-- Plain Technical Airframe Outline (Mirrored horizontally for RH Starboard) --}}
            <g @if($isRh) transform="translate(980,0) scale(-1,1)" @endif>
                @if($isTurboprop)
                    {{-- ATR 72 Side Profile (Plain Technical CAD) --}}
                    <polygon @click="if (!dragMoved) pickExtArea('vertical_stabilizer', @js($extAreaMeta['vertical_stabilizer']['label'] ?? 'VERTICAL STABILIZER'))" class="ach-ext-svg-zone" points="748,148 852,32 886,32 856,156" fill="{{ $plainFill('vertical_stabilizer') }}" stroke="{{ $plainStroke('vertical_stabilizer') }}" stroke-width="{{ $plainStrokeWidth('vertical_stabilizer', 1.6) }}"><title>{{ $svgTitle('vertical_stabilizer') }}</title></polygon>
                    <polygon @click="if (!dragMoved) pickExtArea('rudder', @js($extAreaMeta['rudder']['label'] ?? 'RUDDER'))" class="ach-ext-svg-zone" points="886,32 912,32 882,158 856,156" fill="{{ $plainFill('rudder') }}" stroke="{{ $plainStroke('rudder') }}" stroke-width="{{ $plainStrokeWidth('rudder', 1.4) }}"><title>{{ $svgTitle('rudder') }}</title></polygon>

                    <path @click="if (!dragMoved) pickExtArea('horizontal_stabilizer', @js($extAreaMeta['horizontal_stabilizer']['label'] ?? 'HORIZONTAL STABILIZER'))" class="ach-ext-svg-zone" d="M830,30 Q842,22 894,24 L894,35 L830,35 Z" fill="{{ $plainFill('horizontal_stabilizer') }}" stroke="{{ $plainStroke('horizontal_stabilizer') }}" stroke-width="{{ $plainStrokeWidth('horizontal_stabilizer', 1.5) }}"><title>{{ $svgTitle('horizontal_stabilizer') }}</title></path>
                    <polygon @click="if (!dragMoved) pickExtArea('elevator', @js($extAreaMeta['elevator']['label'] ?? 'ELEVATOR'))" class="ach-ext-svg-zone" points="894,24 926,27 926,34 894,35" fill="{{ $plainFill('elevator') }}" stroke="{{ $plainStroke('elevator') }}" stroke-width="{{ $plainStrokeWidth('elevator', 1.3) }}"><title>{{ $svgTitle('elevator') }}</title></polygon>

                    <path @click="if (!dragMoved) pickExtArea('radome', @js($extAreaMeta['radome']['label'] ?? 'RADOME'))" class="ach-ext-svg-zone" d="M52,186 C56,168 80,156 112,152 L112,202 C82,202 56,196 52,186 Z" fill="{{ $plainFill('radome') }}" stroke="{{ $plainStroke('radome') }}" stroke-width="{{ $plainStrokeWidth('radome', 1.7) }}"><title>{{ $svgTitle('radome') }}</title></path>
                    <path @click="if (!dragMoved) pickExtArea('fwd_fuselage', @js($extAreaMeta['fwd_fuselage']['label'] ?? 'FWD FUSELAGE'))" class="ach-ext-svg-zone" d="M112,152 Q134,146 154,146 L310,146 L310,202 L112,202 Z" fill="{{ $plainFill('fwd_fuselage') }}" stroke="{{ $plainStroke('fwd_fuselage') }}" stroke-width="{{ $plainStrokeWidth('fwd_fuselage', 1.6) }}"><title>{{ $svgTitle('fwd_fuselage') }}</title></path>
                    <rect @click="if (!dragMoved) pickExtArea('mid_fuselage', @js($extAreaMeta['mid_fuselage']['label'] ?? 'MID FUSELAGE'))" class="ach-ext-svg-zone" x="310" y="146" width="256" height="56" fill="{{ $plainFill('mid_fuselage') }}" stroke="{{ $plainStroke('mid_fuselage') }}" stroke-width="{{ $plainStrokeWidth('mid_fuselage', 1.6) }}"><title>{{ $svgTitle('mid_fuselage') }}</title></rect>
                    <path @click="if (!dragMoved) pickExtArea('aft_fuselage', @js($extAreaMeta['aft_fuselage']['label'] ?? 'AFT FUSELAGE'))" class="ach-ext-svg-zone" d="M566,146 L750,148 L750,188 L566,202 Z" fill="{{ $plainFill('aft_fuselage') }}" stroke="{{ $plainStroke('aft_fuselage') }}" stroke-width="{{ $plainStrokeWidth('aft_fuselage', 1.6) }}"><title>{{ $svgTitle('aft_fuselage') }}</title></path>
                    <path @click="if (!dragMoved) pickExtArea('tail_cone', @js($extAreaMeta['tail_cone']['label'] ?? 'TAIL CONE'))" class="ach-ext-svg-zone" d="M750,148 L926,158 L926,166 L750,188 Z" fill="{{ $plainFill('tail_cone') }}" stroke="{{ $plainStroke('tail_cone') }}" stroke-width="{{ $plainStrokeWidth('tail_cone', 1.6) }}"><title>{{ $svgTitle('tail_cone') }}</title></path>

                    <g class="ach-ext-svg-decor" opacity="0.55">
                        <path d="M114,157 L142,152 L146,162 L116,163 Z" fill="var(--cbm-text)" />
                        @for($wx = 202; $wx <= 682; $wx += 22)
                            <rect x="{{ $wx }}" y="164" width="7.5" height="9.5" rx="3" fill="var(--cbm-text)" opacity="0.35" />
                        @endfor
                    </g>

                    <path @click="if (!dragMoved) pickExtArea('upper_wing', @js($extAreaMeta['upper_wing']['label'] ?? 'UPPER WING'))" class="ach-ext-svg-zone" d="M368,146 Q418,134 494,140 L494,154 L368,154 Z" fill="{{ $plainFill('upper_wing') }}" stroke="{{ $plainStroke('upper_wing') }}" stroke-width="{{ $plainStrokeWidth('upper_wing', 1.5) }}"><title>{{ $svgTitle('upper_wing') }}</title></path>
                    <rect @click="if (!dragMoved) pickExtArea('leading_edge', @js($extAreaMeta['leading_edge']['label'] ?? 'LEADING EDGE'))" class="ach-ext-svg-zone" x="358" y="143" width="14" height="10" rx="3" fill="{{ $plainFill('leading_edge') }}" stroke="{{ $plainStroke('leading_edge') }}" stroke-width="{{ $plainStrokeWidth('leading_edge', 1.3) }}"><title>{{ $svgTitle('leading_edge') }}</title></rect>
                    <rect @click="if (!dragMoved) pickExtArea('flaps', @js($extAreaMeta['flaps']['label'] ?? 'FLAPS'))" class="ach-ext-svg-zone" x="494" y="143" width="22" height="9" rx="2" fill="{{ $plainFill('flaps') }}" stroke="{{ $plainStroke('flaps') }}" stroke-width="{{ $plainStrokeWidth('flaps', 1.3) }}"><title>{{ $svgTitle('flaps') }}</title></rect>

                    <line x1="316" y1="112" x2="316" y2="196" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" opacity="0.55" class="ach-ext-svg-decor" />
                    <path @click="if (!dragMoved) pickExtArea('inlet', @js($extAreaMeta['inlet']['label'] ?? 'INLET'))" class="ach-ext-svg-zone" d="M312,154 Q320,145 334,146 L334,164 Q320,165 312,154 Z" fill="{{ $plainFill('inlet') }}" stroke="{{ $plainStroke('inlet') }}" stroke-width="{{ $plainStrokeWidth('inlet', 1.4) }}"><title>{{ $svgTitle('inlet') }}</title></path>
                    <rect @click="if (!dragMoved) pickExtArea('cowling', @js($extAreaMeta['cowling']['label'] ?? 'COWLING'))" class="ach-ext-svg-zone" x="334" y="146" width="44" height="19" rx="2" fill="{{ $plainFill('cowling') }}" stroke="{{ $plainStroke('cowling') }}" stroke-width="{{ $plainStrokeWidth('cowling', 1.4) }}"><title>{{ $svgTitle('cowling') }}</title></rect>
                    <rect @click="if (!dragMoved) pickExtArea('nacelle', @js($extAreaMeta['nacelle']['label'] ?? 'NACELLE'))" class="ach-ext-svg-zone" x="378" y="147" width="42" height="17" rx="2" fill="{{ $plainFill('nacelle') }}" stroke="{{ $plainStroke('nacelle') }}" stroke-width="{{ $plainStrokeWidth('nacelle', 1.4) }}"><title>{{ $svgTitle('nacelle') }}</title></rect>
                    <polygon @click="if (!dragMoved) pickExtArea('exhaust', @js($extAreaMeta['exhaust']['label'] ?? 'EXHAUST'))" class="ach-ext-svg-zone" points="420,149 440,152 440,160 420,163" fill="{{ $plainFill('exhaust') }}" stroke="{{ $plainStroke('exhaust') }}" stroke-width="{{ $plainStrokeWidth('exhaust', 1.3) }}"><title>{{ $svgTitle('exhaust') }}</title></polygon>

                    <path @click="if (!dragMoved) pickExtArea('belly', @js($extAreaMeta['belly']['label'] ?? 'BELLY'))" class="ach-ext-svg-zone" d="M352,196 L532,196 Q526,210 502,210 L382,210 Q358,210 352,196 Z" fill="{{ $plainFill('belly') }}" stroke="{{ $plainStroke('belly') }}" stroke-width="{{ $plainStrokeWidth('belly', 1.5) }}"><title>{{ $svgTitle('belly') }}</title></path>

                    @if(! $isRh)
                        <rect @click="if (!dragMoved) pickExtArea('cargo_doors', @js($extAreaMeta['cargo_doors']['label'] ?? 'CARGO DOORS'))" class="ach-ext-svg-zone" x="158" y="160" width="28" height="34" rx="3" fill="{{ $plainFill('cargo_doors') }}" stroke="{{ $plainStroke('cargo_doors') }}" stroke-width="{{ $plainStrokeWidth('cargo_doors', 1.4) }}"><title>{{ $svgTitle('cargo_doors') }}</title></rect>
                        <rect @click="if (!dragMoved) pickExtArea('pax_doors', @js($extAreaMeta['pax_doors']['label'] ?? 'PAX DOORS'))" class="ach-ext-svg-zone" x="700" y="156" width="20" height="34" rx="3" fill="{{ $plainFill('pax_doors') }}" stroke="{{ $plainStroke('pax_doors') }}" stroke-width="{{ $plainStrokeWidth('pax_doors', 1.4) }}"><title>{{ $svgTitle('pax_doors') }}</title></rect>
                    @else
                        <rect @click="if (!dragMoved) pickExtArea('pax_doors', @js($extAreaMeta['pax_doors']['label'] ?? 'PAX DOORS'))" class="ach-ext-svg-zone" x="700" y="158" width="18" height="30" rx="3" fill="{{ $plainFill('pax_doors') }}" stroke="{{ $plainStroke('pax_doors') }}" stroke-width="{{ $plainStrokeWidth('pax_doors', 1.4) }}"><title>{{ $svgTitle('pax_doors') }}</title></rect>
                    @endif

                    <g @click="if (!dragMoved) pickExtArea('nlg', @js($extAreaMeta['nlg']['label'] ?? 'NLG'))" class="ach-ext-svg-zone">
                        <title>{{ $svgTitle('nlg') }}</title>
                        <line x1="134" y1="202" x2="134" y2="236" stroke="{{ $plainStroke('nlg') }}" stroke-width="3.2" />
                        <circle cx="134" cy="239" r="9" fill="{{ $plainFill('nlg') }}" stroke="{{ $plainStroke('nlg') }}" stroke-width="2" />
                        <circle cx="134" cy="239" r="3" fill="var(--cbm-text-muted)" class="ach-ext-svg-decor" />
                    </g>
                    <rect @click="if (!dragMoved) pickExtArea('gear_doors', @js($extAreaMeta['gear_doors']['label'] ?? 'GEAR DOORS'))" class="ach-ext-svg-zone" x="424" y="206" width="52" height="10" rx="2" fill="{{ $plainFill('gear_doors') }}" stroke="{{ $plainStroke('gear_doors') }}" stroke-width="{{ $plainStrokeWidth('gear_doors', 1.3) }}"><title>{{ $svgTitle('gear_doors') }}</title></rect>
                    <g @click="if (!dragMoved) pickExtArea('{{ $mlgKey }}', @js($extAreaMeta[$mlgKey]['label'] ?? strtoupper(str_replace('_', ' ', $mlgKey))))" class="ach-ext-svg-zone">
                        <title>{{ $svgTitle($mlgKey) }}</title>
                        <line x1="450" y1="216" x2="450" y2="235" stroke="{{ $plainStroke($mlgKey) }}" stroke-width="3.6" />
                        <circle cx="444" cy="237" r="10.5" fill="{{ $plainFill($mlgKey) }}" stroke="{{ $plainStroke($mlgKey) }}" stroke-width="2" />
                        <circle cx="458" cy="237" r="10.5" fill="{{ $plainFill($mlgKey) }}" stroke="{{ $plainStroke($mlgKey) }}" stroke-width="2" />
                    </g>
                @else
                    {{-- JET SIDE PROFILE (Plain Technical CAD — B737/A320 & A330) --}}
                    <polygon @click="if (!dragMoved) pickExtArea('vertical_stabilizer', @js($extAreaMeta['vertical_stabilizer']['label'] ?? 'VERTICAL STABILIZER'))" class="ach-ext-svg-zone" points="724,{{ $sTop + 3 }} 852,24 888,24 854,{{ $sTop + 20 }}" fill="{{ $plainFill('vertical_stabilizer') }}" stroke="{{ $plainStroke('vertical_stabilizer') }}" stroke-width="{{ $plainStrokeWidth('vertical_stabilizer', 1.7) }}"><title>{{ $svgTitle('vertical_stabilizer') }}</title></polygon>
                    <polygon @click="if (!dragMoved) pickExtArea('rudder', @js($extAreaMeta['rudder']['label'] ?? 'RUDDER'))" class="ach-ext-svg-zone" points="888,24 916,26 882,{{ $sTop + 22 }} 854,{{ $sTop + 20 }}" fill="{{ $plainFill('rudder') }}" stroke="{{ $plainStroke('rudder') }}" stroke-width="{{ $plainStrokeWidth('rudder', 1.5) }}"><title>{{ $svgTitle('rudder') }}</title></polygon>

                    <path @click="if (!dragMoved) pickExtArea('radome', @js($extAreaMeta['radome']['label'] ?? 'RADOME'))" class="ach-ext-svg-zone" d="M48,172 C52,150 76,136 112,{{ $sTop + 6 }} L112,{{ $sBot }} C78,{{ $sBot }} 52,186 48,172 Z" fill="{{ $plainFill('radome') }}" stroke="{{ $plainStroke('radome') }}" stroke-width="{{ $plainStrokeWidth('radome', 1.8) }}"><title>{{ $svgTitle('radome') }}</title></path>
                    <path @click="if (!dragMoved) pickExtArea('fwd_fuselage', @js($extAreaMeta['fwd_fuselage']['label'] ?? 'FWD FUSELAGE'))" class="ach-ext-svg-zone" d="M112,{{ $sTop + 6 }} Q138,{{ $sTop }} 164,{{ $sTop }} L306,{{ $sTop }} L306,{{ $sBot }} L112,{{ $sBot }} Z" fill="{{ $plainFill('fwd_fuselage') }}" stroke="{{ $plainStroke('fwd_fuselage') }}" stroke-width="{{ $plainStrokeWidth('fwd_fuselage', 1.7) }}"><title>{{ $svgTitle('fwd_fuselage') }}</title></path>
                    <rect @click="if (!dragMoved) pickExtArea('mid_fuselage', @js($extAreaMeta['mid_fuselage']['label'] ?? 'MID FUSELAGE'))" class="ach-ext-svg-zone" x="306" y="{{ $sTop }}" width="262" height="{{ $sBot - $sTop }}" fill="{{ $plainFill('mid_fuselage') }}" stroke="{{ $plainStroke('mid_fuselage') }}" stroke-width="{{ $plainStrokeWidth('mid_fuselage', 1.7) }}"><title>{{ $svgTitle('mid_fuselage') }}</title></rect>
                    <path @click="if (!dragMoved) pickExtArea('aft_fuselage', @js($extAreaMeta['aft_fuselage']['label'] ?? 'AFT FUSELAGE'))" class="ach-ext-svg-zone" d="M568,{{ $sTop }} L752,{{ $sTop + 4 }} L752,{{ $sBot - 16 }} L568,{{ $sBot }} Z" fill="{{ $plainFill('aft_fuselage') }}" stroke="{{ $plainStroke('aft_fuselage') }}" stroke-width="{{ $plainStrokeWidth('aft_fuselage', 1.7) }}"><title>{{ $svgTitle('aft_fuselage') }}</title></path>
                    <path @click="if (!dragMoved) pickExtArea('tail_cone', @js($extAreaMeta['tail_cone']['label'] ?? 'TAIL CONE'))" class="ach-ext-svg-zone" d="M752,{{ $sTop + 4 }} L938,148 L938,158 L752,{{ $sBot - 16 }} Z" fill="{{ $plainFill('tail_cone') }}" stroke="{{ $plainStroke('tail_cone') }}" stroke-width="{{ $plainStrokeWidth('tail_cone', 1.7) }}"><title>{{ $svgTitle('tail_cone') }}</title></path>

                    <g class="ach-ext-svg-decor" opacity="0.58">
                        <path d="M108,148 L138,{{ $sTop + 10 }} L142,{{ $sTop + 21 }} L110,156 Z" fill="var(--cbm-text)" />
                        @for($wx = 186; $wx <= 692; $wx += 18)
                            <rect x="{{ $wx }}" y="{{ $sTop + 26 }}" width="6.5" height="9.5" rx="3" fill="var(--cbm-text)" opacity="0.35" />
                        @endfor
                    </g>

                    <path @click="if (!dragMoved) pickExtArea('horizontal_stabilizer', @js($extAreaMeta['horizontal_stabilizer']['label'] ?? 'HORIZONTAL STABILIZER'))" class="ach-ext-svg-zone" d="M812,150 Q836,142 886,146 L886,156 L812,156 Z" fill="{{ $plainFill('horizontal_stabilizer') }}" stroke="{{ $plainStroke('horizontal_stabilizer') }}" stroke-width="{{ $plainStrokeWidth('horizontal_stabilizer', 1.5) }}"><title>{{ $svgTitle('horizontal_stabilizer') }}</title></path>
                    <polygon @click="if (!dragMoved) pickExtArea('elevator', @js($extAreaMeta['elevator']['label'] ?? 'ELEVATOR'))" class="ach-ext-svg-zone" points="886,146 916,149 916,155 886,156" fill="{{ $plainFill('elevator') }}" stroke="{{ $plainStroke('elevator') }}" stroke-width="{{ $plainStrokeWidth('elevator', 1.3) }}"><title>{{ $svgTitle('elevator') }}</title></polygon>

                    <rect @click="if (!dragMoved) pickExtArea('pax_doors', @js($extAreaMeta['pax_doors']['label'] ?? 'PAX DOORS'))" class="ach-ext-svg-zone" x="154" y="{{ $sTop + 14 }}" width="18" height="36" rx="4" fill="{{ $plainFill('pax_doors') }}" stroke="{{ $plainStroke('pax_doors') }}" stroke-width="{{ $plainStrokeWidth('pax_doors', 1.4) }}"><title>{{ $svgTitle('pax_doors') }}</title></rect>
                    <rect @click="if (!dragMoved) pickExtArea('pax_doors', @js($extAreaMeta['pax_doors']['label'] ?? 'PAX DOORS'))" class="ach-ext-svg-zone" x="422" y="{{ $sTop + 18 }}" width="13" height="24" rx="3" fill="{{ $plainFill('pax_doors') }}" stroke="{{ $plainStroke('pax_doors') }}" stroke-width="{{ $plainStrokeWidth('pax_doors', 1.2) }}"><title>{{ $svgTitle('pax_doors') }}</title></rect>
                    <rect @click="if (!dragMoved) pickExtArea('pax_doors', @js($extAreaMeta['pax_doors']['label'] ?? 'PAX DOORS'))" class="ach-ext-svg-zone" x="440" y="{{ $sTop + 18 }}" width="13" height="24" rx="3" fill="{{ $plainFill('pax_doors') }}" stroke="{{ $plainStroke('pax_doors') }}" stroke-width="{{ $plainStrokeWidth('pax_doors', 1.2) }}"><title>{{ $svgTitle('pax_doors') }}</title></rect>
                    <rect @click="if (!dragMoved) pickExtArea('pax_doors', @js($extAreaMeta['pax_doors']['label'] ?? 'PAX DOORS'))" class="ach-ext-svg-zone" x="708" y="{{ $sTop + 14 }}" width="18" height="34" rx="4" fill="{{ $plainFill('pax_doors') }}" stroke="{{ $plainStroke('pax_doors') }}" stroke-width="{{ $plainStrokeWidth('pax_doors', 1.4) }}"><title>{{ $svgTitle('pax_doors') }}</title></rect>

                    @if($isRh)
                        <rect @click="if (!dragMoved) pickExtArea('cargo_doors', @js($extAreaMeta['cargo_doors']['label'] ?? 'CARGO DOORS'))" class="ach-ext-svg-zone" x="224" y="{{ $sBot - 22 }}" width="42" height="18" rx="3" fill="{{ $plainFill('cargo_doors') }}" stroke="{{ $plainStroke('cargo_doors') }}" stroke-width="{{ $plainStrokeWidth('cargo_doors', 1.4) }}"><title>{{ $svgTitle('cargo_doors') }}</title></rect>
                        <rect @click="if (!dragMoved) pickExtArea('cargo_doors', @js($extAreaMeta['cargo_doors']['label'] ?? 'CARGO DOORS'))" class="ach-ext-svg-zone" x="604" y="{{ $sBot - 24 }}" width="42" height="17" rx="3" fill="{{ $plainFill('cargo_doors') }}" stroke="{{ $plainStroke('cargo_doors') }}" stroke-width="{{ $plainStrokeWidth('cargo_doors', 1.4) }}"><title>{{ $svgTitle('cargo_doors') }}</title></rect>
                    @endif

                    <path @click="if (!dragMoved) pickExtArea('belly', @js($extAreaMeta['belly']['label'] ?? 'BELLY'))" class="ach-ext-svg-zone" d="M318,{{ $sBot - 4 }} L548,{{ $sBot - 4 }} Q536,{{ $sBot + 12 }} 504,{{ $sBot + 12 }} L356,{{ $sBot + 12 }} Q328,{{ $sBot + 12 }} 318,{{ $sBot - 4 }} Z" fill="{{ $plainFill('belly') }}" stroke="{{ $plainStroke('belly') }}" stroke-width="{{ $plainStrokeWidth('belly', 1.5) }}"><title>{{ $svgTitle('belly') }}</title></path>

                    <path @click="if (!dragMoved) pickExtArea('upper_wing', @js($extAreaMeta['upper_wing']['label'] ?? 'UPPER WING'))" class="ach-ext-svg-zone" d="M352,{{ $sBot - 12 }} Q410,{{ $sBot - 22 }} 512,{{ $sBot - 10 }} L512,{{ $sBot - 2 }} L352,{{ $sBot - 4 }} Z" fill="{{ $plainFill('upper_wing') }}" stroke="{{ $plainStroke('upper_wing') }}" stroke-width="{{ $plainStrokeWidth('upper_wing', 1.4) }}"><title>{{ $svgTitle('upper_wing') }}</title></path>
                    <path @click="if (!dragMoved) pickExtArea('winglet', @js($extAreaMeta['winglet']['label'] ?? 'WINGLET'))" class="ach-ext-svg-zone" d="M510,{{ $sBot - 11 }} L528,{{ $sBot - 32 }} L538,{{ $sBot - 30 }} L524,{{ $sBot - 4 }} Z" fill="{{ $plainFill('winglet') }}" stroke="{{ $plainStroke('winglet') }}" stroke-width="{{ $plainStrokeWidth('winglet', 1.4) }}"><title>{{ $svgTitle('winglet') }}</title></path>

                    <polygon @click="if (!dragMoved) pickExtArea('pylon', @js($extAreaMeta['pylon']['label'] ?? 'PYLON'))" class="ach-ext-svg-zone" points="354,{{ $sBot - 4 }} 414,{{ $sBot - 4 }} 406,{{ $sBot + 8 }} 358,{{ $sBot + 8 }}" fill="{{ $plainFill('pylon') }}" stroke="{{ $plainStroke('pylon') }}" stroke-width="{{ $plainStrokeWidth('pylon', 1.3) }}"><title>{{ $svgTitle('pylon') }}</title></polygon>
                    <path @click="if (!dragMoved) pickExtArea('inlet', @js($extAreaMeta['inlet']['label'] ?? 'INLET'))" class="ach-ext-svg-zone" d="M326,{{ $sBot + 10 }} Q319,{{ $sBot + 22 }} 326,{{ $sBot + 34 }} L342,{{ $sBot + 36 }} L342,{{ $sBot + 7 }} Z" fill="{{ $plainFill('inlet') }}" stroke="{{ $plainStroke('inlet') }}" stroke-width="{{ $plainStrokeWidth('inlet', 1.4) }}"><title>{{ $svgTitle('inlet') }}</title></path>
                    <rect @click="if (!dragMoved) pickExtArea('cowling', @js($extAreaMeta['cowling']['label'] ?? 'COWLING'))" class="ach-ext-svg-zone" x="342" y="{{ $sBot + 7 }}" width="40" height="29" fill="{{ $plainFill('cowling') }}" stroke="{{ $plainStroke('cowling') }}" stroke-width="{{ $plainStrokeWidth('cowling', 1.5) }}"><title>{{ $svgTitle('cowling') }}</title></rect>
                    <polygon @click="if (!dragMoved) pickExtArea('nacelle', @js($extAreaMeta['nacelle']['label'] ?? 'NACELLE'))" class="ach-ext-svg-zone" points="382,{{ $sBot + 7 }} 414,{{ $sBot + 11 }} 414,{{ $sBot + 32 }} 382,{{ $sBot + 36 }}" fill="{{ $plainFill('nacelle') }}" stroke="{{ $plainStroke('nacelle') }}" stroke-width="{{ $plainStrokeWidth('nacelle', 1.4) }}"><title>{{ $svgTitle('nacelle') }}</title></polygon>
                    <polygon @click="if (!dragMoved) pickExtArea('exhaust', @js($extAreaMeta['exhaust']['label'] ?? 'EXHAUST'))" class="ach-ext-svg-zone" points="414,{{ $sBot + 14 }} 438,{{ $sBot + 18 }} 438,{{ $sBot + 25 }} 414,{{ $sBot + 29 }}" fill="{{ $plainFill('exhaust') }}" stroke="{{ $plainStroke('exhaust') }}" stroke-width="{{ $plainStrokeWidth('exhaust', 1.3) }}"><title>{{ $svgTitle('exhaust') }}</title></polygon>

                    <g @click="if (!dragMoved) pickExtArea('nlg', @js($extAreaMeta['nlg']['label'] ?? 'NLG'))" class="ach-ext-svg-zone">
                        <title>{{ $svgTitle('nlg') }}</title>
                        <line x1="146" y1="{{ $sBot }}" x2="146" y2="236" stroke="{{ $plainStroke('nlg') }}" stroke-width="3.2" />
                        <circle cx="146" cy="239" r="9" fill="{{ $plainFill('nlg') }}" stroke="{{ $plainStroke('nlg') }}" stroke-width="2" />
                        <circle cx="146" cy="239" r="3" fill="var(--cbm-text-muted)" class="ach-ext-svg-decor" />
                    </g>
                    <rect @click="if (!dragMoved) pickExtArea('gear_doors', @js($extAreaMeta['gear_doors']['label'] ?? 'GEAR DOORS'))" class="ach-ext-svg-zone" x="454" y="{{ $sBot + 10 }}" width="46" height="10" rx="2" fill="{{ $plainFill('gear_doors') }}" stroke="{{ $plainStroke('gear_doors') }}" stroke-width="{{ $plainStrokeWidth('gear_doors', 1.3) }}"><title>{{ $svgTitle('gear_doors') }}</title></rect>
                    <g @click="if (!dragMoved) pickExtArea('{{ $mlgKey }}', @js($extAreaMeta[$mlgKey]['label'] ?? strtoupper(str_replace('_', ' ', $mlgKey))))" class="ach-ext-svg-zone">
                        <title>{{ $svgTitle($mlgKey) }}</title>
                        <line x1="477" y1="{{ $sBot + 20 }}" x2="477" y2="235" stroke="{{ $plainStroke($mlgKey) }}" stroke-width="3.8" />
                        <circle cx="468" cy="236" r="11.5" fill="{{ $plainFill($mlgKey) }}" stroke="{{ $plainStroke($mlgKey) }}" stroke-width="2" />
                        <circle cx="486" cy="236" r="11.5" fill="{{ $plainFill($mlgKey) }}" stroke="{{ $plainStroke($mlgKey) }}" stroke-width="2" />
                    </g>
                @endif
            </g>

            {{-- Clean Un-Mirrored Technical Component Labels --}}
            <g class="ach-ext-svg-decor">
                @if($isTurboprop)
                    <text x="{{ $tx(84) }}" y="183" text-anchor="middle" font-size="7.5" font-weight="900" class="ach-ext-svg-label">RADOME</text>
                    <text x="{{ $tx(242) }}" y="188" text-anchor="middle" font-size="8" font-weight="800" class="ach-ext-svg-label">FWD FUSELAGE</text>
                    <text x="{{ $tx(498) }}" y="186" text-anchor="middle" font-size="8" font-weight="900" class="ach-ext-svg-label">MID FUSELAGE</text>
                    <text x="{{ $tx(632) }}" y="186" text-anchor="middle" font-size="8" font-weight="800" class="ach-ext-svg-label">AFT FUSELAGE</text>
                    <text x="{{ $tx(366) }}" y="159" text-anchor="middle" font-size="7" font-weight="900" class="ach-ext-svg-label">TURBOPROP</text>
                    <text x="{{ $tx(442) }}" y="206" text-anchor="middle" font-size="6.8" font-weight="800" class="ach-ext-svg-label">BELLY / SPONSON</text>
                    <text x="{{ $tx(842) }}" y="102" text-anchor="middle" font-size="8.5" font-weight="900" class="ach-ext-svg-label">V-STAB</text>
                    <text x="{{ $tx(886) }}" y="102" text-anchor="middle" font-size="7" font-weight="800" class="ach-ext-svg-label">RUD</text>
                    <text x="{{ $tx(822) }}" y="18" text-anchor="middle" font-size="7.2" font-weight="800" class="ach-ext-svg-sub">T-TAIL H-STAB &amp; ELEV</text>
                    <text x="{{ $tx(134) }}" y="260" text-anchor="middle" font-size="7.5" font-weight="800" class="ach-ext-svg-sub">NLG</text>
                    <text x="{{ $tx(451) }}" y="260" text-anchor="middle" font-size="7.5" font-weight="800" class="ach-ext-svg-sub">MLG {{ $sideCfg['side'] }} &amp; GEAR DOORS</text>
                @else
                    <text x="{{ $tx(82) }}" y="173" text-anchor="middle" font-size="7.5" font-weight="900" class="ach-ext-svg-label">RADOME</text>
                    <text x="{{ $tx(236) }}" y="{{ $sTop + 16 }}" text-anchor="middle" font-size="8" font-weight="800" class="ach-ext-svg-label">FWD FUSELAGE</text>
                    <text x="{{ $tx(438) }}" y="{{ $sTop + 16 }}" text-anchor="middle" font-size="8.2" font-weight="900" class="ach-ext-svg-label">MID FUSELAGE</text>
                    <text x="{{ $tx(640) }}" y="{{ $sTop + 16 }}" text-anchor="middle" font-size="8" font-weight="800" class="ach-ext-svg-label">AFT FUSELAGE</text>
                    <text x="{{ $tx(486) }}" y="{{ $sBot + 6 }}" text-anchor="middle" font-size="7" font-weight="800" class="ach-ext-svg-label">BELLY FAIRING</text>
                    <text x="{{ $tx(366) }}" y="{{ $sBot + 25 }}" text-anchor="middle" font-size="8" font-weight="900" class="ach-ext-svg-label">ENGINE</text>
                    <text x="{{ $tx(536) }}" y="{{ $sBot - 35 }}" text-anchor="middle" font-size="6.8" font-weight="800" class="ach-ext-svg-sub">WINGLET</text>
                    <text x="{{ $tx(836) }}" y="88" text-anchor="middle" font-size="9" font-weight="900" class="ach-ext-svg-label">V-STAB</text>
                    <text x="{{ $tx(886) }}" y="88" text-anchor="middle" font-size="7.2" font-weight="800" class="ach-ext-svg-label">RUD</text>
                    <text x="{{ $tx(860) }}" y="170" text-anchor="middle" font-size="7" font-weight="800" class="ach-ext-svg-sub">H-STAB / ELEV</text>
                    <text x="{{ $tx(920) }}" y="156" text-anchor="middle" font-size="6.8" font-weight="800" class="ach-ext-svg-label">APU</text>
                    <text x="{{ $tx(146) }}" y="260" text-anchor="middle" font-size="7.5" font-weight="800" class="ach-ext-svg-sub">NLG</text>
                    <text x="{{ $tx(477) }}" y="260" text-anchor="middle" font-size="7.5" font-weight="800" class="ach-ext-svg-sub">MLG {{ $sideCfg['side'] }} &amp; GEAR DOORS</text>
                    @if($isRh)
                        <text x="{{ $tx(245) }}" y="{{ $sBot - 10 }}" text-anchor="middle" font-size="6.8" font-weight="800" class="ach-ext-svg-label">FWD CARGO</text>
                        <text x="{{ $tx(625) }}" y="{{ $sBot - 13 }}" text-anchor="middle" font-size="6.8" font-weight="800" class="ach-ext-svg-label">AFT CARGO</text>
                    @endif
                @endif
            </g>
        </svg>
    </div>
    @endforeach

    {{-- ======================================================================== --}}
    {{-- VIEW B: TOP-DOWN PLANFORM (angle 1 or extMode === 'all')                 --}}
    {{-- ======================================================================== --}}
    <div class="ach-ext-svg-wrap" x-show="(extMode === 'turntable' && angle === 1) || extMode === 'all'">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.25rem;">
            <span style="font-size: 0.66rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: var(--cbm-text-muted);">
                Tampak Atas (Top-Down Planform &bull; Semua 28 Sub-Area Eksterior)
            </span>
            <span style="font-size: 0.64rem; font-weight: 700; color: var(--cbm-text-muted);">↔ Drag kanan/kiri untuk putar pesawat</span>
        </div>
        <svg viewBox="0 0 980 340" style="width: 100%; min-width: 720px; height: auto; max-height: 310px; display: block; margin: 0 auto;" role="img" aria-label="Aircraft Exterior Top-Down Blueprint ({{ $airframeBadge }})">
            <g class="ach-ext-svg-decor" opacity="0.38">
                <line x1="22" y1="170" x2="958" y2="170" stroke="currentColor" stroke-width="0.8" stroke-dasharray="5 5" />
                <text x="26" y="20" font-size="9" font-weight="700" class="ach-ext-svg-sub">◀ NOSE (FWD)</text>
                <text x="954" y="20" text-anchor="end" font-size="9" font-weight="700" class="ach-ext-svg-sub">TAIL (AFT) ▶</text>
                <text x="26" y="42" font-size="8.5" font-weight="700" class="ach-ext-svg-sub">STARBOARD / RH</text>
                <text x="26" y="328" font-size="8.5" font-weight="700" class="ach-ext-svg-sub">PORT / LH</text>
            </g>

            @if($isTurboprop)
                <polygon @click="if (!dragMoved) pickExtArea('leading_edge', @js($extAreaMeta['leading_edge']['label'] ?? 'LEADING EDGE'))" class="ach-ext-svg-zone" points="376,{{ $yTop }} 404,24 416,24 392,{{ $yTop }}" fill="{{ $plainFill('leading_edge') }}" stroke="{{ $plainStroke('leading_edge') }}" stroke-width="{{ $plainStrokeWidth('leading_edge', 1.4) }}"><title>{{ $svgTitle('leading_edge') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('upper_wing', @js($extAreaMeta['upper_wing']['label'] ?? 'UPPER WING'))" class="ach-ext-svg-zone" points="392,{{ $yTop }} 416,24 449,24 466,{{ $yTop }}" fill="{{ $plainFill('upper_wing') }}" stroke="{{ $plainStroke('upper_wing') }}" stroke-width="{{ $plainStrokeWidth('upper_wing', 1.6) }}"><title>{{ $svgTitle('upper_wing') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('flaps', @js($extAreaMeta['flaps']['label'] ?? 'FLAPS'))" class="ach-ext-svg-zone" points="466,{{ $yTop }} 457,86 471,86 482,{{ $yTop }}" fill="{{ $plainFill('flaps') }}" stroke="{{ $plainStroke('flaps') }}" stroke-width="{{ $plainStrokeWidth('flaps', 1.3) }}"><title>{{ $svgTitle('flaps') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('trailing_edge', @js($extAreaMeta['trailing_edge']['label'] ?? 'TRAILING EDGE'))" class="ach-ext-svg-zone" points="457,86 453,62 466,62 471,86" fill="{{ $plainFill('trailing_edge') }}" stroke="{{ $plainStroke('trailing_edge') }}" stroke-width="{{ $plainStrokeWidth('trailing_edge', 1.2) }}"><title>{{ $svgTitle('trailing_edge') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('aileron', @js($extAreaMeta['aileron']['label'] ?? 'AILERON'))" class="ach-ext-svg-zone" points="453,62 449,24 460,24 466,62" fill="{{ $plainFill('aileron') }}" stroke="{{ $plainStroke('aileron') }}" stroke-width="{{ $plainStrokeWidth('aileron', 1.3) }}"><title>{{ $svgTitle('aileron') }}</title></polygon>
                <path @click="if (!dragMoved) pickExtArea('winglet', @js($extAreaMeta['winglet']['label'] ?? 'WINGLET'))" class="ach-ext-svg-zone" d="M404,24 Q432,12 460,24 Z" fill="{{ $plainFill('winglet') }}" stroke="{{ $plainStroke('winglet') }}" stroke-width="{{ $plainStrokeWidth('winglet', 1.5) }}"><title>{{ $svgTitle('winglet') }}</title></path>

                <polygon @click="if (!dragMoved) pickExtArea('leading_edge', @js($extAreaMeta['leading_edge']['label'] ?? 'LEADING EDGE'))" class="ach-ext-svg-zone" points="376,{{ $yBot }} 404,316 416,316 392,{{ $yBot }}" fill="{{ $plainFill('leading_edge') }}" stroke="{{ $plainStroke('leading_edge') }}" stroke-width="{{ $plainStrokeWidth('leading_edge', 1.4) }}"><title>{{ $svgTitle('leading_edge') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('lower_wing', @js($extAreaMeta['lower_wing']['label'] ?? 'LOWER WING'))" class="ach-ext-svg-zone" points="392,{{ $yBot }} 416,316 449,316 466,{{ $yBot }}" fill="{{ $plainFill('lower_wing') }}" stroke="{{ $plainStroke('lower_wing') }}" stroke-width="{{ $plainStrokeWidth('lower_wing', 1.6) }}"><title>{{ $svgTitle('lower_wing') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('flaps', @js($extAreaMeta['flaps']['label'] ?? 'FLAPS'))" class="ach-ext-svg-zone" points="466,{{ $yBot }} 457,254 471,254 482,{{ $yBot }}" fill="{{ $plainFill('flaps') }}" stroke="{{ $plainStroke('flaps') }}" stroke-width="{{ $plainStrokeWidth('flaps', 1.3) }}"><title>{{ $svgTitle('flaps') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('trailing_edge', @js($extAreaMeta['trailing_edge']['label'] ?? 'TRAILING EDGE'))" class="ach-ext-svg-zone" points="457,254 453,278 466,278 471,254" fill="{{ $plainFill('trailing_edge') }}" stroke="{{ $plainStroke('trailing_edge') }}" stroke-width="{{ $plainStrokeWidth('trailing_edge', 1.2) }}"><title>{{ $svgTitle('trailing_edge') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('aileron', @js($extAreaMeta['aileron']['label'] ?? 'AILERON'))" class="ach-ext-svg-zone" points="453,278 449,316 460,316 466,278" fill="{{ $plainFill('aileron') }}" stroke="{{ $plainStroke('aileron') }}" stroke-width="{{ $plainStrokeWidth('aileron', 1.3) }}"><title>{{ $svgTitle('aileron') }}</title></polygon>
                <path @click="if (!dragMoved) pickExtArea('winglet', @js($extAreaMeta['winglet']['label'] ?? 'WINGLET'))" class="ach-ext-svg-zone" d="M404,316 Q432,328 460,316 Z" fill="{{ $plainFill('winglet') }}" stroke="{{ $plainStroke('winglet') }}" stroke-width="{{ $plainStrokeWidth('winglet', 1.5) }}"><title>{{ $svgTitle('winglet') }}</title></path>

                @foreach([['y' => 104, 'label' => 'ENG 2'], ['y' => 236, 'label' => 'ENG 1']] as $eng)
                    <g>
                        <line x1="308" y1="{{ $eng['y'] - 24 }}" x2="308" y2="{{ $eng['y'] + 24 }}" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" opacity="0.55" class="ach-ext-svg-decor" />
                        <path @click="if (!dragMoved) pickExtArea('inlet', @js($extAreaMeta['inlet']['label'] ?? 'INLET'))" class="ach-ext-svg-zone" d="M306,{{ $eng['y'] }} Q312,{{ $eng['y'] - 9 }} 326,{{ $eng['y'] - 9 }} L326,{{ $eng['y'] + 9 }} Q312,{{ $eng['y'] + 9 }} 306,{{ $eng['y'] }} Z" fill="{{ $plainFill('inlet') }}" stroke="{{ $plainStroke('inlet') }}" stroke-width="{{ $plainStrokeWidth('inlet', 1.4) }}"><title>{{ $svgTitle('inlet') }}</title></path>
                        <rect @click="if (!dragMoved) pickExtArea('cowling', @js($extAreaMeta['cowling']['label'] ?? 'COWLING'))" class="ach-ext-svg-zone" x="326" y="{{ $eng['y'] - 10 }}" width="34" height="20" rx="2" fill="{{ $plainFill('cowling') }}" stroke="{{ $plainStroke('cowling') }}" stroke-width="{{ $plainStrokeWidth('cowling', 1.4) }}"><title>{{ $svgTitle('cowling') }}</title></rect>
                        <rect @click="if (!dragMoved) pickExtArea('nacelle', @js($extAreaMeta['nacelle']['label'] ?? 'NACELLE'))" class="ach-ext-svg-zone" x="360" y="{{ $eng['y'] - 9 }}" width="34" height="18" rx="2" fill="{{ $plainFill('nacelle') }}" stroke="{{ $plainStroke('nacelle') }}" stroke-width="{{ $plainStrokeWidth('nacelle', 1.4) }}"><title>{{ $svgTitle('nacelle') }}</title></rect>
                        <polygon @click="if (!dragMoved) pickExtArea('pylon', @js($extAreaMeta['pylon']['label'] ?? 'PYLON'))" class="ach-ext-svg-zone" points="394,{{ $eng['y'] - 7 }} 430,{{ $eng['y'] - 5 }} 430,{{ $eng['y'] + 5 }} 394,{{ $eng['y'] + 7 }}" fill="{{ $plainFill('pylon') }}" stroke="{{ $plainStroke('pylon') }}" stroke-width="{{ $plainStrokeWidth('pylon', 1.3) }}"><title>{{ $svgTitle('pylon') }}</title></polygon>
                        <polygon @click="if (!dragMoved) pickExtArea('exhaust', @js($extAreaMeta['exhaust']['label'] ?? 'EXHAUST'))" class="ach-ext-svg-zone" points="430,{{ $eng['y'] - 5 }} 448,{{ $eng['y'] - 3 }} 448,{{ $eng['y'] + 3 }} 430,{{ $eng['y'] + 5 }}" fill="{{ $plainFill('exhaust') }}" stroke="{{ $plainStroke('exhaust') }}" stroke-width="{{ $plainStrokeWidth('exhaust', 1.3) }}"><title>{{ $svgTitle('exhaust') }}</title></polygon>
                        <text x="360" y="{{ $eng['y'] + 3 }}" text-anchor="middle" font-size="8" font-weight="800" class="ach-ext-svg-label">{{ $eng['label'] }}</text>
                    </g>
                @endforeach

                <polygon @click="if (!dragMoved) pickExtArea('horizontal_stabilizer', @js($extAreaMeta['horizontal_stabilizer']['label'] ?? 'HORIZONTAL STABILIZER'))" class="ach-ext-svg-zone" points="828,156 878,156 894,94 858,94" fill="{{ $plainFill('horizontal_stabilizer') }}" stroke="{{ $plainStroke('horizontal_stabilizer') }}" stroke-width="{{ $plainStrokeWidth('horizontal_stabilizer', 1.5) }}"><title>{{ $svgTitle('horizontal_stabilizer') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('elevator', @js($extAreaMeta['elevator']['label'] ?? 'ELEVATOR'))" class="ach-ext-svg-zone" points="878,156 894,94 908,96 894,156" fill="{{ $plainFill('elevator') }}" stroke="{{ $plainStroke('elevator') }}" stroke-width="{{ $plainStrokeWidth('elevator', 1.3) }}"><title>{{ $svgTitle('elevator') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('horizontal_stabilizer', @js($extAreaMeta['horizontal_stabilizer']['label'] ?? 'HORIZONTAL STABILIZER'))" class="ach-ext-svg-zone" points="828,184 878,184 894,246 858,246" fill="{{ $plainFill('horizontal_stabilizer') }}" stroke="{{ $plainStroke('horizontal_stabilizer') }}" stroke-width="{{ $plainStrokeWidth('horizontal_stabilizer', 1.5) }}"><title>{{ $svgTitle('horizontal_stabilizer') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('elevator', @js($extAreaMeta['elevator']['label'] ?? 'ELEVATOR'))" class="ach-ext-svg-zone" points="878,184 894,246 908,244 894,184" fill="{{ $plainFill('elevator') }}" stroke="{{ $plainStroke('elevator') }}" stroke-width="{{ $plainStrokeWidth('elevator', 1.3) }}"><title>{{ $svgTitle('elevator') }}</title></polygon>
            @else
                <polygon @click="if (!dragMoved) pickExtArea('leading_edge', @js($extAreaMeta['leading_edge']['label'] ?? 'LEADING EDGE'))" class="ach-ext-svg-zone" points="326,{{ $yTop }} 500,26 516,26 350,{{ $yTop }}" fill="{{ $plainFill('leading_edge') }}" stroke="{{ $plainStroke('leading_edge') }}" stroke-width="{{ $plainStrokeWidth('leading_edge', 1.4) }}"><title>{{ $svgTitle('leading_edge') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('upper_wing', @js($extAreaMeta['upper_wing']['label'] ?? 'UPPER WING'))" class="ach-ext-svg-zone" points="350,{{ $yTop }} 516,26 560,26 508,{{ $yTop }}" fill="{{ $plainFill('upper_wing') }}" stroke="{{ $plainStroke('upper_wing') }}" stroke-width="{{ $plainStrokeWidth('upper_wing', 1.6) }}"><title>{{ $svgTitle('upper_wing') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('flaps', @js($extAreaMeta['flaps']['label'] ?? 'FLAPS'))" class="ach-ext-svg-zone" points="508,{{ $yTop }} 534,82 553,82 532,{{ $yTop }}" fill="{{ $plainFill('flaps') }}" stroke="{{ $plainStroke('flaps') }}" stroke-width="{{ $plainStrokeWidth('flaps', 1.3) }}"><title>{{ $svgTitle('flaps') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('trailing_edge', @js($extAreaMeta['trailing_edge']['label'] ?? 'TRAILING EDGE'))" class="ach-ext-svg-zone" points="534,82 544,60 562,60 553,82" fill="{{ $plainFill('trailing_edge') }}" stroke="{{ $plainStroke('trailing_edge') }}" stroke-width="{{ $plainStrokeWidth('trailing_edge', 1.2) }}"><title>{{ $svgTitle('trailing_edge') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('aileron', @js($extAreaMeta['aileron']['label'] ?? 'AILERON'))" class="ach-ext-svg-zone" points="544,60 560,26 575,26 562,60" fill="{{ $plainFill('aileron') }}" stroke="{{ $plainStroke('aileron') }}" stroke-width="{{ $plainStrokeWidth('aileron', 1.3) }}"><title>{{ $svgTitle('aileron') }}</title></polygon>
                <path @click="if (!dragMoved) pickExtArea('winglet', @js($extAreaMeta['winglet']['label'] ?? 'WINGLET'))" class="ach-ext-svg-zone" d="M500,26 L530,11 L584,15 L575,26 Z" fill="{{ $plainFill('winglet') }}" stroke="{{ $plainStroke('winglet') }}" stroke-width="{{ $plainStrokeWidth('winglet', 1.5) }}"><title>{{ $svgTitle('winglet') }}</title></path>

                <polygon @click="if (!dragMoved) pickExtArea('leading_edge', @js($extAreaMeta['leading_edge']['label'] ?? 'LEADING EDGE'))" class="ach-ext-svg-zone" points="326,{{ $yBot }} 500,314 516,314 350,{{ $yBot }}" fill="{{ $plainFill('leading_edge') }}" stroke="{{ $plainStroke('leading_edge') }}" stroke-width="{{ $plainStrokeWidth('leading_edge', 1.4) }}"><title>{{ $svgTitle('leading_edge') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('lower_wing', @js($extAreaMeta['lower_wing']['label'] ?? 'LOWER WING'))" class="ach-ext-svg-zone" points="350,{{ $yBot }} 516,314 560,314 508,{{ $yBot }}" fill="{{ $plainFill('lower_wing') }}" stroke="{{ $plainStroke('lower_wing') }}" stroke-width="{{ $plainStrokeWidth('lower_wing', 1.6) }}"><title>{{ $svgTitle('lower_wing') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('flaps', @js($extAreaMeta['flaps']['label'] ?? 'FLAPS'))" class="ach-ext-svg-zone" points="508,{{ $yBot }} 534,258 553,258 532,{{ $yBot }}" fill="{{ $plainFill('flaps') }}" stroke="{{ $plainStroke('flaps') }}" stroke-width="{{ $plainStrokeWidth('flaps', 1.3) }}"><title>{{ $svgTitle('flaps') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('trailing_edge', @js($extAreaMeta['trailing_edge']['label'] ?? 'TRAILING EDGE'))" class="ach-ext-svg-zone" points="534,258 544,280 562,280 553,258" fill="{{ $plainFill('trailing_edge') }}" stroke="{{ $plainStroke('trailing_edge') }}" stroke-width="{{ $plainStrokeWidth('trailing_edge', 1.2) }}"><title>{{ $svgTitle('trailing_edge') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('aileron', @js($extAreaMeta['aileron']['label'] ?? 'AILERON'))" class="ach-ext-svg-zone" points="544,280 560,314 575,314 562,280" fill="{{ $plainFill('aileron') }}" stroke="{{ $plainStroke('aileron') }}" stroke-width="{{ $plainStrokeWidth('aileron', 1.3) }}"><title>{{ $svgTitle('aileron') }}</title></polygon>
                <path @click="if (!dragMoved) pickExtArea('winglet', @js($extAreaMeta['winglet']['label'] ?? 'WINGLET'))" class="ach-ext-svg-zone" d="M500,314 L530,329 L584,325 L575,314 Z" fill="{{ $plainFill('winglet') }}" stroke="{{ $plainStroke('winglet') }}" stroke-width="{{ $plainStrokeWidth('winglet', 1.5) }}"><title>{{ $svgTitle('winglet') }}</title></path>

                @php
                    $engOffsets = $isWidebody
                        ? [['y' => 86, 'h' => 17, 'label' => 'ENG 2'], ['y' => 254, 'h' => 17, 'label' => 'ENG 1']]
                        : [['y' => 92, 'h' => 14, 'label' => 'ENG 2'], ['y' => 248, 'h' => 14, 'label' => 'ENG 1']];
                @endphp
                @foreach($engOffsets as $eng)
                    <g>
                        <polygon @click="if (!dragMoved) pickExtArea('pylon', @js($extAreaMeta['pylon']['label'] ?? 'PYLON'))" class="ach-ext-svg-zone" points="386,{{ $eng['y'] - 5 }} 448,{{ $eng['y'] - 4 }} 448,{{ $eng['y'] + 4 }} 386,{{ $eng['y'] + 5 }}" fill="{{ $plainFill('pylon') }}" stroke="{{ $plainStroke('pylon') }}" stroke-width="{{ $plainStrokeWidth('pylon', 1.3) }}"><title>{{ $svgTitle('pylon') }}</title></polygon>
                        <path @click="if (!dragMoved) pickExtArea('inlet', @js($extAreaMeta['inlet']['label'] ?? 'INLET'))" class="ach-ext-svg-zone" d="M320,{{ $eng['y'] - $eng['h'] + 3 }} Q312,{{ $eng['y'] }} 320,{{ $eng['y'] + $eng['h'] - 3 }} L334,{{ $eng['y'] + $eng['h'] }} L334,{{ $eng['y'] - $eng['h'] }} Z" fill="{{ $plainFill('inlet') }}" stroke="{{ $plainStroke('inlet') }}" stroke-width="{{ $plainStrokeWidth('inlet', 1.4) }}"><title>{{ $svgTitle('inlet') }}</title></path>
                        <rect @click="if (!dragMoved) pickExtArea('cowling', @js($extAreaMeta['cowling']['label'] ?? 'COWLING'))" class="ach-ext-svg-zone" x="334" y="{{ $eng['y'] - $eng['h'] }}" width="32" height="{{ $eng['h'] * 2 }}" fill="{{ $plainFill('cowling') }}" stroke="{{ $plainStroke('cowling') }}" stroke-width="{{ $plainStrokeWidth('cowling', 1.5) }}"><title>{{ $svgTitle('cowling') }}</title></rect>
                        <polygon @click="if (!dragMoved) pickExtArea('nacelle', @js($extAreaMeta['nacelle']['label'] ?? 'NACELLE'))" class="ach-ext-svg-zone" points="366,{{ $eng['y'] - $eng['h'] }} 392,{{ $eng['y'] - $eng['h'] + 3 }} 392,{{ $eng['y'] + $eng['h'] - 3 }} 366,{{ $eng['y'] + $eng['h'] }}" fill="{{ $plainFill('nacelle') }}" stroke="{{ $plainStroke('nacelle') }}" stroke-width="{{ $plainStrokeWidth('nacelle', 1.4) }}"><title>{{ $svgTitle('nacelle') }}</title></polygon>
                        <polygon @click="if (!dragMoved) pickExtArea('exhaust', @js($extAreaMeta['exhaust']['label'] ?? 'EXHAUST'))" class="ach-ext-svg-zone" points="392,{{ $eng['y'] - $eng['h'] + 5 }} 410,{{ $eng['y'] - 5 }} 410,{{ $eng['y'] + 5 }} 392,{{ $eng['y'] + $eng['h'] - 5 }}" fill="{{ $plainFill('exhaust') }}" stroke="{{ $plainStroke('exhaust') }}" stroke-width="{{ $plainStrokeWidth('exhaust', 1.3) }}"><title>{{ $svgTitle('exhaust') }}</title></polygon>
                        <text x="357" y="{{ $eng['y'] + 3 }}" text-anchor="middle" font-size="8.2" font-weight="800" class="ach-ext-svg-label">{{ $eng['label'] }}</text>
                    </g>
                @endforeach

                <polygon @click="if (!dragMoved) pickExtArea('horizontal_stabilizer', @js($extAreaMeta['horizontal_stabilizer']['label'] ?? 'HORIZONTAL STABILIZER'))" class="ach-ext-svg-zone" points="762,{{ $yTop + 8 }} 844,{{ $yTop + 16 }} 888,68 836,64" fill="{{ $plainFill('horizontal_stabilizer') }}" stroke="{{ $plainStroke('horizontal_stabilizer') }}" stroke-width="{{ $plainStrokeWidth('horizontal_stabilizer', 1.5) }}"><title>{{ $svgTitle('horizontal_stabilizer') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('elevator', @js($extAreaMeta['elevator']['label'] ?? 'ELEVATOR'))" class="ach-ext-svg-zone" points="844,{{ $yTop + 16 }} 888,68 903,72 864,{{ $yTop + 19 }}" fill="{{ $plainFill('elevator') }}" stroke="{{ $plainStroke('elevator') }}" stroke-width="{{ $plainStrokeWidth('elevator', 1.3) }}"><title>{{ $svgTitle('elevator') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('horizontal_stabilizer', @js($extAreaMeta['horizontal_stabilizer']['label'] ?? 'HORIZONTAL STABILIZER'))" class="ach-ext-svg-zone" points="762,{{ $yBot - 8 }} 844,{{ $yBot - 16 }} 888,272 836,276" fill="{{ $plainFill('horizontal_stabilizer') }}" stroke="{{ $plainStroke('horizontal_stabilizer') }}" stroke-width="{{ $plainStrokeWidth('horizontal_stabilizer', 1.5) }}"><title>{{ $svgTitle('horizontal_stabilizer') }}</title></polygon>
                <polygon @click="if (!dragMoved) pickExtArea('elevator', @js($extAreaMeta['elevator']['label'] ?? 'ELEVATOR'))" class="ach-ext-svg-zone" points="844,{{ $yBot - 16 }} 888,272 903,268 864,{{ $yBot - 19 }}" fill="{{ $plainFill('elevator') }}" stroke="{{ $plainStroke('elevator') }}" stroke-width="{{ $plainStrokeWidth('elevator', 1.3) }}"><title>{{ $svgTitle('elevator') }}</title></polygon>
            @endif

            {{-- Plain Technical Fuselage --}}
            <path @click="if (!dragMoved) pickExtArea('radome', @js($extAreaMeta['radome']['label'] ?? 'RADOME'))" class="ach-ext-svg-zone" d="M40,170 C50,{{ $yTop + 6 }} 86,{{ $yTop }} 130,{{ $yTop }} L130,{{ $yBot }} C86,{{ $yBot }} 50,{{ $yBot - 6 }} 40,170 Z" fill="{{ $plainFill('radome') }}" stroke="{{ $plainStroke('radome') }}" stroke-width="{{ $plainStrokeWidth('radome', 1.8) }}"><title>{{ $svgTitle('radome') }}</title></path>
            <g class="ach-ext-svg-decor" opacity="0.62">
                <path d="M98,168 L108,{{ 170 - $wsOuter }} L119,{{ 170 - $wsInner }} L111,168 Z" fill="var(--cbm-text)" />
                <path d="M98,172 L108,{{ 170 + $wsOuter }} L119,{{ 170 + $wsInner }} L111,172 Z" fill="var(--cbm-text)" />
            </g>
            <rect @click="if (!dragMoved) pickExtArea('fwd_fuselage', @js($extAreaMeta['fwd_fuselage']['label'] ?? 'FWD FUSELAGE'))" class="ach-ext-svg-zone" x="130" y="{{ $yTop }}" width="180" height="{{ $r * 2 }}" fill="{{ $plainFill('fwd_fuselage') }}" stroke="{{ $plainStroke('fwd_fuselage') }}" stroke-width="{{ $plainStrokeWidth('fwd_fuselage', 1.7) }}"><title>{{ $svgTitle('fwd_fuselage') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('mid_fuselage', @js($extAreaMeta['mid_fuselage']['label'] ?? 'MID FUSELAGE'))" class="ach-ext-svg-zone" x="310" y="{{ $yTop }}" width="256" height="{{ $r * 2 }}" fill="{{ $plainFill('mid_fuselage') }}" stroke="{{ $plainStroke('mid_fuselage') }}" stroke-width="{{ $plainStrokeWidth('mid_fuselage', 1.7) }}"><title>{{ $svgTitle('mid_fuselage') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('belly', @js($extAreaMeta['belly']['label'] ?? 'BELLY'))" class="ach-ext-svg-zone" x="336" y="160" width="166" height="20" rx="10" fill="{{ $plainFill('belly') }}" stroke="{{ $plainStroke('belly') }}" stroke-width="{{ $plainStrokeWidth('belly', 1.4) }}"><title>{{ $svgTitle('belly') }}</title></rect>
            <path @click="if (!dragMoved) pickExtArea('aft_fuselage', @js($extAreaMeta['aft_fuselage']['label'] ?? 'AFT FUSELAGE'))" class="ach-ext-svg-zone" d="M566,{{ $yTop }} L748,{{ $yTop + 6 }} L748,{{ $yBot - 6 }} L566,{{ $yBot }} Z" fill="{{ $plainFill('aft_fuselage') }}" stroke="{{ $plainStroke('aft_fuselage') }}" stroke-width="{{ $plainStrokeWidth('aft_fuselage', 1.7) }}"><title>{{ $svgTitle('aft_fuselage') }}</title></path>
            <path @click="if (!dragMoved) pickExtArea('tail_cone', @js($extAreaMeta['tail_cone']['label'] ?? 'TAIL CONE'))" class="ach-ext-svg-zone" d="M748,{{ $yTop + 6 }} Q852,{{ $yTop + 16 }} 934,165 L934,175 Q852,{{ $yBot - 16 }} 748,{{ $yBot - 6 }} Z" fill="{{ $plainFill('tail_cone') }}" stroke="{{ $plainStroke('tail_cone') }}" stroke-width="{{ $plainStrokeWidth('tail_cone', 1.7) }}"><title>{{ $svgTitle('tail_cone') }}</title></path>

            <path @click="if (!dragMoved) pickExtArea('vertical_stabilizer', @js($extAreaMeta['vertical_stabilizer']['label'] ?? 'VERTICAL STABILIZER'))" class="ach-ext-svg-zone" d="M750,170 L772,163 L854,164 L854,176 L772,177 Z" fill="{{ $plainFill('vertical_stabilizer') }}" stroke="{{ $plainStroke('vertical_stabilizer') }}" stroke-width="{{ $plainStrokeWidth('vertical_stabilizer', 1.5) }}"><title>{{ $svgTitle('vertical_stabilizer') }}</title></path>
            <path @click="if (!dragMoved) pickExtArea('rudder', @js($extAreaMeta['rudder']['label'] ?? 'RUDDER'))" class="ach-ext-svg-zone" d="M854,164 L896,166 L896,174 L854,176 Z" fill="{{ $plainFill('rudder') }}" stroke="{{ $plainStroke('rudder') }}" stroke-width="{{ $plainStrokeWidth('rudder', 1.4) }}"><title>{{ $svgTitle('rudder') }}</title></path>

            <rect @click="if (!dragMoved) pickExtArea('pax_doors', @js($extAreaMeta['pax_doors']['label'] ?? 'PAX DOORS'))" class="ach-ext-svg-zone" x="142" y="{{ $yTop - 3 }}" width="20" height="8" rx="2" fill="{{ $plainFill('pax_doors') }}" stroke="{{ $plainStroke('pax_doors') }}" stroke-width="{{ $plainStrokeWidth('pax_doors', 1.3) }}"><title>{{ $svgTitle('pax_doors') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('pax_doors', @js($extAreaMeta['pax_doors']['label'] ?? 'PAX DOORS'))" class="ach-ext-svg-zone" x="142" y="{{ $yBot - 5 }}" width="20" height="8" rx="2" fill="{{ $plainFill('pax_doors') }}" stroke="{{ $plainStroke('pax_doors') }}" stroke-width="{{ $plainStrokeWidth('pax_doors', 1.3) }}"><title>{{ $svgTitle('pax_doors') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('pax_doors', @js($extAreaMeta['pax_doors']['label'] ?? 'PAX DOORS'))" class="ach-ext-svg-zone" x="708" y="{{ $yTop + 2 }}" width="20" height="8" rx="2" fill="{{ $plainFill('pax_doors') }}" stroke="{{ $plainStroke('pax_doors') }}" stroke-width="{{ $plainStrokeWidth('pax_doors', 1.3) }}"><title>{{ $svgTitle('pax_doors') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('pax_doors', @js($extAreaMeta['pax_doors']['label'] ?? 'PAX DOORS'))" class="ach-ext-svg-zone" x="708" y="{{ $yBot - 10 }}" width="20" height="8" rx="2" fill="{{ $plainFill('pax_doors') }}" stroke="{{ $plainStroke('pax_doors') }}" stroke-width="{{ $plainStrokeWidth('pax_doors', 1.3) }}"><title>{{ $svgTitle('pax_doors') }}</title></rect>

            @if($isTurboprop)
                {{-- ATR 72 FWD Cargo Door sits on LH / Port (BOTTOM in Top-Down Nose-Left) --}}
                <rect @click="if (!dragMoved) pickExtArea('cargo_doors', @js($extAreaMeta['cargo_doors']['label'] ?? 'CARGO DOORS'))" class="ach-ext-svg-zone" x="166" y="{{ $yBot - 7 }}" width="34" height="9" rx="2" fill="{{ $plainFill('cargo_doors') }}" stroke="{{ $plainStroke('cargo_doors') }}" stroke-width="{{ $plainStrokeWidth('cargo_doors', 1.3) }}"><title>{{ $svgTitle('cargo_doors') }}</title></rect>
            @else
                {{-- Jet FWD & AFT Cargo Doors sit on RH / Starboard (TOP in Top-Down Nose-Left) --}}
                <rect @click="if (!dragMoved) pickExtArea('cargo_doors', @js($extAreaMeta['cargo_doors']['label'] ?? 'CARGO DOORS'))" class="ach-ext-svg-zone" x="232" y="{{ $yTop - 2 }}" width="36" height="9" rx="2" fill="{{ $plainFill('cargo_doors') }}" stroke="{{ $plainStroke('cargo_doors') }}" stroke-width="{{ $plainStrokeWidth('cargo_doors', 1.3) }}"><title>{{ $svgTitle('cargo_doors') }}</title></rect>
                <rect @click="if (!dragMoved) pickExtArea('cargo_doors', @js($extAreaMeta['cargo_doors']['label'] ?? 'CARGO DOORS'))" class="ach-ext-svg-zone" x="610" y="{{ $yTop + 1 }}" width="36" height="9" rx="2" fill="{{ $plainFill('cargo_doors') }}" stroke="{{ $plainStroke('cargo_doors') }}" stroke-width="{{ $plainStrokeWidth('cargo_doors', 1.3) }}"><title>{{ $svgTitle('cargo_doors') }}</title></rect>
            @endif

            <rect @click="if (!dragMoved) pickExtArea('nlg', @js($extAreaMeta['nlg']['label'] ?? 'NLG'))" class="ach-ext-svg-zone" x="148" y="162" width="46" height="16" rx="4" fill="{{ $plainFill('nlg') }}" stroke="{{ $plainStroke('nlg') }}" stroke-width="{{ $plainStrokeWidth('nlg', 1.4) }}"><title>{{ $svgTitle('nlg') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('mlg_rh', @js($extAreaMeta['mlg_rh']['label'] ?? 'MLG RH'))" class="ach-ext-svg-zone" x="488" y="{{ $yTop - 16 }}" width="52" height="15" rx="4" fill="{{ $plainFill('mlg_rh') }}" stroke="{{ $plainStroke('mlg_rh') }}" stroke-width="{{ $plainStrokeWidth('mlg_rh', 1.4) }}"><title>{{ $svgTitle('mlg_rh') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('mlg_lh', @js($extAreaMeta['mlg_lh']['label'] ?? 'MLG LH'))" class="ach-ext-svg-zone" x="488" y="{{ $yBot + 1 }}" width="52" height="15" rx="4" fill="{{ $plainFill('mlg_lh') }}" stroke="{{ $plainStroke('mlg_lh') }}" stroke-width="{{ $plainStrokeWidth('mlg_lh', 1.4) }}"><title>{{ $svgTitle('mlg_lh') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('gear_doors', @js($extAreaMeta['gear_doors']['label'] ?? 'GEAR DOORS'))" class="ach-ext-svg-zone" x="510" y="162" width="48" height="16" rx="4" fill="{{ $plainFill('gear_doors') }}" stroke="{{ $plainStroke('gear_doors') }}" stroke-width="{{ $plainStrokeWidth('gear_doors', 1.3) }}"><title>{{ $svgTitle('gear_doors') }}</title></rect>

            <g class="ach-ext-svg-decor">
                <text x="76" y="173" text-anchor="middle" font-size="7.5" font-weight="900" class="ach-ext-svg-label">RADOME</text>
                <text x="236" y="{{ $yTop + 16 }}" text-anchor="middle" font-size="8" font-weight="800" class="ach-ext-svg-label">FWD FUSELAGE</text>
                <text x="415" y="{{ $yTop + 14 }}" text-anchor="middle" font-size="8" font-weight="900" class="ach-ext-svg-label">MID FUSELAGE</text>
                <text x="419" y="173" text-anchor="middle" font-size="7.5" font-weight="800" class="ach-ext-svg-label">BELLY FAIRING</text>
                <text x="652" y="173" text-anchor="middle" font-size="8" font-weight="800" class="ach-ext-svg-label">AFT FUSELAGE</text>
                <text x="171" y="173" text-anchor="middle" font-size="7.5" font-weight="900" class="ach-ext-svg-label">NLG</text>
                <text x="514" y="{{ $yTop - 5 }}" text-anchor="middle" font-size="7.5" font-weight="900" class="ach-ext-svg-label">MLG RH</text>
                <text x="514" y="{{ $yBot + 11 }}" text-anchor="middle" font-size="7.5" font-weight="900" class="ach-ext-svg-label">MLG LH</text>
                <text x="534" y="173" text-anchor="middle" font-size="6.8" font-weight="800" class="ach-ext-svg-label">G-DOOR</text>
                <text x="808" y="173" text-anchor="middle" font-size="7" font-weight="900" class="ach-ext-svg-label">V-STAB</text>
                <text x="875" y="173" text-anchor="middle" font-size="6.6" font-weight="800" class="ach-ext-svg-label">RUD</text>
                <text x="916" y="173" text-anchor="middle" font-size="6.6" font-weight="800" class="ach-ext-svg-label">APU</text>
                <text x="{{ $isTurboprop ? 432 : 482 }}" y="76" text-anchor="middle" font-size="8.5" font-weight="900" class="ach-ext-svg-label">WING RH</text>
                <text x="{{ $isTurboprop ? 432 : 482 }}" y="268" text-anchor="middle" font-size="8.5" font-weight="900" class="ach-ext-svg-label">WING LH</text>
                <text x="{{ $isTurboprop ? 866 : 836 }}" y="{{ $isTurboprop ? 128 : 106 }}" text-anchor="middle" font-size="8" font-weight="800" class="ach-ext-svg-label">H-STAB</text>
                <text x="{{ $isTurboprop ? 866 : 836 }}" y="{{ $isTurboprop ? 218 : 240 }}" text-anchor="middle" font-size="8" font-weight="800" class="ach-ext-svg-label">H-STAB</text>
            </g>
        </svg>
    </div>

    {{-- ======================================================================== --}}
    {{-- VIEW C: UNDERSIDE / BELLY VIEW (angle 3 — Plain Technical Underside)     --}}
    {{-- ======================================================================== --}}
    <div class="ach-ext-svg-wrap" x-show="extMode === 'turntable' && angle === 3" style="display: none;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.25rem;">
            <span style="font-size: 0.66rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: var(--cbm-text-muted);">
                Tampak Bawah (Belly / Underside Inspection &bull; Lower Wing, Belly Fairing, Wheel Wells &amp; Engines)
            </span>
            <span style="font-size: 0.64rem; font-weight: 700; color: var(--cbm-text-muted);">↔ Drag kanan/kiri untuk putar pesawat</span>
        </div>
        <svg viewBox="0 0 980 320" style="width: 100%; min-width: 720px; height: auto; max-height: 295px; display: block; margin: 0 auto;" role="img" aria-label="Aircraft Underside Belly Blueprint">
            <g class="ach-ext-svg-decor" opacity="0.38">
                <line x1="22" y1="160" x2="958" y2="160" stroke="currentColor" stroke-width="0.8" stroke-dasharray="5 5" />
                <text x="26" y="20" font-size="9" font-weight="700" class="ach-ext-svg-sub">◀ NOSE (FWD)</text>
                <text x="954" y="20" text-anchor="end" font-size="9" font-weight="700" class="ach-ext-svg-sub">TAIL (AFT) ▶</text>
                <text x="26" y="40" font-size="8.5" font-weight="700" class="ach-ext-svg-sub">PORT / LH (DARI BAWAH)</text>
                <text x="26" y="308" font-size="8.5" font-weight="700" class="ach-ext-svg-sub">STARBOARD / RH (DARI BAWAH)</text>
            </g>

            <polygon @click="if (!dragMoved) pickExtArea('lower_wing', @js($extAreaMeta['lower_wing']['label'] ?? 'LOWER WING'))" class="ach-ext-svg-zone" points="340,128 510,24 568,24 510,128" fill="{{ $plainFill('lower_wing') }}" stroke="{{ $plainStroke('lower_wing') }}" stroke-width="{{ $plainStrokeWidth('lower_wing', 1.6) }}"><title>{{ $svgTitle('lower_wing') }}</title></polygon>
            <polygon @click="if (!dragMoved) pickExtArea('lower_wing', @js($extAreaMeta['lower_wing']['label'] ?? 'LOWER WING'))" class="ach-ext-svg-zone" points="340,192 510,296 568,296 510,192" fill="{{ $plainFill('lower_wing') }}" stroke="{{ $plainStroke('lower_wing') }}" stroke-width="{{ $plainStrokeWidth('lower_wing', 1.6) }}"><title>{{ $svgTitle('lower_wing') }}</title></polygon>
            <polygon @click="if (!dragMoved) pickExtArea('flaps', @js($extAreaMeta['flaps']['label'] ?? 'FLAPS'))" class="ach-ext-svg-zone" points="510,128 544,68 562,68 532,128" fill="{{ $plainFill('flaps') }}" stroke="{{ $plainStroke('flaps') }}" stroke-width="{{ $plainStrokeWidth('flaps', 1.3) }}"><title>{{ $svgTitle('flaps') }}</title></polygon>
            <polygon @click="if (!dragMoved) pickExtArea('flaps', @js($extAreaMeta['flaps']['label'] ?? 'FLAPS'))" class="ach-ext-svg-zone" points="510,192 544,252 562,252 532,192" fill="{{ $plainFill('flaps') }}" stroke="{{ $plainStroke('flaps') }}" stroke-width="{{ $plainStrokeWidth('flaps', 1.3) }}"><title>{{ $svgTitle('flaps') }}</title></polygon>
            <polygon @click="if (!dragMoved) pickExtArea('horizontal_stabilizer', @js($extAreaMeta['horizontal_stabilizer']['label'] ?? 'HORIZONTAL STABILIZER'))" class="ach-ext-svg-zone" points="764,136 844,144 888,66 838,62" fill="{{ $plainFill('horizontal_stabilizer') }}" stroke="{{ $plainStroke('horizontal_stabilizer') }}" stroke-width="{{ $plainStrokeWidth('horizontal_stabilizer', 1.5) }}"><title>{{ $svgTitle('horizontal_stabilizer') }}</title></polygon>
            <polygon @click="if (!dragMoved) pickExtArea('horizontal_stabilizer', @js($extAreaMeta['horizontal_stabilizer']['label'] ?? 'HORIZONTAL STABILIZER'))" class="ach-ext-svg-zone" points="764,184 844,176 888,254 838,258" fill="{{ $plainFill('horizontal_stabilizer') }}" stroke="{{ $plainStroke('horizontal_stabilizer') }}" stroke-width="{{ $plainStrokeWidth('horizontal_stabilizer', 1.5) }}"><title>{{ $svgTitle('horizontal_stabilizer') }}</title></polygon>

            <path @click="if (!dragMoved) pickExtArea('radome', @js($extAreaMeta['radome']['label'] ?? 'RADOME'))" class="ach-ext-svg-zone" d="M40,160 C50,132 86,128 130,128 L130,192 C86,192 50,188 40,160 Z" fill="{{ $plainFill('radome') }}" stroke="{{ $plainStroke('radome') }}" stroke-width="{{ $plainStrokeWidth('radome', 1.7) }}"><title>{{ $svgTitle('radome') }}</title></path>
            <rect @click="if (!dragMoved) pickExtArea('fwd_fuselage', @js($extAreaMeta['fwd_fuselage']['label'] ?? 'FWD FUSELAGE'))" class="ach-ext-svg-zone" x="130" y="128" width="180" height="64" fill="{{ $plainFill('fwd_fuselage') }}" stroke="{{ $plainStroke('fwd_fuselage') }}" stroke-width="{{ $plainStrokeWidth('fwd_fuselage', 1.6) }}"><title>{{ $svgTitle('fwd_fuselage') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('belly', @js($extAreaMeta['belly']['label'] ?? 'BELLY'))" class="ach-ext-svg-zone" x="310" y="124" width="256" height="72" rx="16" fill="{{ $plainFill('belly') }}" stroke="{{ $plainStroke('belly') }}" stroke-width="{{ $plainStrokeWidth('belly', 1.7) }}"><title>{{ $svgTitle('belly') }}</title></rect>
            <path @click="if (!dragMoved) pickExtArea('aft_fuselage', @js($extAreaMeta['aft_fuselage']['label'] ?? 'AFT FUSELAGE'))" class="ach-ext-svg-zone" d="M566,128 L748,136 L748,184 L566,192 Z" fill="{{ $plainFill('aft_fuselage') }}" stroke="{{ $plainStroke('aft_fuselage') }}" stroke-width="{{ $plainStrokeWidth('aft_fuselage', 1.6) }}"><title>{{ $svgTitle('aft_fuselage') }}</title></path>
            <path @click="if (!dragMoved) pickExtArea('tail_cone', @js($extAreaMeta['tail_cone']['label'] ?? 'TAIL CONE'))" class="ach-ext-svg-zone" d="M748,136 L932,155 L932,165 L748,184 Z" fill="{{ $plainFill('tail_cone') }}" stroke="{{ $plainStroke('tail_cone') }}" stroke-width="{{ $plainStrokeWidth('tail_cone', 1.6) }}"><title>{{ $svgTitle('tail_cone') }}</title></path>

            <rect @click="if (!dragMoved) pickExtArea('nlg', @js($extAreaMeta['nlg']['label'] ?? 'NLG'))" class="ach-ext-svg-zone" x="148" y="148" width="56" height="24" rx="5" fill="{{ $plainFill('nlg') }}" stroke="{{ $plainStroke('nlg') }}" stroke-width="{{ $plainStrokeWidth('nlg', 1.5) }}"><title>{{ $svgTitle('nlg') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('mlg_lh', @js($extAreaMeta['mlg_lh']['label'] ?? 'MLG LH'))" class="ach-ext-svg-zone" x="458" y="128" width="60" height="24" rx="5" fill="{{ $plainFill('mlg_lh') }}" stroke="{{ $plainStroke('mlg_lh') }}" stroke-width="{{ $plainStrokeWidth('mlg_lh', 1.5) }}"><title>{{ $svgTitle('mlg_lh') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('mlg_rh', @js($extAreaMeta['mlg_rh']['label'] ?? 'MLG RH'))" class="ach-ext-svg-zone" x="458" y="168" width="60" height="24" rx="5" fill="{{ $plainFill('mlg_rh') }}" stroke="{{ $plainStroke('mlg_rh') }}" stroke-width="{{ $plainStrokeWidth('mlg_rh', 1.5) }}"><title>{{ $svgTitle('mlg_rh') }}</title></rect>
            <rect @click="if (!dragMoved) pickExtArea('gear_doors', @js($extAreaMeta['gear_doors']['label'] ?? 'GEAR DOORS'))" class="ach-ext-svg-zone" x="380" y="146" width="66" height="28" rx="5" fill="{{ $plainFill('gear_doors') }}" stroke="{{ $plainStroke('gear_doors') }}" stroke-width="{{ $plainStrokeWidth('gear_doors', 1.5) }}"><title>{{ $svgTitle('gear_doors') }}</title></rect>

            @foreach([84, 236] as $ey)
                <rect @click="if (!dragMoved) pickExtArea('cowling', @js($extAreaMeta['cowling']['label'] ?? 'COWLING'))" class="ach-ext-svg-zone" x="334" y="{{ $ey - 14 }}" width="58" height="28" rx="8" fill="{{ $plainFill('cowling') }}" stroke="{{ $plainStroke('cowling') }}" stroke-width="{{ $plainStrokeWidth('cowling', 1.5) }}"><title>{{ $svgTitle('cowling') }}</title></rect>
            @endforeach

            <g class="ach-ext-svg-decor">
                <text x="176" y="163" text-anchor="middle" font-size="8" font-weight="900" class="ach-ext-svg-label">NLG BAY</text>
                <text x="413" y="163" text-anchor="middle" font-size="7.5" font-weight="900" class="ach-ext-svg-label">GEAR DOORS</text>
                <text x="488" y="143" text-anchor="middle" font-size="7.5" font-weight="900" class="ach-ext-svg-label">MLG LH</text>
                <text x="488" y="183" text-anchor="middle" font-size="7.5" font-weight="900" class="ach-ext-svg-label">MLG RH</text>
                <text x="480" y="76" text-anchor="middle" font-size="9" font-weight="900" class="ach-ext-svg-label">LOWER WING</text>
                <text x="480" y="252" text-anchor="middle" font-size="9" font-weight="900" class="ach-ext-svg-label">LOWER WING</text>
            </g>
        </svg>
    </div>

    </div> {{-- end drag wrapper --}}

    {{-- Detailed 5-Group Exterior Breakdown Cards --}}
    <div class="ach-ext-grid">
        @foreach($extGroups as $gKey => $gDef)
            @php
                $gStat = $exteriorGroupStats[$gKey] ?? ['open' => 0, 'closed' => 0, 'total' => 0, 'painting_open' => 0];
            @endphp
            <div wire:key="ext-group-{{ $gKey }}" class="ach-ext-group-card {{ $detailExteriorGroup === $gKey ? 'is-active' : ($gStat['open'] > 0 ? 'has-open' : '') }}">
                <div class="ach-ext-group-head" @click="pickExtGroup('{{ $gKey }}', @js($gDef['label']))" :class="{ 'is-active': selectedKind === 'ext_group' && selectedKey === '{{ $gKey }}' }">
                    <div>
                        <div style="font-size: 0.78rem; font-weight: 900; color: var(--cbm-text);">{{ $gDef['label'] }}</div>
                        <div style="font-size: 0.64rem; font-weight: 700; color: var(--cbm-text-muted);">{{ $gDef['code'] }}</div>
                    </div>
                    @if($gStat['open'] > 0)
                        <span class="ach-status-pill ach-status-open" style="font-size: 0.62rem; padding: 0.14rem 0.48rem;">
                            <span class="ach-dot-live"></span> {{ $gStat['open'] }} Open
                        </span>
                    @elseif($gStat['closed'] > 0)
                        <span class="ach-status-pill ach-status-closed" style="font-size: 0.62rem; padding: 0.14rem 0.48rem;">
                            {{ $gStat['closed'] }} Closed
                        </span>
                    @else
                        <span style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">Normal</span>
                    @endif
                </div>

                <div class="ach-ext-area-list">
                    @foreach($gDef['areas'] as $aKey => $aDef)
                        @php
                            $openCnt = $areaOpen($aKey);
                            $closedCnt = $areaClosed($aKey);
                            $paintOpenCnt = $areaPaintingOpen($aKey);
                        @endphp
                        <button
                            wire:key="ext-area-{{ $aKey }}"
                            type="button"
                            @click="pickExtArea('{{ $aKey }}', @js($aDef['label']))" :class="{ 'is-active': selectedKind === 'ext_area' && selectedKey === '{{ $aKey }}' }"
                            class="ach-ext-node {{ $areaClass($aKey) }}"
                            title="{{ $aDef['label'] }} — {{ $openCnt }} Open, {{ $closedCnt }} Closed"
                        >
                            <span>{{ $aDef['label'] }}</span>
                            <span style="display: inline-flex; align-items: center; gap: 0.28rem; white-space: nowrap; flex-shrink: 0;">
                                @if($paintOpenCnt > 0)
                                    <span style="font-size: 0.6rem; font-weight: 800; padding: 0.08rem 0.38rem; border-radius: 999px; background: rgba(245, 158, 11, 0.25); white-space: nowrap;">
                                        PAINT {{ $paintOpenCnt }}
                                    </span>
                                @elseif($openCnt > 0)
                                    <span style="font-size: 0.6rem; font-weight: 800;">{{ $openCnt }} Open</span>
                                @elseif($closedCnt > 0)
                                    <span style="font-size: 0.6rem; font-weight: 800;">{{ $closedCnt }} OK</span>
                                @endif
                            </span>
                            @if($openCnt > 0)
                                <span class="ach-seat-pulse"></span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    {{-- Instant 0ms Exterior Location Defect Inspector Panel --}}
    @include('livewire.aircraft.partials.location-inspector-panel', ['panelScope' => 'exterior'])
</div>
