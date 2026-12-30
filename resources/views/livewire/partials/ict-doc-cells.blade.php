{{-- Kolom DEFER, NO_DOC, STATUS DOC, CLOSED DATE, STA: selalu dari Daily Report --}}
@php
    $hasDocument = $finding->hasPeakDocument();
    $isDocClosed = strcasecmp((string) $finding->doc_status, 'closed') === 0;
@endphp
<td style="white-space:nowrap;">
    @if($hasDocument)
        <span style="font-weight:800;" @if($finding->defer) title="Defer: {{ $finding->defer }}" @endif>{{ $finding->doc_source }}</span>
    @elseif($finding->match_hint)
        <span style="font-size:.72rem; color:#f59e0b; font-weight:600;">Candidate: {{ $finding->match_hint }}</span>
    @else
        <span style="color:var(--cbm-text-muted);">-</span>
    @endif
</td>
<td style="white-space:nowrap;">
    @if($hasDocument)
        <div class="mod-aircraft-name" style="font-size:0.8rem;">{{ $finding->no_doc }}</div>
    @else
        <span style="color:var(--cbm-text-muted);">-</span>
    @endif
</td>
<td style="white-space:nowrap;">
    @if($hasDocument)
        <span style="font-size:0.68rem; font-weight:800; padding:0.15rem 0.45rem; border-radius:3px; background:{{ $isDocClosed ? 'rgba(16,185,129,0.18)' : 'rgba(245,158,11,0.18)' }}; color:{{ $isDocClosed ? '#10b981' : '#f59e0b' }};">
            {{ strtoupper($finding->doc_status ?: 'OPEN') }}
        </span>
    @else
        <span style="color:var(--cbm-text-muted);">-</span>
    @endif
</td>
<td style="white-space:nowrap;">{{ $hasDocument && $finding->closed_date_doc ? $finding->closed_date_doc->format('d M Y') : '-' }}</td>
<td style="white-space:nowrap;">{{ $hasDocument ? ($finding->closed_sta ?: '-') : '-' }}</td>
