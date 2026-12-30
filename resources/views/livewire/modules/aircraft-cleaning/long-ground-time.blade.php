<div class="cbm-page-container">
    <div class="mod-header" style="margin-bottom: 1rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-green">AIEC Cleaning &bull; Terintegrasi LGT Operasional</span>
            <h1 class="mod-title" style="margin-top: .25rem;">LGT Cleaning</h1>
            <p class="mod-subtitle">Sumber data tunggal terhubung langsung ke tabel LGT Operasional sehingga tim AIEC dan CBM bekerja pada rencana pesawat yang sama.</p>
        </div>
        <div class="mod-actions">
            @if(\Illuminate\Support\Facades\Route::has('modules.lgt'))
                <a href="{{ route('modules.lgt') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;font-weight:700;">
                    Buka Modul LGT Lengkap &rarr;
                </a>
            @endif
        </div>
    </div>

    {{-- Summary KPI Cards --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.75rem;margin-bottom:1rem;">
        <div class="cbm-card" style="padding:.85rem 1rem;">
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--cbm-text-muted);">Total Plan LGT</div>
            <div style="font-size:1.45rem;font-weight:900;color:var(--cbm-text);margin-top:.15rem;">{{ number_format($counts['total']) }}</div>
        </div>
        <div class="cbm-card" style="padding:.85rem 1rem;">
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:#f59e0b;">AIEC Open</div>
            <div style="font-size:1.45rem;font-weight:900;color:#f59e0b;margin-top:.15rem;">{{ number_format($counts['open']) }}</div>
        </div>
        <div class="cbm-card" style="padding:.85rem 1rem;">
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:#10b981;">AIEC Closed</div>
            <div style="font-size:1.45rem;font-weight:900;color:#10b981;margin-top:.15rem;">{{ number_format($counts['closed']) }}</div>
        </div>
        <div class="cbm-card" style="padding:.85rem 1rem;">
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--cbm-text-muted);">AIEC Cancel</div>
            <div style="font-size:1.45rem;font-weight:900;color:var(--cbm-text-muted);margin-top:.15rem;">{{ number_format($counts['cancel']) }}</div>
        </div>
    </div>

    <div class="mod-card mod-card-accent-green">
        <div class="mod-toolbar" style="flex-wrap:wrap;gap:.6rem;">
            <div class="mod-filters" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;flex:1 1 auto;">
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari A/C Reg, STA, Action, MP..." class="cbm-input-control" style="min-width:210px;">
                <input type="date" wire:model.live="dateFilter" class="cbm-input-control" title="Filter Tanggal">
                @if(count($stationOptions) > 1)
                    <select wire:model.live="stationFilter" class="cbm-select-control">
                        <option value="">Semua STA</option>
                        @foreach($stationOptions as $sta)
                            <option value="{{ $sta }}">{{ $sta }}</option>
                        @endforeach
                    </select>
                @endif
                <select wire:model.live="statusFilter" class="cbm-select-control">
                    <option value="">Semua Status AIEC</option>
                    <option value="OPEN">OPEN</option>
                    <option value="CLOSED">CLOSED</option>
                    <option value="CANCEL">CANCEL</option>
                </select>
            </div>
            <div style="font-size:.78rem;color:var(--cbm-text-muted);">
                Menampilkan <strong>{{ $records->total() }}</strong> jadwal LGT
            </div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table mod-table-compact">
                <thead>
                    <tr>
                        <th>TANGGAL</th>
                        <th>STA</th>
                        <th>A/C REG</th>
                        <th>STA–STD</th>
                        <th>CBM STATUS</th>
                        <th>AIEC ACTION</th>
                        <th>AIEC MP</th>
                        <th>AIEC STATUS</th>
                        <th>REASON</th>
                        @if($canWrite)
                            <th style="text-align:right;">AKSI AIEC</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $rec)
                        @php
                            $aiecSt = strtoupper(trim((string) ($rec->aiec_status ?: 'OPEN')));
                            $cbmSt = strtoupper(trim((string) ($rec->cbm_status ?: 'OPEN')));
                        @endphp
                        <tr wire:key="aiec-lgt-{{ $rec->id }}">
                            <td style="white-space:nowrap;font-weight:700;">{{ $rec->work_date?->format('d M Y') ?? '-' }}</td>
                            <td style="white-space:nowrap;font-weight:800;">{{ strtoupper((string) $rec->station) }}</td>
                            <td style="white-space:nowrap;font-family:monospace;font-weight:800;color:var(--cbm-blue);">{{ $rec->aircraft_registration }}</td>
                            <td style="white-space:nowrap;font-family:monospace;font-size:.76rem;">{{ ($rec->sta_time ?: '-') }}–{{ ($rec->std_time ?: '-') }}</td>
                            <td style="white-space:nowrap;">
                                <span class="mod-badge-neutral">{{ $cbmSt }}</span>
                                @if($rec->cbm_action)
                                    <div style="font-size:.69rem;color:var(--cbm-text-muted);max-width:150px;overflow:hidden;text-overflow:ellipsis;">{{ $rec->cbm_action }}</div>
                                @endif
                            </td>
                            <td style="max-width:210px;white-space:normal;">{{ $rec->aiec_action ?: '-' }}</td>
                            <td style="white-space:nowrap;">{{ $rec->aiec_mp ?: '-' }}</td>
                            <td style="white-space:nowrap;">
                                @if($aiecSt === 'CLOSED')
                                    <span class="mod-badge-closed"><span class="mod-badge-dot"></span>CLOSED</span>
                                @elseif($aiecSt === 'CANCEL')
                                    <span class="mod-badge-inactive">CANCEL</span>
                                @else
                                    <span class="mod-badge-progress"><span class="mod-badge-dot"></span>OPEN</span>
                                @endif
                            </td>
                            <td style="max-width:160px;white-space:normal;font-size:.76rem;color:var(--cbm-text-muted);">{{ $rec->reason ?: '-' }}</td>
                            @if($canWrite)
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;gap:.3rem;align-items:center;justify-content:flex-end;">
                                        @if($aiecSt !== 'CLOSED')
                                            <button type="button" wire:click="setAiecStatus({{ $rec->id }}, 'CLOSED')" class="mod-btn-primary" style="padding:.24rem .58rem;font-size:.72rem;">
                                                Close AIEC
                                            </button>
                                        @else
                                            <button type="button" wire:click="setAiecStatus({{ $rec->id }}, 'OPEN')" class="mod-btn-outline" style="padding:.24rem .58rem;font-size:.72rem;">
                                                Reopen
                                            </button>
                                        @endif
                                        <button type="button" wire:click="openAiecEdit({{ $rec->id }})" class="mod-btn-outline" style="padding:.24rem .58rem;font-size:.72rem;">
                                            Edit
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canWrite ? 10 : 9 }}" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                Belum ada data LGT pada filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($records->hasPages())
            <div style="padding:.85rem 1.15rem;border-top:1px solid var(--cbm-divider);">
                {{ $records->links() }}
            </div>
        @endif
    </div>

    {{-- Edit AIEC LGT Modal --}}
    @if($isEditModalOpen)
        <div class="mod-modal-backdrop" wire:click.self="closeEditModal">
            <div class="mod-modal" style="max-width:520px;width:100%;">
                <div class="mod-modal-head">
                    <div>
                        <div class="mod-modal-title">Update AIEC LGT &mdash; {{ $editAircraft }}</div>
                        <div style="font-size:.76rem;color:var(--cbm-text-muted);">{{ $editStation }} &bull; {{ $editDate }}</div>
                    </div>
                    <button type="button" wire:click="closeEditModal" class="mod-modal-close">&times;</button>
                </div>
                <form wire:submit.prevent="saveAiecUpdate" style="padding:1rem 1.25rem;display:flex;flex-direction:column;gap:.85rem;">
                    <div>
                        <label class="cbm-form-label">AIEC Action</label>
                        <textarea wire:model="editAiecAction" rows="2" class="cbm-input-control" style="width:100%;" placeholder="Contoh: Deep Cleaning Interior / Vacuum / Lavatory"></textarea>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                        <div>
                            <label class="cbm-form-label">AIEC Manpower</label>
                            <input type="text" wire:model="editAiecMp" class="cbm-input-control" style="width:100%;" placeholder="Jumlah / nama MP">
                        </div>
                        <div>
                            <label class="cbm-form-label">AIEC Status</label>
                            <select wire:model="editAiecStatus" class="cbm-select-control" style="width:100%;">
                                @foreach($statuses as $st)
                                    <option value="{{ $st }}">{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="cbm-form-label">Reason / Catatan</label>
                        <input type="text" wire:model="editReason" class="cbm-input-control" style="width:100%;" placeholder="Alasan cancel / catatan tambahan">
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:.5rem;padding-top:.4rem;">
                        <button type="button" wire:click="closeEditModal" class="mod-btn-outline">Batal</button>
                        <button type="submit" class="mod-btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
