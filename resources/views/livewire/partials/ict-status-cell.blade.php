<td style="white-space:nowrap;">
    @if(($finding->status ?? 'Open') === 'Closed')
        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#3DDC97;"></span>Closed</span>
    @else
        <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#FF6B6B;"></span>Open</span>
        @if(strcasecmp((string) $finding->source_status, 'NEED VERIFIED') === 0)
            <div style="font-size:.7rem; color:#FFB84D; font-weight:700; margin-top:0.2rem;">Need Verified</div>
        @endif
    @endif
</td>
