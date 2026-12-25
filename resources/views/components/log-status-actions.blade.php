@props(['log', 'canDelete' => null])

@php
    $activeModKey = \App\Support\Security\ModuleAccessRegistry::moduleKeyForRoute(request()->route()?->getName());
    $allowDelete = $canDelete ?? (
        auth()->check()
        && ! \App\Services\Auth\RbacTierService::isViewOnly(auth()->user())
        && ($activeModKey === null || \App\Services\Auth\ModulePermissionService::canManage(auth()->user(), $activeModKey))
    );
    $docLabel = trim((string) ($log->wo_number ?? $log->dmi_number ?? $log->nsrdi_number ?? ('#'.$log->id)));
    $acLabel = trim((string) ($log->aircraft_registration ?? ''));
    $confirmDeleteText = 'Hapus '.$docLabel.($acLabel !== '' ? ' ('.$acLabel.')' : '').' dari database lokal CBM saja? Data di Google Spreadsheet R01 TIDAK akan terhapus.';
@endphp

@if(empty($log->dja_id))
    <div style="display:flex;justify-content:flex-end;gap:.5rem;flex-wrap:wrap;align-items:center;">
        <span class="cbm-badge cbm-badge-emerald" style="font-size:.7rem;padding:.2rem .55rem;">Closed</span>
        @if($allowDelete)
            <button type="button" wire:click="deleteLog({{ $log->id }})" wire:confirm="{{ $confirmDeleteText }}" wire:loading.attr="disabled"
                    class="mod-action-btn" style="color:#f87171;border-color:rgba(248,113,113,.4);"
                    title="Hapus dari database lokal saja (tidak mengubah Google Sheet R01)">
                Hapus
            </button>
        @endif
    </div>
@else
    {{-- Closed / Open actions for planned DJA tasks (see App\Livewire\Traits\ManagesLogStatus) --}}
    @php
        $isClosed = strtolower(trim((string) ($log->status ?? ''))) === 'closed';
        $codeVal = trim((string) ($log->hold_reason_category ?: ($log->code_open ?? '')));
        $remarkVal = trim((string) ($log->hold_remarks ?: ($log->reason_open ?? '')));
        $hasReason = $codeVal !== '' && ! in_array($codeVal, ['-', '--', '---'], true)
            && $remarkVal !== '' && ! in_array($remarkVal, ['-', '--', '---'], true);
    @endphp
    <div style="display:flex;justify-content:flex-end;gap:.5rem;flex-wrap:wrap;">
        @if($isClosed)
            <button type="button" wire:click="openStatusModal({{ $log->id }})" class="mod-action-btn" title="Buka kembali (wajib isi code reason dan remarks)">
                &#8634; Open
            </button>
        @else
            <button type="button" wire:click="markClosed({{ $log->id }})" wire:confirm="Tandai {{ $log->aircraft_registration }} sebagai Closed?" wire:loading.attr="disabled"
                    class="mod-action-btn" style="color:#10b981;border-color:rgba(16,185,129,.4);">
                &#10003; Closed
            </button>
            <button type="button" wire:click="openStatusModal({{ $log->id }})" class="mod-action-btn"
                    @unless($hasReason) style="color:#d97706;border-color:rgba(217,119,6,.45);" @endunless>
                {{ $hasReason ? 'Ubah alasan' : 'Isi alasan' }}
            </button>
        @endif
        @if($allowDelete)
            <button type="button" wire:click="deleteLog({{ $log->id }})" wire:confirm="{{ $confirmDeleteText }}" wire:loading.attr="disabled"
                    class="mod-action-btn" style="color:#f87171;border-color:rgba(248,113,113,.4);"
                    title="Hapus dari database lokal saja (tidak mengubah Google Sheet R01)">
                Hapus
            </button>
        @endif
    </div>
@endif
