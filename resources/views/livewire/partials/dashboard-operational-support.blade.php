{{-- ════ SECTION: PROJECTS, OPERATIONAL SUPPORT & QUALITY ════ --}}
<div id="sec-support-projects" class="cbm-section-title cbm-section" style="scroll-margin-top: 8.125rem;">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.2rem;height:1.2rem;"><path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zm4.28 8.03a.75.75 0 00-1.06-1.06l-4.5 4.5-1.97-1.97a.75.75 0 10-1.06 1.06l2.5 2.5a.75.75 0 001.06 0l5.03-5.03z" clip-rule="evenodd" /></svg>
    Projects &amp; Operational Support
</div>

<div class="cbm-stats-grid-6">
    {{-- Card 1: DJA NSRDI R00 --}}
    <div class="cbm-stat-card cbm-sc-blue">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">DJA NSRDI R00</span>
            <div class="cbm-stat-icon cbm-si-blue">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($supportSummary['r00']['total'] ?? 0) }}</div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip" style="color:#3A4EFB;">OK: {{ $supportSummary['r00']['ok'] ?? 0 }}</span>
            <span class="cbm-stat-chip" style="color:#252943;">Not OK: {{ $supportSummary['r00']['not_ok'] ?? 0 }}</span>
            <span class="cbm-stat-chip">Pending: {{ $supportSummary['r00']['pending'] ?? 0 }}</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span>Readiness Rate</span>
                <span style="font-weight:700; color:{{ ($supportSummary['r00']['readiness_rate'] ?? 0) >= 80 ? '#3A4EFB' : (($supportSummary['r00']['readiness_rate'] ?? 0) >= 50 ? '#33A4FA' : '#252943') }};">{{ $supportSummary['r00']['readiness_rate'] ?? 0 }}%</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:{{ $supportSummary['r00']['readiness_rate'] ?? 0 }}%;background:{{ ($supportSummary['r00']['readiness_rate'] ?? 0) >= 80 ? 'linear-gradient(90deg,#3A4EFB,#3A4EFB)' : (($supportSummary['r00']['readiness_rate'] ?? 0) >= 50 ? 'linear-gradient(90deg,#33A4FA,#252943)' : 'linear-gradient(90deg,#252943,#252943)') }};"></div>
            </div>
        </div>
        @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'dja_r00'))
            <div style="margin-top:.6rem;text-align:right;">
                <a href="{{ route('modules.dja-nsrdi-r00') }}" wire:navigate style="font-size:.73rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">Open Module &rarr;</a>
            </div>
        @endif
    </div>

    {{-- Card 2: Transit Check --}}
    <div class="cbm-stat-card cbm-sc-teal">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Transit Check</span>
            <div class="cbm-stat-icon cbm-si-teal">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($supportSummary['transit']['total'] ?? 0) }}</div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip">CBM: {{ $supportSummary['transit']['cbm'] ?? 0 }}</span>
            <span class="cbm-stat-chip">AIEC: {{ $supportSummary['transit']['aiec'] ?? 0 }}</span>
            <span class="cbm-stat-chip" style="color:{{ ($supportSummary['transit']['defects'] ?? 0) > 0 ? '#33A4FA' : 'inherit' }};">Defects: {{ $supportSummary['transit']['defects'] ?? 0 }}</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span>Release Status</span>
                <span style="font-weight:700; color:#3A4EFB;">{{ $supportSummary['transit']['cleared'] ?? 0 }} Cleared</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:100%;background:linear-gradient(90deg,#3A4EFB,#3A4EFB);"></div>
            </div>
        </div>
        @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'transit_check'))
            <div style="margin-top:.6rem;text-align:right;">
                <a href="{{ route('modules.transit-check') }}" wire:navigate style="font-size:.73rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">Open Module &rarr;</a>
            </div>
        @endif
    </div>

    {{-- Card 3: Specialist Projects --}}
    <div class="cbm-stat-card cbm-sc-lavender">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Specialist Projects</span>
            <div class="cbm-stat-icon cbm-si-lavender">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.59 14.37a6 6 0 01-5.84 7.38v-4.8m5.84-2.58a14.98 14.98 0 006.16-12.12A14.98 14.98 0 009.631 8.41m5.96 5.96a14.926 14.926 0 01-5.841 2.58m-.119-8.54a6 6 0 00-7.381 5.84h4.8m2.581-5.84a14.927 14.927 0 00-2.58 5.84m2.699 2.7c-.103.021-.207.041-.311.06a15.09 15.09 0 01-2.448-2.448 14.9 14.9 0 01.06-.312m-2.24 2.39a4.493 4.493 0 00-1.757 4.306 4.493 4.493 0 004.306-1.758M16.5 9a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($supportSummary['specialist']['total'] ?? 0) }}</div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip">In Progress: {{ $supportSummary['specialist']['on_progress'] ?? 0 }}</span>
            <span class="cbm-stat-chip" style="color:var(--cbm-status-success-text);">Ready: {{ $supportSummary['specialist']['ready'] ?? 0 }}</span>
            @if(($supportSummary['specialist']['aog_active'] ?? 0) > 0)
                <span class="cbm-stat-chip" style="color:#f87171;">AOG: {{ $supportSummary['specialist']['aog_active'] }}</span>
            @endif
            <span class="cbm-stat-chip" style="color:var(--cbm-status-success-text);">Completed: {{ $supportSummary['specialist']['completed'] ?? 0 }}</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span style="color:var(--cbm-lavender-text);">Avg Progress</span>
                <span class="cbm-lavender-pct">{{ $supportSummary['specialist']['avg_progress'] ?? 0 }}%</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:{{ $supportSummary['specialist']['avg_progress'] ?? 0 }}%;background:linear-gradient(90deg,#38366B,#33A4FA);"></div>
            </div>
        </div>
        @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'specialist'))
            <div style="margin-top:.6rem;text-align:right;">
                <a href="{{ route('modules.specialist') }}" wire:navigate style="font-size:.73rem;font-weight:700;color:var(--cbm-lavender-text);text-decoration:none;">Open Module &rarr;</a>
            </div>
        @endif
    </div>

    {{-- Card 4: Tools & Equipment --}}
    <div class="cbm-stat-card cbm-sc-orange">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Tools &amp; Equipment</span>
            <div class="cbm-stat-icon cbm-si-orange">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.022h-.008v-.022z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($supportSummary['tools']['total'] ?? 0) }}</div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip" style="color:#3A4EFB;">Ready: {{ $supportSummary['tools']['available'] ?? 0 }}</span>
            <span class="cbm-stat-chip">In Use: {{ $supportSummary['tools']['in_use'] ?? 0 }}</span>
            <span class="cbm-stat-chip" style="color:{{ ($supportSummary['tools']['expiring_soon'] ?? 0) > 0 ? '#252943' : 'inherit' }};">Due Cal: {{ $supportSummary['tools']['expiring_soon'] ?? 0 }}</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span>Tool Availability</span>
                <span style="font-weight:700; color:#3A4EFB;">{{ ($supportSummary['tools']['total'] ?? 0) > 0 ? round((($supportSummary['tools']['available'] ?? 0) / $supportSummary['tools']['total']) * 100) : 0 }}%</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:{{ ($supportSummary['tools']['total'] ?? 0) > 0 ? round((($supportSummary['tools']['available'] ?? 0) / $supportSummary['tools']['total']) * 100) : 0 }}%;background:linear-gradient(90deg,#33A4FA,#252943);"></div>
            </div>
        </div>
        @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'tools_equipment'))
            <div style="margin-top:.6rem;text-align:right;">
                <a href="{{ route('tools.equipment') }}" wire:navigate style="font-size:.73rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">Open Module &rarr;</a>
            </div>
        @endif
    </div>

    {{-- Card 5: Quality & Surveillance --}}
    @php
        $inspAvgScore = $supportSummary['inspection']['surveillance_avg_score'] ?? null;
        $inspOpenTotal = (int) ($supportSummary['inspection']['surveillance_open_defects'] ?? 0)
            + (int) ($supportSummary['inspection']['self_audit_open_defects'] ?? 0);
        $inspBarWidth = $inspAvgScore !== null ? min(100, max(0, (float) $inspAvgScore)) : 0;
        $inspBarColor = $inspAvgScore === null
            ? 'linear-gradient(90deg,#64748b,#475569)'
            : ($inspAvgScore >= 90
                ? 'linear-gradient(90deg,#3A4EFB,#3A4EFB)'
                : ($inspAvgScore >= 80
                    ? 'linear-gradient(90deg,#33A4FA,#252943)'
                    : 'linear-gradient(90deg,#252943,#252943)'));
        $inspScoreColor = $inspAvgScore === null
            ? 'var(--cbm-text-muted)'
            : ($inspAvgScore >= 90 ? '#3A4EFB' : ($inspAvgScore >= 80 ? '#33A4FA' : '#252943'));
    @endphp
    <div class="cbm-stat-card cbm-sc-indigo">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Quality &amp; Surveillance</span>
            <div class="cbm-stat-icon cbm-si-indigo">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format(($supportSummary['inspection']['surveillance_total'] ?? 0) + ($supportSummary['inspection']['self_audit_total'] ?? 0) + ($supportSummary['inspection']['pn_investigate_total'] ?? 0)) }}</div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip">Surv: {{ $supportSummary['inspection']['surveillance_total'] ?? 0 }}</span>
            <span class="cbm-stat-chip">Audit: {{ $supportSummary['inspection']['self_audit_total'] ?? 0 }}</span>
            <span class="cbm-stat-chip" style="color:{{ $inspOpenTotal > 0 ? '#252943' : '#3A4EFB' }};">Open: {{ $inspOpenTotal }}</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span>Avg ACSC Score</span>
                <span style="font-weight:700; color:{{ $inspScoreColor }};">{{ $inspAvgScore !== null ? number_format($inspAvgScore, 1).'%' : '-' }}</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:{{ $inspBarWidth }}%;background:{{ $inspBarColor }};"></div>
            </div>
        </div>
        @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'ac_surveillance'))
            <div style="margin-top:.6rem;text-align:right;">
                <a href="{{ route('modules.inspection.ac-surveillance') }}" wire:navigate style="font-size:.73rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">Open Surveillance &rarr;</a>
            </div>
        @endif
    </div>

    {{-- Card 6: Controlled Documents --}}
    <div class="cbm-stat-card cbm-sc-green">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Controlled Documents</span>
            <div class="cbm-stat-icon cbm-si-green">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($supportSummary['documents']['total'] ?? 0) }}</div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip">SOP: {{ $supportSummary['documents']['sop'] ?? 0 }}</span>
            <span class="cbm-stat-chip">CMPM: {{ $supportSummary['documents']['cmpm'] ?? 0 }}</span>
            <span class="cbm-stat-chip">Reg: {{ $supportSummary['documents']['regulasi'] ?? 0 }}</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span>Compliance Archive</span>
                <span style="font-weight:700; color:#3A4EFB;">Published</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:100%;background:linear-gradient(90deg,#3A4EFB,#3A4EFB);"></div>
            </div>
        </div>
        @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'documents'))
            <div style="margin-top:.6rem;text-align:right;">
                <a href="{{ route('documents.index') }}" wire:navigate style="font-size:.73rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">Open Documents &rarr;</a>
            </div>
        @endif
    </div>

    {{-- Card 7: Daily Attendance Today --}}
    @php
        $attToday = $supportSummary['attendance_today'] ?? ['scheduled' => 0, 'recorded' => 0, 'pending' => 0, 'completion_pct' => 0, 'stations_total' => 0, 'stations_reported' => 0, 'stations_missing' => 0];
        $attPct = (float) ($attToday['completion_pct'] ?? 0);
        $attColor = $attPct >= 90 ? '#3A4EFB' : ($attPct >= 50 ? '#33A4FA' : '#252943');
    @endphp
    <div class="cbm-stat-card cbm-sc-teal">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Daily Attendance Today</span>
            <div class="cbm-stat-icon cbm-si-teal">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($attToday['recorded'] ?? 0) }} <span style="font-size:.95rem;font-weight:700;color:var(--cbm-text-muted);">/ {{ number_format($attToday['scheduled'] ?? 0) }}</span></div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip" style="color:#3A4EFB;">{{ $attToday['stations_reported'] ?? 0 }} STA Reported</span>
            <span class="cbm-stat-chip" style="color:{{ ($attToday['stations_missing'] ?? 0) > 0 ? '#252943' : '#3A4EFB' }};">{{ $attToday['stations_missing'] ?? 0 }} STA Missing</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span>Check-in Completion</span>
                <span style="font-weight:700; color:{{ $attColor }};">{{ number_format($attPct, 1) }}%</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:{{ min(100, max(0, $attPct)) }}%;background:{{ $attColor }};"></div>
            </div>
        </div>
        @if(\App\Livewire\Modules\Attendance\LeaderDailyCheckin::canAccess(auth()->user()))
            <div style="margin-top:.6rem;text-align:right;">
                <a href="{{ route('modules.leader-attendance') }}" wire:navigate style="font-size:.73rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">Open Attendance &rarr;</a>
            </div>
        @endif
    </div>

    {{-- Card 8: Fumigation Interval --}}
    @php
        $fum = $supportSummary['fumigation'] ?? ['total' => 0, 'compliant' => 0, 'due_soon' => 0, 'overdue' => 0, 'no_record' => 0, 'compliance_pct' => 0];
        $fumPct = (float) ($fum['compliance_pct'] ?? 0);
        $fumColor = $fumPct >= 90 ? '#3A4EFB' : ($fumPct >= 70 ? '#33A4FA' : '#252943');
    @endphp
    <div class="cbm-stat-card cbm-sc-orange">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Fumigation Interval</span>
            <div class="cbm-stat-icon cbm-si-orange">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($fum['total'] ?? 0) }}</div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip" style="color:#3A4EFB;">OK: {{ $fum['compliant'] ?? 0 }}</span>
            <span class="cbm-stat-chip" style="color:#33A4FA;">Due: {{ $fum['due_soon'] ?? 0 }}</span>
            <span class="cbm-stat-chip" style="color:{{ ($fum['overdue'] ?? 0) > 0 ? '#252943' : 'inherit' }};">Overdue: {{ $fum['overdue'] ?? 0 }}</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span>Compliance Rate</span>
                <span style="font-weight:700; color:{{ $fumColor }};">{{ number_format($fumPct, 1) }}%</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:{{ min(100, max(0, $fumPct)) }}%;background:{{ $fumColor }};"></div>
            </div>
        </div>
        @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'fumigation'))
            <div style="margin-top:.6rem;text-align:right;">
                <a href="{{ route('modules.fumigation') }}" wire:navigate style="font-size:.73rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">Open Fumigation &rarr;</a>
            </div>
        @endif
    </div>

    {{-- Card 9: Briefing & 5R Compliance --}}
    @php
        $comp5r = $supportSummary['compliance_5r'] ?? ['date' => now()->subDay()->toDateString(), 'submitted' => 0, 'complete' => 0, 'incomplete' => 0, 'stations_count' => 0, 'complete_pct' => 0];
        $compPct = (float) ($comp5r['complete_pct'] ?? 0);
        $compColor = $compPct >= 90 ? '#3A4EFB' : ($compPct >= 60 ? '#33A4FA' : '#252943');
    @endphp
    <div class="cbm-stat-card cbm-sc-green">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Briefing &amp; 5R Compliance</span>
            <div class="cbm-stat-icon cbm-si-green">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($comp5r['submitted'] ?? 0) }}</div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip" style="color:#3A4EFB;">3/3: {{ $comp5r['complete'] ?? 0 }}</span>
            <span class="cbm-stat-chip" style="color:{{ ($comp5r['incomplete'] ?? 0) > 0 ? '#33A4FA' : 'inherit' }};">Partial: {{ $comp5r['incomplete'] ?? 0 }}</span>
            <span class="cbm-stat-chip">{{ $comp5r['stations_count'] ?? 0 }} STA</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span>Complete ({{ \Carbon\Carbon::parse($comp5r['date'] ?? now()->subDay()->toDateString())->format('d M') }})</span>
                <span style="font-weight:700; color:{{ $compColor }};">{{ number_format($compPct, 1) }}%</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:{{ min(100, max(0, $compPct)) }}%;background:{{ $compColor }};"></div>
            </div>
        </div>
        @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'compliance'))
            <div style="margin-top:.6rem;text-align:right;">
                <a href="{{ route('compliance.daily') }}" wire:navigate style="font-size:.73rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">Open 5R Compliance &rarr;</a>
            </div>
        @endif
    </div>
</div>

{{-- ── Specialist Project Workshop — Ringkasan & Produksi ── --}}
@php
    $spMini = $supportSummary['specialist'] ?? [];
    $spProd = $spMini['production'] ?? [];
    $spActivePeriodKey = match ($period ?? 'daily') {
        'weekly' => 'weekly',
        'monthly' => 'monthly',
        default => 'daily',
    };
    $spFmtQty = static function (int $count, int $qty): string {
        return $qty > $count
            ? number_format($count).' ('.number_format($qty).' pcs)'
            : number_format($count);
    };
@endphp
<div class="cbm-stat-card" style="margin-top: 1rem;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:.75rem; flex-wrap:wrap; margin-bottom:.9rem;">
        <div>
            <div style="font-size:.88rem; font-weight:800; color:var(--cbm-text);">Specialist Project Workshop — Ringkasan &amp; Produksi</div>
            <div style="font-size:.74rem; color:var(--cbm-text-muted);">Snapshot antrean workshop, status AOG/U/S, dan capaian produksi Harian, Mingguan, &amp; Bulanan.</div>
        </div>
        @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'specialist'))
            <a href="{{ route('modules.specialist') }}" wire:navigate style="font-size:.74rem; font-weight:700; color:var(--cbm-lavender-text); text-decoration:none; white-space:nowrap;">Buka Specialist Workshop &rarr;</a>
        @endif
    </div>

    {{-- 6 Mini-Dashboard Tiles --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(140px, 1fr)); gap:.65rem; margin-bottom:1rem;">
        <div style="padding:.7rem .85rem; border-radius:.65rem; border:1px solid var(--cbm-card-border); background:rgba(148,163,184,.05);">
            <div style="font-size:.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--cbm-text-muted);">Incoming Queue</div>
            <div style="font-size:1.3rem; font-weight:800; color:var(--cbm-text); font-variant-numeric:tabular-nums;">{{ number_format($spMini['incoming'] ?? 0) }}</div>
            <div style="font-size:.68rem; color:var(--cbm-text-muted);">Antrean U/S masuk</div>
        </div>
        <div style="padding:.7rem .85rem; border-radius:.65rem; border:1px solid var(--cbm-card-border); background:rgba(148,163,184,.05);">
            <div style="font-size:.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--cbm-lavender-text);">Workshop Repair</div>
            <div style="font-size:1.3rem; font-weight:800; color:var(--cbm-text); font-variant-numeric:tabular-nums;">{{ number_format($spMini['in_repair'] ?? 0) }}</div>
            <div style="font-size:.68rem; color:var(--cbm-text-muted);">Avg {{ $spMini['avg_progress'] ?? 0 }}% progress</div>
        </div>
        <div style="padding:.7rem .85rem; border-radius:.65rem; border:1px solid var(--cbm-card-border); background:rgba(148,163,184,.05);">
            <div style="font-size:.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#33A4FA;">Part Robbing</div>
            <div style="font-size:1.3rem; font-weight:800; color:var(--cbm-text); font-variant-numeric:tabular-nums;">{{ number_format($spMini['robbing'] ?? 0) }}</div>
            <div style="font-size:.68rem; color:var(--cbm-text-muted);">Total kanibalisasi</div>
        </div>
        <div style="padding:.7rem .85rem; border-radius:.65rem; border:1px solid var(--cbm-card-border); background:rgba(148,163,184,.05);">
            <div style="font-size:.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#3A4EFB;">Ready Stock</div>
            <div style="font-size:1.3rem; font-weight:800; color:#3A4EFB; font-variant-numeric:tabular-nums;">{{ number_format($spMini['ready'] ?? 0) }}</div>
            <div style="font-size:.68rem; color:var(--cbm-text-muted);">Serviceable siap pakai</div>
        </div>
        <div style="padding:.7rem .85rem; border-radius:.65rem; border:1px solid {{ ($spMini['aog_active'] ?? 0) > 0 ? 'rgba(239,68,68,.45)' : 'var(--cbm-card-border)' }}; background:{{ ($spMini['aog_active'] ?? 0) > 0 ? 'rgba(239,68,68,.08)' : 'rgba(148,163,184,.05)' }};">
            <div style="font-size:.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#f87171;">AOG / Urgent</div>
            <div style="font-size:1.3rem; font-weight:800; color:{{ ($spMini['aog_active'] ?? 0) > 0 ? '#f87171' : 'var(--cbm-text)' }}; font-variant-numeric:tabular-nums;">{{ number_format($spMini['aog_active'] ?? 0) }} <span style="font-size:.78rem; font-weight:600; color:var(--cbm-text-muted);">/ {{ number_format($spMini['urgent_active'] ?? 0) }}</span></div>
            <div style="font-size:.68rem; color:var(--cbm-text-muted);">AOG / Urgent aktif</div>
        </div>
        <div style="padding:.7rem .85rem; border-radius:.65rem; border:1px solid {{ ($spMini['us_issues'] ?? 0) > 0 ? 'rgba(239,68,68,.45)' : 'var(--cbm-card-border)' }}; background:rgba(148,163,184,.05);">
            <div style="font-size:.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:{{ ($spMini['us_issues'] ?? 0) > 0 ? '#f87171' : 'var(--cbm-blue)' }};">Daily U/S Control</div>
            <div style="font-size:1.3rem; font-weight:800; color:var(--cbm-text); font-variant-numeric:tabular-nums;">{{ number_format($spMini['us_checked_today'] ?? 0) }}/{{ number_format($spMini['us_total'] ?? 0) }}</div>
            <div style="font-size:.68rem; color:{{ ($spMini['us_issues'] ?? 0) > 0 ? '#f87171' : 'var(--cbm-text-muted)' }}; font-weight:{{ ($spMini['us_issues'] ?? 0) > 0 ? '700' : '400' }};">
                @if(($spMini['us_issues'] ?? 0) > 0)
                    {{ number_format($spMini['us_issues']) }} temuan / tanpa label
                @else
                    Semua label terkontrol
                @endif
            </div>
        </div>
    </div>

    {{-- 3-Row Production Summary Table --}}
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:.76rem;">
            <thead>
                <tr style="border-bottom:1px solid var(--cbm-card-border); text-align:left; font-size:.66rem; letter-spacing:.05em; color:var(--cbm-text-muted); text-transform:uppercase;">
                    <th style="padding:.5rem .6rem;">Periode</th>
                    <th style="padding:.5rem .6rem;">Rentang</th>
                    <th style="padding:.5rem .6rem; text-align:right;">Masuk — Incoming</th>
                    <th style="padding:.5rem .6rem; text-align:right;">Selesai Repair</th>
                    <th style="padding:.5rem .6rem; text-align:right;">Part Robbing</th>
                    <th style="padding:.5rem .6rem; text-align:right;">Total Produksi</th>
                    <th style="padding:.5rem .6rem; text-align:right;">Cek Harian U/S</th>
                </tr>
            </thead>
            <tbody>
                @foreach(['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan'] as $pKey => $pLabel)
                    @php
                        $row = $spProd[$pKey] ?? ['from' => now()->toDateString(), 'to' => now()->toDateString(), 'incoming' => 0, 'incoming_qty' => 0, 'completed' => 0, 'completed_qty' => 0, 'robbing' => 0, 'robbing_qty' => 0, 'output' => 0, 'output_qty' => 0, 'daily_checks' => 0];
                        $isActiveRow = $spActivePeriodKey === $pKey;
                        $rangeLabel = $row['from'] === $row['to']
                            ? \Carbon\Carbon::parse($row['from'])->format('d M Y')
                            : \Carbon\Carbon::parse($row['from'])->format('d M').' - '.\Carbon\Carbon::parse($row['to'])->format('d M Y');
                    @endphp
                    <tr style="border-bottom:1px solid var(--cbm-card-border); {{ $isActiveRow ? 'background:rgba(91,127,255,.10); font-weight:700;' : '' }}">
                        <td style="padding:.55rem .6rem; color:{{ $isActiveRow ? 'var(--cbm-lavender-text)' : 'var(--cbm-text)' }};">
                            {{ $pLabel }}
                            @if($isActiveRow)
                                <span style="margin-left:.35rem; font-size:.6rem; font-weight:800; padding:.1rem .38rem; border-radius:999px; background:rgba(91,127,255,.22); color:var(--cbm-lavender-text);">Aktif</span>
                            @endif
                        </td>
                        <td style="padding:.55rem .6rem; color:var(--cbm-text-muted);">{{ $rangeLabel }}</td>
                        <td style="padding:.55rem .6rem; text-align:right; font-variant-numeric:tabular-nums;">{{ $spFmtQty((int) ($row['incoming'] ?? 0), (int) ($row['incoming_qty'] ?? 0)) }}</td>
                        <td style="padding:.55rem .6rem; text-align:right; font-variant-numeric:tabular-nums; color:#3A4EFB;">{{ $spFmtQty((int) ($row['completed'] ?? 0), (int) ($row['completed_qty'] ?? 0)) }}</td>
                        <td style="padding:.55rem .6rem; text-align:right; font-variant-numeric:tabular-nums; color:#33A4FA;">{{ $spFmtQty((int) ($row['robbing'] ?? 0), (int) ($row['robbing_qty'] ?? 0)) }}</td>
                        <td style="padding:.55rem .6rem; text-align:right; font-weight:800; font-variant-numeric:tabular-nums; color:var(--cbm-lavender-text);">{{ $spFmtQty((int) ($row['output'] ?? 0), (int) ($row['output_qty'] ?? 0)) }}</td>
                        <td style="padding:.55rem .6rem; text-align:right; font-variant-numeric:tabular-nums;">{{ number_format((int) ($row['daily_checks'] ?? 0)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

