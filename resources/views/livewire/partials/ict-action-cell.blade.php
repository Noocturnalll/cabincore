<td style="text-align:right; white-space:nowrap;">
    <div style="display:inline-flex; align-items:center; gap:0.35rem; justify-content:flex-end;">
        <button type="button"
                wire:click="editFinding({{ $finding->id }})"
                class="mod-action-btn"
                title="Update Finding Status">
            Update
        </button>
        <button type="button"
                wire:click="deleteFinding({{ $finding->id }})"
                wire:confirm="Are you sure you want to delete finding {{ $finding->no_finding }}?"
                style="padding:0.35rem 0.5rem; font-size:0.75rem; border-radius:6px; border:1px solid rgba(239,68,68,0.3); background:rgba(239,68,68,0.08); color:#ef4444; cursor:pointer;"
                title="Delete Finding">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
        </button>
    </div>
</td>
