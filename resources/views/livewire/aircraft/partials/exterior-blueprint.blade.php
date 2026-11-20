{{-- Aircraft Exterior Detailed Blueprint & Painting Status Indicators (R11) --}}
@php
    $extGroups = \App\Support\AircraftExteriorSchema::groups();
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
@endphp

<div class="ach-blueprint-card" id="aircraft-exterior-blueprint" style="margin-top: 1rem;">
    {{-- Header --}}
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <span style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text);">
                    Denah Eksterior &amp; Painting &bull; {{ $selectedReg }}
                </span>
                <span class="ach-sta-chip" style="font-size: 0.68rem; font-weight: 700; background: rgba(53, 91, 245, 0.1); color: var(--cbm-blue);">
                    5 Area Utama &bull; Landing Gear, Fuselage, Empennage, Wings, Powerplant
                </span>
                @if($detailExteriorArea !== '')
                    <span class="ach-sta-chip" style="background: var(--cbm-blue); color: #fff;">
                        Filter Eksterior: {{ strtoupper(str_replace('_', ' ', $detailExteriorArea)) }}
                    </span>
                @elseif($detailExteriorGroup !== '')
                    <span class="ach-sta-chip" style="background: var(--cbm-blue); color: #fff;">
                        Filter Grup Eksterior: {{ strtoupper(str_replace('_', ' ', $detailExteriorGroup)) }}
                    </span>
                @endif
            </div>
            <p style="font-size: 0.72rem; color: var(--cbm-text-muted); margin: 0.2rem 0 0;">
                Klik zona eksterior atau sub-komponen di bawah untuk memfilter riwayat pekerjaan painting (PPO / NSRDI Painting) dan temuan eksterior.
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.65rem; font-size: 0.68rem; color: var(--cbm-text-muted); flex-wrap: wrap;">
            <span style="display: inline-flex; align-items: center; gap: 0.3rem;">
                <span style="width: 10px; height: 10px; border-radius: 2px; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg); display: inline-block;"></span>
                Normal
            </span>
            <span style="display: inline-flex; align-items: center; gap: 0.3rem; color: #d97706;">
                <span style="width: 10px; height: 10px; border-radius: 2px; border: 1px solid #f59e0b; background: rgba(245, 158, 11, 0.25); display: inline-block;"></span>
                Painting / Finding Open
            </span>
            <span style="display: inline-flex; align-items: center; gap: 0.3rem; color: #10b981;">
                <span style="width: 10px; height: 10px; border-radius: 2px; border: 1px solid rgba(16, 185, 129, 0.6); background: rgba(16, 185, 129, 0.15); display: inline-block;"></span>
                Closed
            </span>
        </div>
    </div>

    {{-- Quick Exterior Group Pills --}}
    <div class="ach-blueprint-zones" style="margin-top: 0.65rem;">
        <button
            type="button"
            wire:click="resetExteriorLocation"
            class="ach-zone-btn {{ ($detailExteriorGroup === '' && $detailExteriorArea === '') ? 'is-active' : '' }}"
        >
            Semua Eksterior
        </button>
        @foreach($extGroups as $gKey => $gDef)
            @php $gStat = $exteriorGroupStats[$gKey] ?? ['open' => 0, 'closed' => 0, 'total' => 0]; @endphp
            <button
                wire:key="ext-pill-{{ $gKey }}"
                type="button"
                wire:click="selectExteriorGroup('{{ $gKey }}')"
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
                wire:click="resetExteriorLocation"
                style="font-size: 0.72rem; font-weight: 700; color: #ef4444; background: transparent; border: none; cursor: pointer; text-decoration: underline; margin-left: 0.35rem;"
            >
                Reset Filter Eksterior
            </button>
        @endif
    </div>

    {{-- Interactive Top-Down Aircraft Exterior Schematic SVG --}}
    @php
        $svgFill = function (string $areaKey) use ($detailExteriorArea, $exteriorAreaMap): string {
            $st = $exteriorAreaMap[$areaKey] ?? null;
            if ($detailExteriorArea === $areaKey) {
                return 'rgba(53, 91, 245, 0.45)';
            }
            if ($st && ($st['open'] ?? 0) > 0) {
                return 'rgba(245, 158, 11, 0.38)';
            }
            if ($st && ($st['closed'] ?? 0) > 0) {
                return 'rgba(16, 185, 129, 0.28)';
            }

            return 'rgba(148, 163, 184, 0.14)';
        };
        $svgStroke = function (string $areaKey) use ($detailExteriorArea, $exteriorAreaMap): string {
            $st = $exteriorAreaMap[$areaKey] ?? null;
            if ($detailExteriorArea === $areaKey) {
                return '#355BF5';
            }
            if ($st && ($st['open'] ?? 0) > 0) {
                return '#f59e0b';
            }
            if ($st && ($st['closed'] ?? 0) > 0) {
                return '#10b981';
            }

            return 'rgba(100, 116, 139, 0.55)';
        };
    @endphp
    <div class="ach-ext-svg-wrap">
        <svg viewBox="0 0 920 270" style="width: 100%; min-width: 680px; height: auto; max-height: 250px; display: block; margin: 0 auto;" role="img" aria-label="Aircraft Exterior Interactive Blueprint">
            {{-- Port Wing (Top): Leading Edge, Upper Wing, Flaps, Aileron, Winglet --}}
            <polygon wire:click="selectExteriorArea('upper_wing')" class="ach-ext-svg-zone" points="355,104 495,104 545,28 450,24" fill="{{ $svgFill('upper_wing') }}" stroke="{{ $svgStroke('upper_wing') }}" stroke-width="1.8" />
            <text x="455" y="72" text-anchor="middle" font-size="10" font-weight="800" fill="currentColor">UPPER WING LH</text>
            <polygon wire:click="selectExteriorArea('leading_edge')" class="ach-ext-svg-zone" points="355,104 450,24 435,20 338,104" fill="{{ $svgFill('leading_edge') }}" stroke="{{ $svgStroke('leading_edge') }}" stroke-width="1.5" />
            <polygon wire:click="selectExteriorArea('flaps')" class="ach-ext-svg-zone" points="495,104 545,28 560,34 514,104" fill="{{ $svgFill('flaps') }}" stroke="{{ $svgStroke('flaps') }}" stroke-width="1.5" />
            <rect wire:click="selectExteriorArea('winglet')" class="ach-ext-svg-zone" x="440" y="8" width="115" height="14" rx="4" fill="{{ $svgFill('winglet') }}" stroke="{{ $svgStroke('winglet') }}" stroke-width="1.5" />
            <text x="498" y="18" text-anchor="middle" font-size="9" font-weight="800" fill="currentColor">WINGLET LH</text>

            {{-- Starboard Wing (Bottom): Lower Wing, Leading Edge, Trailing Edge / Aileron, Winglet --}}
            <polygon wire:click="selectExteriorArea('lower_wing')" class="ach-ext-svg-zone" points="355,166 495,166 545,242 450,246" fill="{{ $svgFill('lower_wing') }}" stroke="{{ $svgStroke('lower_wing') }}" stroke-width="1.8" />
            <text x="455" y="206" text-anchor="middle" font-size="10" font-weight="800" fill="currentColor">LOWER WING RH</text>
            <polygon wire:click="selectExteriorArea('leading_edge')" class="ach-ext-svg-zone" points="355,166 450,246 435,250 338,166" fill="{{ $svgFill('leading_edge') }}" stroke="{{ $svgStroke('leading_edge') }}" stroke-width="1.5" />
            <polygon wire:click="selectExteriorArea('aileron')" class="ach-ext-svg-zone" points="495,166 545,242 560,236 514,166" fill="{{ $svgFill('aileron') }}" stroke="{{ $svgStroke('aileron') }}" stroke-width="1.5" />
            <rect wire:click="selectExteriorArea('winglet')" class="ach-ext-svg-zone" x="440" y="248" width="115" height="14" rx="4" fill="{{ $svgFill('winglet') }}" stroke="{{ $svgStroke('winglet') }}" stroke-width="1.5" />
            <text x="498" y="258" text-anchor="middle" font-size="9" font-weight="800" fill="currentColor">WINGLET RH</text>

            {{-- Powerplant #1 (LH Top) & #2 (RH Bottom): Inlet, Cowling, Nacelle, Exhaust --}}
            <g>
                <rect wire:click="selectExteriorArea('inlet')" class="ach-ext-svg-zone" x="322" y="54" width="20" height="26" rx="4" fill="{{ $svgFill('inlet') }}" stroke="{{ $svgStroke('inlet') }}" stroke-width="1.6" />
                <rect wire:click="selectExteriorArea('cowling')" class="ach-ext-svg-zone" x="342" y="52" width="44" height="30" rx="4" fill="{{ $svgFill('cowling') }}" stroke="{{ $svgStroke('cowling') }}" stroke-width="1.6" />
                <rect wire:click="selectExteriorArea('exhaust')" class="ach-ext-svg-zone" x="386" y="56" width="18" height="22" rx="3" fill="{{ $svgFill('exhaust') }}" stroke="{{ $svgStroke('exhaust') }}" stroke-width="1.5" />
                <text x="364" y="70" text-anchor="middle" font-size="8.5" font-weight="800" fill="currentColor">ENG 1</text>

                <rect wire:click="selectExteriorArea('inlet')" class="ach-ext-svg-zone" x="322" y="190" width="20" height="26" rx="4" fill="{{ $svgFill('inlet') }}" stroke="{{ $svgStroke('inlet') }}" stroke-width="1.6" />
                <rect wire:click="selectExteriorArea('cowling')" class="ach-ext-svg-zone" x="342" y="188" width="44" height="30" rx="4" fill="{{ $svgFill('cowling') }}" stroke="{{ $svgStroke('cowling') }}" stroke-width="1.6" />
                <rect wire:click="selectExteriorArea('exhaust')" class="ach-ext-svg-zone" x="386" y="192" width="18" height="22" rx="3" fill="{{ $svgFill('exhaust') }}" stroke="{{ $svgStroke('exhaust') }}" stroke-width="1.5" />
                <text x="364" y="206" text-anchor="middle" font-size="8.5" font-weight="800" fill="currentColor">ENG 2</text>
            </g>

            {{-- Empennage: Horizontal Stabilizers, Elevators, Vertical Stabilizer, Rudder, Tail Cone --}}
            <polygon wire:click="selectExteriorArea('horizontal_stabilizer')" class="ach-ext-svg-zone" points="745,112 818,112 854,54 800,52" fill="{{ $svgFill('horizontal_stabilizer') }}" stroke="{{ $svgStroke('horizontal_stabilizer') }}" stroke-width="1.6" />
            <polygon wire:click="selectExteriorArea('elevator')" class="ach-ext-svg-zone" points="818,112 854,54 868,58 834,112" fill="{{ $svgFill('elevator') }}" stroke="{{ $svgStroke('elevator') }}" stroke-width="1.4" />
            <polygon wire:click="selectExteriorArea('horizontal_stabilizer')" class="ach-ext-svg-zone" points="745,158 818,158 854,216 800,218" fill="{{ $svgFill('horizontal_stabilizer') }}" stroke="{{ $svgStroke('horizontal_stabilizer') }}" stroke-width="1.6" />
            <polygon wire:click="selectExteriorArea('elevator')" class="ach-ext-svg-zone" points="818,158 854,216 868,212 834,158" fill="{{ $svgFill('elevator') }}" stroke="{{ $svgStroke('elevator') }}" stroke-width="1.4" />
            <text x="808" y="88" text-anchor="middle" font-size="8.5" font-weight="800" fill="currentColor">H-STAB</text>
            <text x="808" y="190" text-anchor="middle" font-size="8.5" font-weight="800" fill="currentColor">H-STAB</text>

            {{-- Main Fuselage Sections: Radome, FWD, Belly/Mid, AFT, Vertical Stab/Rudder, Tail Cone --}}
            <path wire:click="selectExteriorArea('radome')" class="ach-ext-svg-zone" d="M40,135 Q45,104 125,104 L125,166 Q45,166 40,135 Z" fill="{{ $svgFill('radome') }}" stroke="{{ $svgStroke('radome') }}" stroke-width="2" />
            <text x="88" y="139" text-anchor="middle" font-size="9.5" font-weight="900" fill="currentColor">RADOME</text>

            <rect wire:click="selectExteriorArea('fwd_fuselage')" class="ach-ext-svg-zone" x="125" y="104" width="175" height="62" fill="{{ $svgFill('fwd_fuselage') }}" stroke="{{ $svgStroke('fwd_fuselage') }}" stroke-width="1.8" />
            <text x="212" y="130" text-anchor="middle" font-size="9.5" font-weight="800" fill="currentColor">FWD FUSELAGE</text>

            <rect wire:click="selectExteriorArea('belly')" class="ach-ext-svg-zone" x="300" y="104" width="250" height="62" fill="{{ $svgFill('belly') }}" stroke="{{ $svgStroke('belly') }}" stroke-width="1.8" />
            <text x="425" y="139" text-anchor="middle" font-size="10" font-weight="900" fill="currentColor">MID FUSELAGE / BELLY FAIRING</text>

            <rect wire:click="selectExteriorArea('aft_fuselage')" class="ach-ext-svg-zone" x="550" y="104" width="185" height="62" fill="{{ $svgFill('aft_fuselage') }}" stroke="{{ $svgStroke('aft_fuselage') }}" stroke-width="1.8" />
            <text x="642" y="139" text-anchor="middle" font-size="9.5" font-weight="800" fill="currentColor">AFT FUSELAGE</text>

            {{-- Vertical Stabilizer & Rudder centerline + Tail Cone --}}
            <path wire:click="selectExteriorArea('tail_cone')" class="ach-ext-svg-zone" d="M735,104 L885,126 L885,144 L735,166 Z" fill="{{ $svgFill('tail_cone') }}" stroke="{{ $svgStroke('tail_cone') }}" stroke-width="1.8" />
            <rect wire:click="selectExteriorArea('vertical_stabilizer')" class="ach-ext-svg-zone" x="748" y="128" width="68" height="14" rx="4" fill="{{ $svgFill('vertical_stabilizer') }}" stroke="{{ $svgStroke('vertical_stabilizer') }}" stroke-width="1.6" />
            <rect wire:click="selectExteriorArea('rudder')" class="ach-ext-svg-zone" x="818" y="129" width="38" height="12" rx="3" fill="{{ $svgFill('rudder') }}" stroke="{{ $svgStroke('rudder') }}" stroke-width="1.5" />
            <text x="782" y="138" text-anchor="middle" font-size="8" font-weight="800" fill="currentColor">V-STAB</text>
            <text x="868" y="138" text-anchor="middle" font-size="7.5" font-weight="800" fill="currentColor">APU</text>

            {{-- Landing Gear Markers (NLG, MLG LH, MLG RH) --}}
            <rect wire:click="selectExteriorArea('nlg')" class="ach-ext-svg-zone" x="150" y="146" width="54" height="16" rx="4" fill="{{ $svgFill('nlg') }}" stroke="{{ $svgStroke('nlg') }}" stroke-width="1.5" />
            <text x="177" y="157" text-anchor="middle" font-size="8.5" font-weight="900" fill="currentColor">NLG</text>

            <rect wire:click="selectExteriorArea('mlg_lh')" class="ach-ext-svg-zone" x="405" y="108" width="58" height="15" rx="4" fill="{{ $svgFill('mlg_lh') }}" stroke="{{ $svgStroke('mlg_lh') }}" stroke-width="1.5" />
            <text x="434" y="119" text-anchor="middle" font-size="8" font-weight="900" fill="currentColor">MLG LH</text>

            <rect wire:click="selectExteriorArea('mlg_rh')" class="ach-ext-svg-zone" x="405" y="147" width="58" height="15" rx="4" fill="{{ $svgFill('mlg_rh') }}" stroke="{{ $svgStroke('mlg_rh') }}" stroke-width="1.5" />
            <text x="434" y="158" text-anchor="middle" font-size="8" font-weight="900" fill="currentColor">MLG RH</text>
        </svg>
    </div>

    {{-- Detailed 5-Group Exterior Breakdown Cards --}}
    <div class="ach-ext-grid">
        @foreach($extGroups as $gKey => $gDef)
            @php
                $gStat = $exteriorGroupStats[$gKey] ?? ['open' => 0, 'closed' => 0, 'total' => 0, 'painting_open' => 0];
            @endphp
            <div wire:key="ext-group-{{ $gKey }}" class="ach-ext-group-card {{ $detailExteriorGroup === $gKey ? 'is-active' : ($gStat['open'] > 0 ? 'has-open' : '') }}">
                <div class="ach-ext-group-head" wire:click="selectExteriorGroup('{{ $gKey }}')">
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
                            wire:click="selectExteriorArea('{{ $aKey }}')"
                            class="ach-ext-node {{ $areaClass($aKey) }}"
                            title="{{ $aDef['label'] }} — {{ $openCnt }} Open, {{ $closedCnt }} Closed"
                        >
                            <span>{{ $aDef['label'] }}</span>
                            <span style="display: inline-flex; align-items: center; gap: 0.28rem;">
                                @if($paintOpenCnt > 0)
                                    <span style="font-size: 0.6rem; font-weight: 800; padding: 0.08rem 0.34rem; border-radius: 999px; background: rgba(245, 158, 11, 0.25);">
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
</div>
