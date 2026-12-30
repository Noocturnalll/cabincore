@use('App\Models\PpoSchedule')
<div class="cbm-page-container">
    <style>
        .ppo-dropzone {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 0.45rem;
            min-height: 8.75rem;
            padding: 1rem 0.85rem;
            border-radius: 1rem;
            border: 1.5px dashed var(--cbm-input-border, #34333C);
            background: var(--cbm-card-bg, #222127);
            cursor: pointer;
            overflow: hidden;
            transition: border-color .22s ease, background .22s ease, transform .22s cubic-bezier(.22, 1, .36, 1), box-shadow .22s ease;
        }
        .ppo-dropzone:hover {
            border-color: var(--cbm-blue, #355BF5);
            background: rgba(53, 91, 245, 0.05);
            transform: translateY(-2px);
            box-shadow: 0 10px 24px -10px rgba(53, 91, 245, 0.22);
        }
        .cbm-light .ppo-dropzone {
            background: #FFFFFF;
            border-color: #CFD5EA;
        }
        .cbm-light .ppo-dropzone:hover {
            border-color: #355BF5;
            background: #F5F7FF;
        }
        .ppo-dropzone input[type="file"] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            z-index: 3;
        }
        .ppo-dz-icon {
            width: 2.35rem;
            height: 2.35rem;
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--cbm-lavender-surface, #2E2D4D);
            color: var(--cbm-lavender-text, #DAD9FB);
            transition: transform .22s cubic-bezier(.22, 1, .36, 1), background .22s ease, color .22s ease;
        }
        .cbm-light .ppo-dz-icon {
            background: #E6E7FB;
            color: #355BF5;
        }
        .ppo-dropzone:hover .ppo-dz-icon {
            transform: scale(1.08);
            background: #355BF5;
            color: #FFFFFF;
        }
        .ppo-dz-title {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--cbm-text);
            line-height: 1.3;
        }
        .ppo-dz-sub {
            font-size: 0.68rem;
            color: var(--cbm-text-muted);
            line-height: 1.35;
        }
        .ppo-dz-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.18rem 0.55rem;
            border-radius: 999px;
            font-size: 0.64rem;
            font-weight: 700;
            background: var(--cbm-bg-subtle);
            color: var(--cbm-text-muted);
            border: 1px solid var(--cbm-card-border);
        }
        .ppo-dz-preview {
            width: 100%;
            height: 5.5rem;
            object-fit: cover;
            border-radius: 0.65rem;
            border: 1px solid var(--cbm-card-border);
        }
    </style>

    {{-- Page Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-lavender">
                PRODUCTION &bull; PAINTING &amp; TOUCH-UP
            </span>
            <h1 class="mod-title">
                Paint Peel Off (PPO) &bull; Scheduling &amp; Capacity
            </h1>
            <p class="mod-subtitle">
                Perencanaan jadwal mingguan PPO, monitoring kapasitas kuartal, dan log pengerjaan Painting Station.
            </p>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
            <button type="button" wire:click="openStationManageModal" class="wf-btn wf-btn-xs" style="background: var(--cbm-lavender-surface); color: var(--cbm-lavender-text); border: 1px solid var(--cbm-lavender-border); font-weight: 700; padding: 0.45rem 0.85rem; border-radius: 0.55rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                <svg style="width:0.85rem;height:0.85rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M11.49 3.17c-.38-1.56-2.6-1.56-2.98 0a1.532 1.532 0 01-2.286.948c-1.372-.836-2.942.734-2.106 2.106.54.886.061 2.042-.947 2.287-1.561.379-1.561 2.6 0 2.978a1.532 1.532 0 01.947 2.287c-.836 1.372.734 2.942 2.106 2.106a1.532 1.532 0 012.287.947c.379 1.561 2.6 1.561 2.978 0a1.533 1.533 0 012.287-.947c1.372.836 2.942-.734 2.106-2.106a1.533 1.533 0 01.947-2.287c1.561-.379 1.561-2.6 0-2.978a1.532 1.532 0 01-.947-2.287c.836-1.372-.734-2.942-2.106-2.106a1.532 1.532 0 01-2.287-.947zM10 13a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"/></svg>
                Master Station Painting
            </button>
            <button type="button" wire:click="openScheduleModal" class="mod-btn-primary">
                <svg style="width:1rem;height:1rem;" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/></svg>
                Jadwalkan Pesawat PPO
            </button>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="wf-tabs" role="tablist" style="margin-bottom: 1.25rem;">
        <button type="button" role="tab" wire:click="setTab('schedule')" class="wf-tab {{ $activeTab === 'schedule' ? 'on' : '' }}">
            Weekly Schedule Board
            @if($weeklyStats['total_week'] > 0)
                <span class="wf-tab-count">{{ $weeklyStats['total_week'] }}</span>
            @endif
        </button>
        <button type="button" role="tab" wire:click="setTab('meeting')" class="wf-tab {{ $activeTab === 'meeting' ? 'on' : '' }}">
            Recap Meeting (Plan &amp; Actual + Capacity)
        </button>
        <button type="button" role="tab" wire:click="setTab('quarterly')" class="wf-tab {{ $activeTab === 'quarterly' ? 'on' : '' }}">
            Quarterly Capacity &amp; Performance
        </button>
        <button type="button" role="tab" wire:click="setTab('logs')" class="wf-tab {{ $activeTab === 'logs' ? 'on' : '' }}">
            PPO History Log
        </button>
    </div>

    @if($activeTab === 'meeting')
        @include('livewire.modules.partials.ppo-plan-actual-tables', ['recap' => $meetingRecap, 'showWeekControls' => true])
        @include('livewire.modules.partials.painting-capacity-table', ['matrix' => $paintingCapacityMatrix, 'showWeekControls' => false])
    @endif

    {{-- ========================================================== --}}
    {{-- TAB 1: WEEKLY SCHEDULE BOARD (DRAG & DROP)                 --}}
    {{-- ========================================================== --}}
    @if($activeTab === 'schedule')
        {{-- Navigation & Summary Bar --}}
        <div class="mod-card" style="padding: 0.95rem 1.15rem; margin-bottom: 0.85rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                {{-- Week Selector Controls --}}
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <button type="button" wire:click="prevWeek" class="wf-btn wf-btn-xs" title="Minggu Sebelumnya">
                        &lsaquo; Prev Week
                    </button>
                    <button type="button" wire:click="todayWeek" class="wf-btn wf-btn-xs" style="background: rgba(53, 91, 245, 0.12); color: var(--cbm-blue); border-color: rgba(53, 91, 245, 0.28); font-weight: 700;">
                        Minggu Ini
                    </button>
                    <button type="button" wire:click="nextWeek" class="wf-btn wf-btn-xs" title="Minggu Berikutnya">
                        Next Week &rsaquo;
                    </button>
                    <span style="font-weight: 700; font-size: 0.92rem; color: var(--cbm-text); margin-left: 0.35rem;">
                        {{ $weekRangeStr }}
                    </span>
                </div>

                {{-- Station Filter (Dynamic) --}}
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span style="font-size: 0.74rem; font-weight: 700; color: var(--cbm-text-muted); text-transform: uppercase;">Station:</span>
                    <select wire:model.live="stationFilter" class="cbm-select-control" style="font-size: 0.8rem; min-width: 155px;">
                        <option value="">All Station ({{ implode(' & ', $activeStations) }})</option>
                        @foreach($activeStationsMap as $code => $st)
                            <option value="{{ $code }}">{{ $code }} &mdash; {{ $st->station_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Quick Stats Chips --}}
            <div style="display: flex; gap: 0.55rem; flex-wrap: wrap; margin-top: 0.75rem; padding-top: 0.65rem; border-top: 1px solid var(--cbm-card-border); font-size: 0.76rem; align-items: center;">
                <div style="color: var(--cbm-text-muted);">
                    Total Minggu Ini: <strong style="color: var(--cbm-text);">{{ $weeklyStats['total_week'] }} A/C</strong>
                </div>
                <span style="color: var(--cbm-divider);">&bull;</span>
                <div style="color: var(--cbm-text-muted);">
                    CGK: <strong style="color: var(--cbm-blue);">{{ $weeklyStats['cgk_count'] ?? 0 }}</strong>
                </div>
                <span style="color: var(--cbm-divider);">&bull;</span>
                <div style="color: var(--cbm-text-muted);">
                    SUB: <strong style="color: var(--cbm-lavender-text);">{{ $weeklyStats['sub_count'] ?? 0 }}</strong>
                </div>
                @foreach($activeStations as $extraSta)
                    @if(!in_array($extraSta, ['CGK', 'SUB'], true))
                        <span style="color: var(--cbm-divider);">&bull;</span>
                        <div style="color: var(--cbm-text-muted);">
                            {{ $extraSta }}: <strong style="color: var(--cbm-text);">{{ $weeklyStats[strtolower($extraSta).'_count'] ?? 0 }}</strong>
                        </div>
                    @endif
                @endforeach
                <span style="color: var(--cbm-divider);">&bull;</span>
                <div style="color: var(--cbm-text-muted);">
                    COMPLETED: <strong style="color: #10b981;">{{ $weeklyStats['completed'] }}</strong>
                </div>
                <span style="color: var(--cbm-divider);">&bull;</span>
                <div style="color: var(--cbm-text-muted);">
                    IN PROGRESS: <strong style="color: #f59e0b;">{{ $weeklyStats['in_progress'] }}</strong>
                </div>
                <span style="color: var(--cbm-divider);">&bull;</span>
                <div style="color: var(--cbm-text-muted);">
                    PLANNED: <strong style="color: var(--cbm-text);">{{ $weeklyStats['planned'] }}</strong>
                </div>
                @if($weeklyStats['has_photos'] > 0)
                    <span style="color: var(--cbm-divider);">&bull;</span>
                    <div style="color: var(--cbm-status-success-text); font-weight: 600;">
                        {{ $weeklyStats['has_photos'] }} Photo Evidence
                    </div>
                @endif
            </div>
        </div>

        {{-- Material & Equipment Stock Banner --}}
        <div class="mod-card" style="padding: 0.7rem 1.15rem; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap; font-size: 0.8rem;">
                <span style="font-weight: 700; color: var(--cbm-text); display: inline-flex; align-items: center; gap: 0.35rem;">
                    Kesiapan Material &amp; Kit Painting:
                </span>
                <span class="mod-badge-closed">
                    CGK: {{ $paintingMaterials['cgk']['total_stock'] }} Unit In-Stock
                </span>
                <span class="mod-badge-lavender">
                    SUB: {{ $paintingMaterials['sub']['total_stock'] }} Unit In-Stock
                </span>
            </div>
            <div>
                <a href="{{ route('tools.equipment') }}" target="_blank" class="wf-btn wf-btn-xs" style="color: var(--cbm-blue); font-size: 0.74rem; font-weight: 700; text-decoration: none;">
                    Tools &amp; Equipment &rsaquo;
                </a>
            </div>
        </div>

        {{-- Interactive Drag & Drop Board (Dynamic Active Stations) --}}
        <div style="display: flex; flex-direction: column; gap: 1.25rem; margin-bottom: 1.5rem;">
            @php
                $stationsToRender = $stationFilter !== '' ? [$stationFilter] : $activeStations;
            @endphp

            @foreach($stationsToRender as $sta)
                @php
                    $staModel = $activeStationsMap->get($sta);
                    $staName = $staModel?->station_name ?? ($sta === 'CGK' ? 'Jakarta (Soekarno-Hatta & Hangar)' : 'Surabaya (Juanda Painting Base)');
                    $staHangar = $staModel?->hangar_facility ?: 'Painting Bay';
                    $staPic = $staModel?->pic_lead_name ?: 'Belum ditentukan';
                @endphp
                <div class="cbm-card" style="padding: 1.1rem;">
                    {{-- Station Row Title --}}
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.85rem; border-bottom: 1px solid var(--cbm-card-border); padding-bottom: 0.6rem;">
                        <div style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                            <span class="wf-badge" style="font-weight: 800; font-size: 0.78rem; background: {{ $sta === 'CGK' ? 'rgba(53, 91, 245, 0.14)' : 'var(--cbm-lavender-surface)' }}; color: {{ $sta === 'CGK' ? 'var(--cbm-blue)' : 'var(--cbm-lavender-text)' }};">
                                {{ $sta }}
                            </span>
                            <strong style="color: var(--cbm-text); font-size: 0.95rem;">
                                {{ $staName }} &bull; {{ $staHangar }}
                            </strong>
                        </div>
                        <div style="font-size: 0.75rem; color: var(--cbm-text-muted);">
                            PIC Lead: <strong style="color: var(--cbm-text);">{{ $staPic }}</strong>
                        </div>
                    </div>

                    {{-- 7-Day Columns Grid --}}
                    <div style="display: grid; grid-template-columns: repeat(7, minmax(138px, 1fr)); gap: 0.55rem; overflow-x: auto;">
                        @foreach($weekDays as $day)
                            @php
                                $cellDate = $day['date'];
                                $itemsInCell = $scheduleMatrix[$sta][$cellDate] ?? [];
                            @endphp
                            <div
                                wire:key="cell-{{ $sta }}-{{ $cellDate }}"
                                x-data
                                x-on:dragover.prevent="$el.style.background = 'rgba(53, 91, 245, 0.12)'"
                                x-on:dragleave.prevent="$el.style.background = 'var(--cbm-input-bg)'"
                                x-on:drop.prevent="
                                    $el.style.background = 'var(--cbm-input-bg)';
                                    let dt = event.dataTransfer;
                                    let schedId = dt.getData('scheduleId');
                                    let poolReg = dt.getData('poolReg');
                                    if (schedId) {
                                        $wire.moveSchedule(schedId, '{{ $cellDate }}', '{{ $sta }}');
                                    } else if (poolReg) {
                                        $wire.scheduleFromPool(poolReg, '{{ $cellDate }}', '{{ $sta }}');
                                    }
                                "
                                style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; padding: 0.55rem; min-height: 185px; display: flex; flex-direction: column; transition: background 0.15s ease;"
                            >
                                {{-- Day Header --}}
                                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--cbm-card-border); padding-bottom: 0.35rem; margin-bottom: 0.5rem;">
                                    <span style="font-size: 0.74rem; font-weight: 700; color: {{ $day['is_today'] ? 'var(--cbm-blue)' : 'var(--cbm-text)' }};">
                                        {{ $day['day_name'] }}
                                    </span>
                                    <span style="font-size: 0.68rem; color: var(--cbm-text-muted);">
                                        {{ $day['short_date'] }}
                                    </span>
                                </div>

                                {{-- Droppable List of Schedules --}}
                                <div style="display: flex; flex-direction: column; gap: 0.45rem; flex: 1;">
                                    @forelse($itemsInCell as $plan)
                                        <div
                                            wire:key="plan-{{ $plan->id }}"
                                            draggable="true"
                                            x-data
                                            x-on:dragstart="
                                                event.dataTransfer.setData('scheduleId', '{{ $plan->id }}');
                                                $el.style.opacity = '0.4';
                                            "
                                            x-on:dragend="$el.style.opacity = '1'"
                                            style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-left: 3px solid {{ $plan->status === 'COMPLETED' ? '#10b981' : ($plan->status === 'IN_PROGRESS' ? '#f59e0b' : 'var(--cbm-blue)') }}; border-radius: 0.6rem; padding: 0.5rem; cursor: grab; box-shadow: var(--cbm-card-shadow);"
                                        >
                                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.25rem;">
                                                <strong style="color: var(--cbm-text); font-size: 0.8rem;">
                                                    {{ $plan->ac_reg }}
                                                </strong>
                                                <div style="display: flex; align-items: center; gap: 0.25rem;">
                                                    @if($plan->hasPhotos())
                                                        <span title="Photo Evidence Tersedia" style="color: var(--cbm-blue); display: inline-flex;">
                                                            <svg style="width:.78rem;height:.78rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M1 8a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 018.07 3h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0016.07 6H17a2 2 0 012 2v7a2 2 0 01-2 2H3a2 2 0 01-2-2V8zm13.5 3a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM10 14a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"/></svg>
                                                        </span>
                                                    @endif
                                                    <span class="wf-badge {{ $plan->statusBadgeClass() }}" style="font-size: 0.58rem; padding: 0.08rem 0.35rem;">
                                                        {{ $plan->statusLabel() }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div style="font-size: 0.68rem; color: var(--cbm-text-muted); margin-top: 0.15rem;">
                                                {{ $plan->operator }} &bull; {{ $plan->ac_type }}
                                            </div>

                                            <div style="margin-top: 0.28rem;">
                                                <span class="wf-badge" style="font-size: 0.62rem; background: var(--cbm-lavender-surface); color: var(--cbm-lavender-text); padding: 0.1rem 0.4rem;">
                                                    {{ $plan->component_area ?: 'Radome' }}
                                                </span>
                                            </div>

                                            <div style="font-size: 0.65rem; color: var(--cbm-text-muted); margin-top: 0.25rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $plan->work_scope }}">
                                                {{ $plan->work_scope }}
                                            </div>

                                            {{-- Curing Time & Ground Time Badge --}}
                                            @php
                                                $cBadge = $plan->curingBadge();
                                            @endphp
                                            <div style="margin-top: 0.28rem;">
                                                <span class="wf-badge" style="font-size: 0.58rem; padding: 0.1rem 0.38rem; {{ $cBadge['style'] }}">
                                                    {{ $cBadge['label'] }}
                                                </span>
                                            </div>

                                            {{-- Card Actions --}}
                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.4rem; padding-top: 0.3rem; border-top: 1px dashed var(--cbm-divider);">
                                                <span style="font-size: 0.62rem; font-weight: 600; color: var(--cbm-text-muted);">
                                                    {{ $plan->manpower_count }} MP
                                                </span>
                                                <div style="display: flex; gap: 0.25rem; align-items: center;">
                                                    @if($plan->status !== 'COMPLETED')
                                                        <button type="button" wire:click="updateStatus({{ $plan->id }}, 'COMPLETED')" title="Mark Completed" style="background: rgba(16, 185, 129, 0.12); border: none; color: #10b981; cursor: pointer; width: 1.35rem; height: 1.35rem; border-radius: 0.35rem; display: inline-flex; align-items: center; justify-content: center;">
                                                            <svg style="width:.75rem;height:.75rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/></svg>
                                                        </button>
                                                    @endif
                                                    <button type="button" wire:click="openScheduleModal({{ $plan->id }})" title="Edit / Photo Evidence" style="background: rgba(53, 91, 245, 0.12); border: none; color: var(--cbm-blue); cursor: pointer; width: 1.35rem; height: 1.35rem; border-radius: 0.35rem; display: inline-flex; align-items: center; justify-content: center;">
                                                        <svg style="width:.72rem;height:.72rem;" viewBox="0 0 20 20" fill="currentColor"><path d="M5.433 13.917l1.262-3.155A4 4 0 017.58 9.42l6.92-6.918a2.121 2.121 0 013 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 01-.65-.65z"/><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0010 3H4.75A2.75 2.75 0 002 5.75v9.5A2.75 2.75 0 004.75 18h9.5A2.75 2.75 0 0017 15.25V10a.75.75 0 00-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5z"/></svg>
                                                    </button>
                                                    <button type="button" wire:click="deleteSchedule({{ $plan->id }})" wire:confirm="Hapus jadwal PPO pesawat ini?" title="Hapus" style="background: rgba(239, 68, 68, 0.12); border: none; color: #ef4444; cursor: pointer; width: 1.35rem; height: 1.35rem; border-radius: 0.35rem; display: inline-flex; align-items: center; justify-content: center;">
                                                        <svg style="width:.72rem;height:.72rem;" viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div style="flex: 1; display: flex; align-items: center; justify-content: center; font-size: 0.68rem; color: var(--cbm-text-muted); text-align: center; padding: 0.5rem 0;">
                                            Drop A/C di sini
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Aircraft Backlog Pool --}}
        <div class="cbm-card" style="padding: 1.1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.85rem;">
                <div>
                    <strong style="color: var(--cbm-text); font-size: 0.95rem;">
                        Pool Pesawat Siap Dijadwalkan (Backlog Fleet Pool)
                    </strong>
                    <div style="font-size: 0.75rem; color: var(--cbm-text-muted);">
                        Tarik kartu registrasi pesawat di bawah ke slot tanggal &amp; station di atas.
                    </div>
                </div>
                <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                    <input type="text" wire:model.live.debounce.300ms="poolSearch" placeholder="Cari PK-..." class="cbm-input-control" style="width: 170px; font-size: 0.78rem;">
                    <select wire:model.live="poolAocFilter" class="cbm-select-control" style="font-size: 0.78rem;">
                        <option value="">All AOC</option>
                        @foreach(\App\Models\Aoc::activeUpperNames() as $aocUpper)
                            <option value="{{ $aocUpper }}">{{ $aocUpper }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(142px, 1fr)); gap: 0.55rem;">
                @forelse($aircraftPool as $ac)
                    <div
                        wire:key="pool-{{ $ac->id }}"
                        draggable="true"
                        x-data
                        x-on:dragstart="
                            event.dataTransfer.setData('poolReg', '{{ $ac->registration }}');
                            $el.style.opacity = '0.4';
                        "
                        x-on:dragend="$el.style.opacity = '1'"
                        style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.65rem; padding: 0.55rem 0.65rem; cursor: grab; text-align: left; transition: border-color .18s ease, transform .18s ease;"
                    >
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <strong style="color: var(--cbm-blue); font-size: 0.82rem;">
                                {{ $ac->registration }}
                            </strong>
                            <span style="font-size: 0.62rem; font-weight: 700; color: var(--cbm-text-muted); text-transform: uppercase; letter-spacing: 0.04em;">
                                Drag
                            </span>
                        </div>
                        <div style="font-size: 0.68rem; color: var(--cbm-text-muted); margin-top: 0.15rem;">
                            {{ $ac->maskapai }}
                        </div>
                        <div style="font-size: 0.65rem; color: var(--cbm-text); margin-top: 0.12rem; font-weight: 600;">
                            {{ $ac->tipe ?: $ac->type_raw }}
                        </div>
                    </div>
                @empty
                    <div style="grid-column: 1 / -1; padding: 1.5rem; text-align: center; color: var(--cbm-text-muted); font-size: 0.8rem;">
                        Tidak ada pesawat aktif yang sesuai filter.
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- TAB 2: QUARTERLY CAPACITY & PERFORMANCE                    --}}
    {{-- ========================================================== --}}
    @if($activeTab === 'quarterly')
        {{-- Quarter Selector Card --}}
        <div class="mod-card" style="padding: 0.95rem 1.15rem; margin-bottom: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <span style="font-size: 0.75rem; font-weight: 700; color: var(--cbm-text-muted); text-transform: uppercase;">Periode:</span>
                    <select wire:model.live="quarterYear" class="cbm-select-control" style="font-size: 0.82rem;">
                        @for($y = now()->year + 1; $y >= now()->year - 3; $y--)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>

                    <select wire:model.live="quarter" class="cbm-select-control" style="font-size: 0.82rem;">
                        <option value="1">Q1 (Jan &ndash; Mar)</option>
                        <option value="2">Q2 (Apr &ndash; Jun)</option>
                        <option value="3">Q3 (Jul &ndash; Sep)</option>
                        <option value="4">Q4 (Okt &ndash; Des)</option>
                    </select>

                    <button type="button" wire:click="openCapacityModal" class="wf-btn wf-btn-xs" style="background: var(--cbm-blue); color: #ffffff; border: none; font-weight: 700; border-radius: 0.5rem; padding: 0.42rem 0.85rem;">
                        Target Kapasitas
                    </button>
                </div>

                <div style="font-size: 0.8rem; color: var(--cbm-text-muted);">
                    Periode: <strong style="color: var(--cbm-text);">{{ $quarterData['date_range'] }}</strong>
                </div>
            </div>
        </div>

        {{-- Quarterly KPI Metric Summary Cards --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.85rem; margin-bottom: 1.25rem;">
            <div class="cbm-card" style="padding: 1.1rem;">
                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted);">Target Kapasitas</div>
                <div style="font-size: 1.65rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.2rem;">
                    {{ $quarterData['target_total'] }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-text-muted);">A/C</span>
                </div>
                <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.3rem;">
                    CGK: {{ $quarterData['target_cgk'] }} &bull; SUB: {{ $quarterData['target_sub'] }}
                </div>
            </div>

            <div class="cbm-card mod-card-lavender" style="padding: 1.1rem;">
                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-lavender-text);">COMPLETED</div>
                <div style="font-size: 1.65rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.2rem;">
                    {{ $quarterData['total_completed'] }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-text-muted);">A/C</span>
                </div>
                <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.3rem;">
                    IN PROGRESS: {{ $quarterData['total_in_progress'] }}
                </div>
            </div>

            <div class="cbm-card mod-card-blue" style="padding: 1.1rem;">
                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: rgba(255,255,255,0.85);">Achievement Rate</div>
                <div style="font-size: 1.65rem; font-weight: 800; color: #FFFFFF; margin-top: 0.2rem;">
                    {{ $quarterData['achievement_pct'] }}%
                </div>
                <div style="margin-top: 0.45rem; background: rgba(255, 255, 255, 0.22); border-radius: 999px; height: 6px; overflow: hidden;">
                    <div style="background: #D2FC59; height: 100%; width: {{ $quarterData['achievement_pct'] }}%;"></div>
                </div>
            </div>

            <div class="cbm-card" style="padding: 1.1rem;">
                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted);">Total Scheduled</div>
                <div style="font-size: 1.65rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.2rem;">
                    {{ $quarterData['total_handled'] }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-text-muted);">A/C</span>
                </div>
                <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.3rem;">
                    PLANNED: {{ $quarterData['total_planned'] }} A/C
                </div>
            </div>
        </div>

        {{-- Station Painting Capacity Breakdown (Dynamic) --}}
        <div class="cbm-card" style="padding: 1.15rem; margin-bottom: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <strong style="color: var(--cbm-text); font-size: 0.95rem;">
                        Kapasitas Painting &bull; Target Kuartal
                    </strong>
                    <div style="font-size: 0.72rem; color: var(--cbm-text-muted);">
                        Distribusi target vs realisasi painting per station operasional
                    </div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(310px, 1fr)); gap: 1rem;">
                @foreach($quarterData['station_stats'] as $stCode => $stStat)
                    <div style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; padding: 1.15rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--cbm-card-border); padding-bottom: 0.55rem; margin-bottom: 0.75rem;">
                            <div>
                                <strong style="color: {{ $stCode === 'CGK' ? 'var(--cbm-blue)' : ($stCode === 'SUB' ? 'var(--cbm-lavender-text)' : 'var(--cbm-text)') }}; font-size: 1rem;">
                                    {{ $stCode }} - {{ $stCode === 'CGK' ? 'Jakarta Cengkareng' : ($stCode === 'SUB' ? 'Surabaya Juanda' : $stStat['name']) }}
                                </strong>
                                <div style="font-size: 0.72rem; color: var(--cbm-text-muted);">
                                    {{ $stStat['hangar'] }} &bull; PIC: {{ $stStat['pic'] }}
                                </div>
                            </div>
                            <span class="wf-badge" style="background: {{ $stCode === 'CGK' ? 'rgba(53, 91, 245, 0.14)' : 'var(--cbm-lavender-surface)' }}; color: {{ $stCode === 'CGK' ? 'var(--cbm-blue)' : 'var(--cbm-lavender-text)' }}; font-weight: 800;">
                                {{ $stStat['percentage'] }}%
                            </span>
                        </div>

                        <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 0.45rem;">
                            <span style="color: var(--cbm-text-muted);">Realisasi COMPLETED:</span>
                            <strong style="color: var(--cbm-text);">{{ $stStat['completed'] }} / {{ $stStat['target'] }} A/C</strong>
                        </div>

                        <div style="background: var(--cbm-bg-subtle); border-radius: 999px; height: 8px; overflow: hidden;">
                            <div style="background: {{ $stCode === 'CGK' ? 'var(--cbm-blue)' : 'var(--cbm-lavender-text)' }}; height: 100%; width: {{ $stStat['percentage'] }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Component Defect Breakdown --}}
        <div class="cbm-card" style="padding: 1.15rem; margin-bottom: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <strong style="color: var(--cbm-text); font-size: 0.95rem;">
                        Distribusi Area Kerusakan Cat
                    </strong>
                    <div style="font-size: 0.72rem; color: var(--cbm-text-muted);">
                        Distribusi area pengerjaan PPO per komponen pesawat (Q{{ $quarterData['quarter'] }} {{ $quarterData['year'] }})
                    </div>
                </div>
                @if(!empty($quarterData['defect_breakdown']))
                    <span class="wf-badge" style="background: var(--cbm-lavender-surface); color: var(--cbm-lavender-text); border: 1px solid var(--cbm-lavender-border); font-size: 0.72rem; font-weight: 700;">
                        Top Area: {{ $quarterData['defect_breakdown'][0]['label'] }} ({{ $quarterData['defect_breakdown'][0]['percentage'] }}%)
                    </span>
                @endif
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(265px, 1fr)); gap: 0.75rem;">
                @foreach($quarterData['defect_breakdown'] as $df)
                    <div style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; padding: 0.8rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 0.35rem;">
                            <strong style="color: var(--cbm-text);">{{ $df['label'] }}</strong>
                            <span style="color: var(--cbm-blue); font-weight: 800;">{{ $df['count'] }} A/C ({{ $df['percentage'] }}%)</span>
                        </div>
                        <div style="background: var(--cbm-bg-subtle); border-radius: 999px; height: 6px; overflow: hidden; margin-bottom: 0.45rem;">
                            <div style="background: var(--cbm-blue); height: 100%; width: {{ $df['percentage'] }}%;"></div>
                        </div>
                        <div style="font-size: 0.68rem; color: var(--cbm-text-muted); display: flex; justify-content: space-between;">
                            <span>COMPLETED: <strong style="color: #10b981;">{{ $df['completed'] }}</strong></span>
                            <span>OPEN / PLANNED: <strong style="color: #f59e0b;">{{ $df['count'] - $df['completed'] }}</strong></span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- AOC Breakdown Chips --}}
        <div class="cbm-card" style="padding: 1.15rem;">
            <div style="font-size: 0.9rem; font-weight: 800; color: var(--cbm-text); margin-bottom: 0.8rem;">
                Realisasi PPO per AOC (Q{{ $quarterData['quarter'] }} {{ $quarterData['year'] }})
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.75rem;">
                @foreach($quarterData['aoc_breakdown'] as $aocName => $aocStat)
                    <div style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; padding: 0.85rem;">
                        <strong style="color: var(--cbm-text); font-size: 0.85rem;">{{ $aocName }}</strong>
                        <div style="display: flex; justify-content: space-between; font-size: 0.75rem; margin-top: 0.45rem;">
                            <span style="color: var(--cbm-text-muted);">Total:</span>
                            <strong>{{ $aocStat['total'] }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.75rem; margin-top: 0.22rem;">
                            <span style="color: #10b981;">COMPLETED:</span>
                            <strong style="color: #10b981;">{{ $aocStat['completed'] }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.75rem; margin-top: 0.22rem;">
                            <span style="color: #f59e0b;">IN PROGRESS:</span>
                            <strong style="color: #f59e0b;">{{ $aocStat['in_progress'] }}</strong>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- TAB 3: PPO HISTORY LOG                                     --}}
    {{-- ========================================================== --}}
    @if($activeTab === 'logs')
        <div class="cbm-card" style="padding: 1.1rem;">
            {{-- Filter Row --}}
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari A/C Reg / work scope..." class="cbm-input-control" style="width: 220px; font-size: 0.8rem;">

                    <select wire:model.live="logStationFilter" class="cbm-select-control" style="font-size: 0.8rem;">
                        <option value="">All Station</option>
                        @foreach($activeStations as $staOpt)
                            <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="logAreaFilter" class="cbm-select-control" style="font-size: 0.8rem;">
                        <option value="">All Component Area</option>
                        @foreach($componentAreas as $cKey => $cLabel)
                            <option value="{{ $cKey }}">{{ $cLabel }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="logStatusFilter" class="cbm-select-control" style="font-size: 0.8rem;">
                        <option value="">All Status</option>
                        <option value="PLANNED">PLANNED</option>
                        <option value="IN_PROGRESS">IN PROGRESS</option>
                        <option value="COMPLETED">COMPLETED</option>
                        <option value="CANCELLED">CANCELLED</option>
                    </select>
                </div>

                <div style="font-size: 0.78rem; color: var(--cbm-text-muted);">
                    Total: <strong style="color: var(--cbm-text);">{{ $records->total() }}</strong> records
                </div>
            </div>

            {{-- Table --}}
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>A/C Reg</th>
                            <th>Station</th>
                            <th>Date &amp; Slot</th>
                            <th>Component Area</th>
                            <th>Work Scope</th>
                            <th>PIC / Manpower</th>
                            <th style="text-align: center;">Photo Evidence</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $rec)
                            <tr>
                                <td>
                                    <strong style="color: var(--cbm-blue);">{{ $rec->ac_reg }}</strong>
                                    <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">{{ $rec->operator }} &bull; {{ $rec->ac_type }}</div>
                                </td>
                                <td>
                                    <span class="wf-badge" style="font-weight: 700; background: {{ $rec->station === 'CGK' ? 'rgba(53, 91, 245, 0.14)' : 'var(--cbm-lavender-surface)' }}; color: {{ $rec->station === 'CGK' ? 'var(--cbm-blue)' : 'var(--cbm-lavender-text)' }};">
                                        {{ $rec->station }}
                                    </span>
                                </td>
                                <td>
                                    {{ $rec->plan_date->format('d M Y') }}
                                    <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">{{ $rec->slot }}</div>
                                </td>
                                <td>
                                    <span class="wf-badge" style="background: var(--cbm-lavender-surface); color: var(--cbm-lavender-text); font-size: 0.72rem;">
                                        {{ $rec->component_area ?: 'Radome' }}
                                    </span>
                                </td>
                                <td>
                                    {{ $rec->work_scope }}
                                    @if($rec->notes)
                                        <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">{{ $rec->notes }}</div>
                                    @endif
                                </td>
                                <td>
                                    {{ $rec->technician_lead ?: '-' }}
                                    <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">{{ $rec->manpower_count }} MP</div>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; gap: 0.35rem; align-items: center;">
                                        @if($rec->photo_before)
                                            <button type="button" wire:click="viewPhoto('{{ $rec->photoBeforeUrl() }}', 'Before: {{ $rec->ac_reg }} ({{ $rec->component_area }})')" class="wf-btn wf-btn-xs" title="View Before Photo">
                                                Before
                                            </button>
                                        @endif
                                        @if($rec->photo_after)
                                            <button type="button" wire:click="viewPhoto('{{ $rec->photoAfterUrl() }}', 'After: {{ $rec->ac_reg }} ({{ $rec->component_area }})')" class="wf-btn wf-btn-xs" style="color: var(--cbm-blue);" title="View After Photo">
                                                After
                                            </button>
                                        @endif
                                        @if(!$rec->photo_before && !$rec->photo_after)
                                            <span style="color: var(--cbm-text-muted); font-size: 0.72rem;">-</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="wf-badge {{ $rec->statusBadgeClass() }}">
                                        {{ $rec->statusLabel() }}
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; gap: 0.35rem; justify-content: flex-end;">
                                        <button type="button" wire:click="openScheduleModal({{ $rec->id }})" class="wf-btn wf-btn-xs" title="Edit">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="deleteSchedule({{ $rec->id }})" wire:confirm="Hapus jadwal ini?" class="wf-btn wf-btn-xs" style="color: #ef4444;" title="Hapus">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="padding: 2rem; text-align: center; color: var(--cbm-text-muted);">
                                    Tidak ada data jadwal PPO yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mod-pagination">
                {{ $records->links() }}
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 1: JADWAL & EDIT PPO (ERGONOMIC SCROLLABLE MODAL)     --}}
    {{-- ========================================================== --}}
    @if($showScheduleModal)
        <div class="cbm-modal-overlay" wire:click.self="closeScheduleModal">
            <div class="cbm-modal-panel" style="max-width: 40rem;">
                {{-- Modal Header --}}
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">
                            {{ $selectedScheduleId ? 'Edit Jadwal PPO & Photo Evidence' : 'Jadwalkan Pesawat PPO' }}
                        </div>
                        <div class="cbm-modal-subtitle">
                            Station PPO Painting
                        </div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeScheduleModal" aria-label="Close">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                    </button>
                </div>

                {{-- Form with Scrollable Modal Body & Pinned Footer --}}
                <form wire:submit.prevent="saveSchedule">
                    <div class="cbm-modal-body" style="display: flex; flex-direction: column; gap: 0.95rem;">
                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">A/C Reg *</label>
                                <input type="text" wire:model="m_acreg" placeholder="PK-LRA" class="cbm-form-input" style="text-transform: uppercase;" required>
                                @error('m_acreg') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="cbm-form-label">Station *</label>
                                <select wire:model="m_station" class="cbm-form-select">
                                    @foreach($activeStationsMap as $code => $st)
                                        <option value="{{ $code }}">{{ $code }} &mdash; {{ $st->station_name }}</option>
                                    @endforeach
                                </select>
                                @error('m_station') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Plan Date *</label>
                                <input type="date" wire:model="m_date" class="cbm-form-input" required>
                                @error('m_date') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="cbm-form-label">Ground Time Slot *</label>
                                <select wire:model="m_slot" class="cbm-form-select">
                                    @foreach(app(\App\Services\Master\MasterSettings::class)->options('ppo_slot') as $slotCode => $slotLabel)
                                        <option value="{{ $slotCode }}">{{ $slotLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Ground Time — Hours *</label>
                                <input type="number" step="0.5" min="0.5" max="96" wire:model.live="m_ground_time" class="cbm-form-input" required>
                                @error('m_ground_time') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="cbm-form-label">Min. Curing Time — Hours *</label>
                                <input type="number" step="0.5" min="1" max="24" wire:model.live="m_curing_time" class="cbm-form-input" required>
                                @error('m_curing_time') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        @if($m_ground_time >= $m_curing_time)
                            <div class="mod-hint mod-hint-ok" style="margin-bottom: 0; font-size: 0.76rem;">
                                &check; <strong>Curing Time Aman:</strong> Ground time {{ $m_ground_time }} jam mencukupi standar curing primer &amp; polyurethane (min. {{ $m_curing_time }} jam).
                            </div>
                        @else
                            <div class="mod-hint mod-hint-warn" style="margin-bottom: 0; font-size: 0.76rem;">
                                &excl; <strong>Peringatan Risiko Curing:</strong> Ground time ({{ $m_ground_time }} jam) di bawah minimal curing ({{ $m_curing_time }} jam). Disarankan slot RON atau Hangar.
                            </div>
                        @endif

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Component Area *</label>
                                <select wire:model="m_component_area" class="cbm-form-select">
                                    @foreach($componentAreas as $arKey => $arLabel)
                                        <option value="{{ $arKey }}">{{ $arLabel }}</option>
                                    @endforeach
                                </select>
                                @error('m_component_area') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="cbm-form-label">Status *</label>
                                <select wire:model="m_status" class="cbm-form-select">
                                    <option value="PLANNED">PLANNED</option>
                                    <option value="IN_PROGRESS">IN PROGRESS</option>
                                    <option value="COMPLETED">COMPLETED</option>
                                    <option value="CANCELLED">CANCELLED</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="cbm-form-label">Work Scope *</label>
                            <input type="text" wire:model="m_scope" placeholder="Paint Peel Off & Touch-up..." class="cbm-form-input" required>
                            @error('m_scope') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="cbm-grid-3">
                            <div>
                                <label class="cbm-form-label">Severity</label>
                                <select wire:model="m_severity" class="cbm-form-select">
                                    <option value="Minor">Minor</option>
                                    <option value="Medium">Medium</option>
                                    <option value="Major">Major</option>
                                </select>
                            </div>
                            <div>
                                <label class="cbm-form-label">PIC / Lead</label>
                                <input type="text" wire:model="m_technician" placeholder="Nama PIC / Lead Painting" class="cbm-form-input">
                            </div>
                            <div>
                                <label class="cbm-form-label">Manpower</label>
                                <input type="number" wire:model="m_manpower" min="1" max="10" class="cbm-form-input">
                            </div>
                        </div>

                        {{-- Interactive FocusFlow Photo Dropzone Cards (Before & After) --}}
                        <div style="background: var(--cbm-bg-subtle); border: 1px solid var(--cbm-card-border); border-radius: 1rem; padding: 1rem;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.4rem;">
                                <div style="display: flex; align-items: center; gap: 0.45rem;">
                                    <span style="width: 1.75rem; height: 1.75rem; border-radius: 0.55rem; background: var(--cbm-lavender-surface); color: var(--cbm-lavender-text); display: inline-flex; align-items: center; justify-content: center;">
                                        <svg style="width:0.95rem;height:0.95rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M1 8a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 018.07 3h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0016.07 6H17a2 2 0 012 2v7a2 2 0 01-2 2H3a2 2 0 01-2-2V8zm13.5 3a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM10 14a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"/></svg>
                                    </span>
                                    <div>
                                        <strong style="font-size: 0.82rem; color: var(--cbm-text); display: block; line-height: 1.2;">
                                            Photo Evidence (Before &amp; After)
                                        </strong>
                                        <span style="font-size: 0.7rem; color: var(--cbm-text-muted);">
                                            Klik atau drop file gambar (JPG/PNG, maks. 5MB)
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="cbm-grid-2">
                                {{-- Photo Before Dropzone --}}
                                <div>
                                    <label class="ppo-dropzone">
                                        <input type="file" wire:model="photo_before_upload" accept="image/*">
                                        @if($photo_before_upload)
                                            <img src="{{ $photo_before_upload->temporaryUrl() }}" alt="Preview Before" class="ppo-dz-preview">
                                            <span class="ppo-dz-pill" style="color: var(--cbm-blue); border-color: var(--cbm-blue);">Before &bull; Siap Diunggah</span>
                                        @elseif($m_photo_before)
                                            <img src="{{ \App\Services\Cloud\ModuleMediaDriveService::url($m_photo_before) }}" alt="Foto Before" class="ppo-dz-preview">
                                            <span class="ppo-dz-pill">Before &bull; Tersimpan — Klik untuk ganti</span>
                                        @else
                                            <div class="ppo-dz-icon">
                                                <svg style="width:1.15rem;height:1.15rem;" viewBox="0 0 20 20" fill="currentColor"><path d="M9.25 13.25a.75.75 0 001.5 0V4.636l2.955 3.129a.75.75 0 001.09-1.03l-4.25-4.5a.75.75 0 00-1.09 0l-4.25 4.5a.75.75 0 101.09 1.03L9.25 4.636v8.614z"/><path d="M3.5 12.75a.75.75 0 00-1.5 0v2.5A2.75 2.75 0 004.75 18h10.5A2.75 2.75 0 0018 15.25v-2.5a.75.75 0 00-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5z"/></svg>
                                            </div>
                                            <div class="ppo-dz-title">Upload Photo Before</div>
                                            <div class="ppo-dz-sub">Kondisi sebelum touch-up</div>
                                            <span class="ppo-dz-pill">Pilih Gambar</span>
                                        @endif
                                    </label>
                                    <div wire:loading wire:target="photo_before_upload" style="margin-top: 0.35rem;">
                                        <span class="cbm-spinner" style="width: 100%; height: 0.45rem;"></span>
                                    </div>
                                    @error('photo_before_upload') <span class="mod-field-error">{{ $message }}</span> @enderror
                                </div>

                                {{-- Photo After Dropzone --}}
                                <div>
                                    <label class="ppo-dropzone">
                                        <input type="file" wire:model="photo_after_upload" accept="image/*">
                                        @if($photo_after_upload)
                                            <img src="{{ $photo_after_upload->temporaryUrl() }}" alt="Preview After" class="ppo-dz-preview">
                                            <span class="ppo-dz-pill" style="color: #10b981; border-color: rgba(16,185,129,0.4);">After &bull; Siap Diunggah</span>
                                        @elseif($m_photo_after)
                                            <img src="{{ \App\Services\Cloud\ModuleMediaDriveService::url($m_photo_after) }}" alt="Foto After" class="ppo-dz-preview">
                                            <span class="ppo-dz-pill">After &bull; Tersimpan — Klik untuk ganti</span>
                                        @else
                                            <div class="ppo-dz-icon">
                                                <svg style="width:1.15rem;height:1.15rem;" viewBox="0 0 20 20" fill="currentColor"><path d="M9.25 13.25a.75.75 0 001.5 0V4.636l2.955 3.129a.75.75 0 001.09-1.03l-4.25-4.5a.75.75 0 00-1.09 0l-4.25 4.5a.75.75 0 101.09 1.03L9.25 4.636v8.614z"/><path d="M3.5 12.75a.75.75 0 00-1.5 0v2.5A2.75 2.75 0 004.75 18h10.5A2.75 2.75 0 0018 15.25v-2.5a.75.75 0 00-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5z"/></svg>
                                            </div>
                                            <div class="ppo-dz-title">Upload Photo After</div>
                                            <div class="ppo-dz-sub">Hasil akhir pengerjaan</div>
                                            <span class="ppo-dz-pill">Pilih Gambar</span>
                                        @endif
                                    </label>
                                    <div wire:loading wire:target="photo_after_upload" style="margin-top: 0.35rem;">
                                        <span class="cbm-spinner" style="width: 100%; height: 0.45rem;"></span>
                                    </div>
                                    @error('photo_after_upload') <span class="mod-field-error">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="cbm-form-label">Remarks</label>
                            <textarea wire:model="m_notes" rows="2" placeholder="Catatan pengerjaan, material primer, dsb..." class="cbm-form-textarea" style="min-height: 4.25rem;"></textarea>
                        </div>
                    </div>

                    {{-- Pinned Modal Footer --}}
                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeScheduleModal" class="mod-btn-outline">
                            Batal
                        </button>
                        <button type="submit" class="mod-btn-primary">
                            Simpan Jadwal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 2: TARGET KAPASITAS KUARTAL                          --}}
    {{-- ========================================================== --}}
    @if($showCapacityModal)
        <div class="cbm-modal-overlay" wire:click.self="closeCapacityModal">
            <div class="cbm-modal-panel" style="max-width: 30rem;">
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Target Kapasitas PPO</div>
                        <div class="cbm-modal-subtitle">Q{{ $quarter }} {{ $quarterYear }} &bull; Target Kapasitas Painting Station</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeCapacityModal" aria-label="Close">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="saveQuarterCapacity">
                    <div class="cbm-modal-body" style="display: flex; flex-direction: column; gap: 0.9rem;">
                        <div>
                            <label class="cbm-form-label">Target Station CGK *</label>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <input type="number" wire:model="inputCapacityCgk" min="1" max="500" class="cbm-form-input" style="width: 130px;" required>
                                <span style="font-size: 0.78rem; color: var(--cbm-text-muted);">A/C per Kuartal</span>
                            </div>
                            @error('inputCapacityCgk') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="cbm-form-label">Target Station SUB *</label>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <input type="number" wire:model="inputCapacitySub" min="1" max="500" class="cbm-form-input" style="width: 130px;" required>
                                <span style="font-size: 0.78rem; color: var(--cbm-text-muted);">A/C per Kuartal</span>
                            </div>
                            @error('inputCapacitySub') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>

                        {{-- Additional Dynamic Active Stations --}}
                        @foreach($activeStationsMap as $dynCode => $dynSta)
                            @if(!in_array($dynCode, ['CGK', 'SUB'], true))
                                <div>
                                    <label class="cbm-form-label">Target Station {{ $dynCode }} ({{ $dynSta->station_name }}) *</label>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <input type="number" wire:model="inputStationCapacities.{{ $dynCode }}" min="1" max="500" class="cbm-form-input" style="width: 130px;" required>
                                        <span style="font-size: 0.78rem; color: var(--cbm-text-muted);">A/C per Kuartal</span>
                                    </div>
                                    @error('inputStationCapacities.'.$dynCode) <span class="mod-field-error">{{ $message }}</span> @enderror
                                </div>
                            @endif
                        @endforeach

                        <div>
                            <label class="cbm-form-label">Remarks</label>
                            <input type="text" wire:model="capacityNotes" placeholder="Catatan target kapasitas..." class="cbm-form-input">
                        </div>
                    </div>

                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeCapacityModal" class="mod-btn-outline">
                            Batal
                        </button>
                        <button type="submit" class="mod-btn-primary">
                            Simpan Target
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 3: PHOTO PREVIEW ZOOM MODAL                          --}}
    {{-- ========================================================== --}}
    @if($showPhotoModal)
        <div class="cbm-modal-overlay" wire:click.self="closePhotoModal">
            <div class="cbm-modal-panel" style="max-width: 50rem;">
                <div class="cbm-modal-header">
                    <div class="cbm-modal-title">
                        {{ $photoModalTitle ?: 'Photo Evidence PPO' }}
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closePhotoModal" aria-label="Close">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                    </button>
                </div>
                <div class="cbm-modal-body" style="text-align: center; background: #0D0F14;">
                    <img src="{{ $photoModalUrl }}" alt="Photo Evidence PPO" style="max-width: 100%; max-height: 70vh; object-fit: contain; border-radius: 0.5rem;">
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 4: MASTER DATA STATION PAINTING                      --}}
    {{-- ========================================================== --}}
    @if($showStationManageModal)
        <div class="cbm-modal-overlay" wire:click.self="closeStationManageModal">
            <div class="cbm-modal-panel" style="max-width: 52rem;">
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Data Master &bull; Station PPO Painting</div>
                        <div class="cbm-modal-subtitle">Kelola station aktif, fasilitas hangar, PIC lead, dan baseline kapasitas pengecatan</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeStationManageModal" aria-label="Close">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                    </button>
                </div>

                <div class="cbm-modal-body" style="display: flex; flex-direction: column; gap: 1.25rem;">
                    {{-- Form Tambah / Edit Station --}}
                    <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.85rem; padding: 1rem;">
                        <div style="font-size: 0.82rem; font-weight: 800; color: var(--cbm-text); margin-bottom: 0.75rem; display: flex; justify-content: space-between; align-items: center;">
                            <span>{{ $editingStationId ? 'Edit Station Painting' : 'Tambah Station Painting Baru' }}</span>
                            @if($editingStationId)
                                <button type="button" wire:click="resetStationForm" class="wf-btn wf-btn-xs" style="color: var(--cbm-text-muted);">
                                    Batal Edit / Tambah Baru
                                </button>
                            @endif
                        </div>

                        <form wire:submit.prevent="saveStation">
                            <div class="cbm-grid-3" style="gap: 0.75rem; margin-bottom: 0.75rem;">
                                <div>
                                    <label class="cbm-form-label">Kode Station — 3-4 Huruf *</label>
                                    <input type="text" wire:model="sta_code" placeholder="KNO" class="cbm-form-input" style="text-transform: uppercase;" required>
                                    @error('sta_code') <span class="mod-field-error">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="cbm-form-label">Nama Station / Bandara *</label>
                                    <input type="text" wire:model="sta_name" placeholder="Medan Kualanamu" class="cbm-form-input" required>
                                    @error('sta_name') <span class="mod-field-error">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="cbm-form-label">Fasilitas Hangar / Bay</label>
                                    <input type="text" wire:model="sta_hangar" placeholder="Hangar 2 Painting Bay" class="cbm-form-input">
                                    @error('sta_hangar') <span class="mod-field-error">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="cbm-grid-3" style="gap: 0.75rem; margin-bottom: 0.75rem;">
                                <div>
                                    <label class="cbm-form-label">PIC Lead Painting</label>
                                    <input type="text" wire:model="sta_pic_lead" placeholder="Nama Supervisor" class="cbm-form-input">
                                </div>
                                <div>
                                    <label class="cbm-form-label">Baseline Kapasitas — A/C / Q *</label>
                                    <input type="number" min="1" max="500" wire:model="sta_baseline_capacity" class="cbm-form-input" required>
                                    @error('sta_baseline_capacity') <span class="mod-field-error">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="cbm-form-label">Status &amp; Urutan</label>
                                    <div style="display: flex; align-items: center; gap: 0.65rem; height: 38px;">
                                        <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; cursor: pointer; color: var(--cbm-text);">
                                            <input type="checkbox" wire:model="sta_is_active">
                                            Aktif
                                        </label>
                                        <input type="number" min="0" wire:model="sta_sort_order" placeholder="Urutan" class="cbm-form-input" style="width: 75px;">
                                    </div>
                                </div>
                            </div>

                            <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                                <button type="submit" class="mod-btn-primary" style="font-size: 0.78rem; padding: 0.45rem 1rem;">
                                    {{ $editingStationId ? 'Simpan Perubahan Station' : 'Tambah ke Data Master' }}
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Daftar Station Terdaftar --}}
                    <div>
                        <div style="font-size: 0.82rem; font-weight: 800; color: var(--cbm-text); margin-bottom: 0.55rem;">
                            Daftar Station Painting Terdaftar
                        </div>

                        <div class="cbm-table-container">
                            <table class="cbm-table">
                                <thead>
                                    <tr>
                                        <th style="width: 5rem;">KODE</th>
                                        <th>NAMA STATION &amp; BANDARA</th>
                                        <th>FASILITAS HANGAR</th>
                                        <th>PIC LEAD</th>
                                        <th style="text-align: center;">TARGET BASE</th>
                                        <th style="text-align: center;">STATUS</th>
                                        <th style="text-align: right; width: 7rem;">AKSI</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($allMasterStations as $st)
                                        <tr>
                                            <td>
                                                <strong style="color: var(--cbm-blue); font-size: 0.88rem;">{{ $st->station_code }}</strong>
                                            </td>
                                            <td>
                                                <div style="font-weight: 700; color: var(--cbm-text);">{{ $st->station_name }}</div>
                                                @if($st->notes)
                                                    <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">{{ $st->notes }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <span style="font-size: 0.78rem; color: var(--cbm-text);">{{ $st->hangar_facility ?: '-' }}</span>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.78rem; color: var(--cbm-text);">{{ $st->pic_lead_name ?: '-' }}</span>
                                            </td>
                                            <td style="text-align: center;">
                                                <span style="font-weight: 700; color: var(--cbm-text);">{{ $st->baseline_capacity }} A/C</span>
                                            </td>
                                            <td style="text-align: center;">
                                                <button
                                                    type="button"
                                                    wire:click="toggleStation({{ $st->id }})"
                                                    class="wf-badge"
                                                    style="cursor: pointer; border: none; background: {{ $st->is_active ? 'rgba(16, 185, 129, 0.16)' : 'rgba(239, 68, 68, 0.16)' }}; color: {{ $st->is_active ? '#10b981' : '#ef4444' }}; font-weight: 800;"
                                                    title="Klik untuk ubah status aktif"
                                                >
                                                    {{ $st->is_active ? 'AKTIF' : 'NONAKTIF' }}
                                                </button>
                                            </td>
                                            <td style="text-align: right;">
                                                <div style="display: flex; gap: 0.35rem; justify-content: flex-end;">
                                                    <button type="button" wire:click="editStation({{ $st->id }})" class="wf-btn wf-btn-xs" title="Edit Station">
                                                        Edit
                                                    </button>
                                                    <button type="button" wire:click="deleteStation({{ $st->id }})" wire:confirm="Hapus station {{ $st->station_code }} dari Data Master?" class="wf-btn wf-btn-xs" style="color: #ef4444;" title="Hapus">
                                                        Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeStationManageModal" class="mod-btn-outline">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
