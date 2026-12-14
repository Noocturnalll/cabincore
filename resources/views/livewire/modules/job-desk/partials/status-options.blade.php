@php
    $isCompact = (bool) ($compact ?? false);
    $leaderStatus = (string) ($job['leader_status'] ?? '');
    $isEmptyStatus = (bool) ($job['is_status_empty'] ?? false);
@endphp
<div style="display:inline-flex;flex-direction:column;align-items:{{ $isCompact ? 'flex-end' : 'flex-start' }};gap:.28rem;">
    @if(! $isCompact)
        <div style="display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
            @if($leaderStatus === 'closed')
                <span class="badge badge-success" style="font-size:.66rem;">Closed</span>
            @elseif($leaderStatus === 'open')
                <span class="badge badge-warning" style="font-size:.66rem;">Open{{ $job['reason_code'] !== '' ? ' · '.$job['reason_code'] : '' }}</span>
            @else
                <span class="badge" style="font-size:.66rem;background:rgba(245,158,11,.16);color:#f59e0b;border:1px solid rgba(245,158,11,.45);">Belum Diisi</span>
            @endif
            @if(! empty($job['evidence_url']))
                <a href="{{ $job['evidence_url'] }}" target="_blank" rel="noopener noreferrer"
                    style="font-size:.7rem;font-weight:700;color:#10b981;text-decoration:none;">
                    Evidence ↗
                </a>
            @endif
        </div>
        @if($leaderStatus === 'open' && $job['reason_text'] !== '')
            <div style="font-size:.7rem;color:var(--cbm-text-muted);white-space:normal;max-width:210px;">
                Reason: {{ \Illuminate\Support\Str::limit($job['reason_text'], 70) }}
            </div>
        @endif
    @endif

    @if(! empty($canWrite))
        <div style="display:inline-flex;align-items:center;gap:.3rem;flex-wrap:wrap;">
            <button type="button"
                wire:click="openEvidenceModal('{{ $job['source_key'] }}', {{ $job['sort_id'] }})"
                class="{{ $leaderStatus === 'closed' ? 'mod-btn-primary' : 'mod-btn-outline' }}"
                style="padding:.25rem .6rem;font-size:.72rem;{{ $leaderStatus === 'closed' ? 'background:#10b981;border-color:#059669;color:#fff;' : '' }}">
                Closed
            </button>
            <button type="button"
                wire:click="openStatusOpenModal('{{ $job['source_key'] }}', {{ $job['sort_id'] }})"
                class="{{ $leaderStatus === 'open' ? 'mod-btn-primary' : 'mod-btn-outline' }}"
                style="padding:.25rem .6rem;font-size:.72rem;{{ $leaderStatus === 'open' ? 'background:#f59e0b;border-color:#d97706;color:#fff;' : ($isEmptyStatus ? 'border-color:rgba(245,158,11,.55);color:#f59e0b;' : '') }}">
                Open
            </button>
        </div>
    @endif
</div>
