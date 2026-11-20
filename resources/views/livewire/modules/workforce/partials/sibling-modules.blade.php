@php
    $cross = $crossSummary ?? [];
    $activeKey = $currentModule ?? 'dashboard';
    $unresolvedCnt = $unresolvedAlertsCount ?? 0;
    $leaveCnt = $leaveCount ?? 0;
    $sickCnt = $sickCount ?? 0;

    $siblingCards = [
        [
            'key' => 'workforce',
            'label' => 'Workforce Dashboard',
            'route' => 'modules.workforce-dashboard',
            'badge' => $unresolvedCnt > 0 ? $unresolvedCnt.' Alerts' : 'Synced',
            'badge_class' => $unresolvedCnt > 0 ? 'wf-badge-rejected' : 'wf-badge-approved',
            'line1' => 'Pending Approvals: '.($cross['total_pending'] ?? 0),
            'line2' => 'Leave: '.$leaveCnt.' · Sick: '.$sickCnt,
            'perm' => true,
        ],
        [
            'key' => 'roster',
            'label' => 'Roster & Manpower',
            'route' => 'modules.roster',
            'badge' => 'ROSTER',
            'badge_class' => 'wf-badge-info',
            'line1' => 'Daily · Weekly · Monthly',
            'line2' => 'Daily Report Linkage & Export',
            'perm' => true,
        ],
        [
            'key' => 'training',
            'label' => 'Training (TR)',
            'route' => 'hr.training',
            'badge' => ($cross['training']['active_today'] ?? 0).' Active',
            'badge_class' => 'wf-badge-tr',
            'line1' => 'Pending: '.($cross['training']['pending'] ?? 0).' · Approved: '.($cross['training']['approved'] ?? 0),
            'line2' => 'Matrix · Recurrent · TR Schedule',
            'perm' => auth()->user()?->can('hr.view'),
        ],
        [
            'key' => 'spd',
            'label' => 'Official Travel (SPD)',
            'route' => 'modules.spd',
            'badge' => ($cross['spd']['active_today'] ?? 0).' Active',
            'badge_class' => 'wf-badge-spd',
            'line1' => 'Pending: '.($cross['spd']['pending'] ?? 0).' · Approved: '.($cross['spd']['approved'] ?? 0),
            'line2' => 'Travel Requests & Roster Sync',
            'perm' => true,
        ],
        [
            'key' => 'assessment',
            'label' => 'Assessment (ASM)',
            'route' => 'modules.assessment',
            'badge' => ($cross['assessment']['active_today'] ?? 0).' Active',
            'badge_class' => 'wf-badge-asm',
            'line1' => 'Pending: '.($cross['assessment']['pending'] ?? 0).' · Approved: '.($cross['assessment']['approved'] ?? 0),
            'line2' => 'Schedule · Internal · HC Scores',
            'perm' => true,
        ],
    ];
@endphp

<div>
    <div style="font-size:.73rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--cbm-text-muted);margin-bottom:.45rem;">
        Development &amp; Workforce Suite
    </div>
    <div class="wf-siblings">
        @foreach($siblingCards as $card)
            @if($card['perm'] && Route::has($card['route']))
                <a href="{{ route($card['route']) }}" wire:navigate class="wf-sibling {{ $activeKey === $card['key'] ? 'active' : '' }}">
                    <div class="wf-sibling-top">
                        <span class="wf-sibling-name">{{ $card['label'] }}</span>
                        <span class="wf-badge {{ $card['badge_class'] }}">{{ $card['badge'] }}</span>
                    </div>
                    <div class="wf-sibling-meta">{{ $card['line1'] }}</div>
                    <div class="wf-sibling-meta" style="opacity:.85;">{{ $card['line2'] }}</div>
                </a>
            @endif
        @endforeach
    </div>
</div>

