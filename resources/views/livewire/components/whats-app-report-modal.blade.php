<div>
    @if($isOpen)
        <div class="cbm-modal-overlay" wire:click.self="close" style="z-index: 9999;">
            <div class="cbm-modal-panel" style="max-width: 64rem; width: 100%; max-height: 92dvh;">
                {{-- Header --}}
                <div class="cbm-modal-header">
                    <div style="display:flex;align-items:center;gap:.75rem;min-width:0;">
                        <div style="width:2.35rem;height:2.35rem;border-radius:0.75rem;background:rgba(37,211,102,.14);border:1px solid rgba(37,211,102,.32);display:flex;align-items:center;justify-content:center;color:#16a34a;flex-shrink:0;">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.25rem;height:1.25rem;">
                                <path fill-rule="evenodd" d="M1.5 4.5a3 3 0 013-3h1.372c.86 0 1.61.586 1.819 1.42l1.105 4.423a1.875 1.875 0 01-.694 1.955l-1.293.97c-.135.101-.164.249-.126.352a11.285 11.285 0 006.697 6.697c.103.038.251.009.352-.126l.97-1.293a1.875 1.875 0 011.955-.694l4.423 1.105c.834.209 1.42.959 1.42 1.82V19.5a3 3 0 01-3 3h-2.25C8.552 22.5 1.5 15.448 1.5 6.75V4.5z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div style="min-width:0;">
                            <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                                <div class="cbm-modal-title">{{ $reportTitle }}</div>
                                <span class="mod-badge-closed" style="text-transform:uppercase;">{{ $module }}</span>
                            </div>
                            <div class="cbm-modal-subtitle">
                                Periode: <strong style="color:var(--cbm-text);">{{ $startDate }} @if($endDate && $endDate !== $startDate) s/d {{ $endDate }} @endif</strong>
                                @if($station) &bull; Station: <strong style="color:var(--cbm-blue);">{{ $station }}</strong> @else &bull; <strong style="color:var(--cbm-blue);">Nasional</strong> @endif
                            </div>
                        </div>
                    </div>

                    <button type="button" class="cbm-modal-close" wire:click="close" aria-label="Close">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                    </button>
                </div>

                {{-- Status & QR Pair Bar --}}
                <div style="background:var(--cbm-bg-subtle);border-bottom:1px solid var(--cbm-divider);padding:.65rem 1.4rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.6rem;">
                    <div style="display:flex;align-items:center;gap:.6rem;font-size:.78rem;flex-wrap:wrap;">
                        @if($botReady)
                            <span class="mod-badge-closed">
                                <span class="mod-badge-dot"></span>
                                WhatsApp Gateway Terhubung
                            </span>
                        @else
                            <span class="mod-badge-progress">
                                <span class="mod-badge-dot"></span>
                                Gateway Belum Terhubung
                            </span>
                        @endif
                        <span style="color:var(--cbm-text-muted);">{{ $botMessage }}</span>
                    </div>

                    <div style="display:flex;align-items:center;gap:.45rem;">
                        @if(\App\Models\SyncSetting::canOverrideSheet())
                            <button type="button" wire:click="toggleQrSection" class="wf-btn wf-btn-xs">
                                {{ $showQrSection ? 'Tutup QR' : 'Scan QR Code' }}
                            </button>
                        @endif
                        <button type="button" wire:click="refreshBotStatus" class="wf-btn wf-btn-xs" style="color:var(--cbm-blue);">
                            Refresh Status
                        </button>
                    </div>
                </div>

                {{-- QR Code Section (Local SVG Data URI — never transmitted to external QR APIs) --}}
                @if($showQrSection && \App\Models\SyncSetting::canOverrideSheet())
                    <div @if(!$botReady) wire:poll.3000ms.visible="refreshBotStatus" @endif style="background:var(--cbm-bg-subtle);border-bottom:1px solid var(--cbm-divider);padding:1.15rem 1.4rem;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:1.5rem;">
                        <div style="background:#ffffff;padding:.75rem;border-radius:.85rem;border:1px solid var(--cbm-card-border);display:flex;align-items:center;justify-content:center;">
                            @if($botQrDataUri)
                                <img src="{{ $botQrDataUri }}" alt="WhatsApp QR Code" style="width:190px;height:190px;display:block;" />
                            @else
                                <div style="width:190px;height:190px;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#333;text-align:center;padding:1rem;">
                                    <div style="font-size:.84rem;font-weight:700;margin-bottom:.35rem;">
                                        {{ $botReady ? 'Terhubung' : 'Menunggu QR Code...' }}
                                    </div>
                                    <div style="font-size:.72rem;color:#666;">
                                        {{ $botReady ? 'Gateway siap digunakan.' : 'Pastikan service WhatsApp aktif.' }}
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div style="max-width:26rem;">
                            <h4 style="font-size:.92rem;font-weight:700;color:var(--cbm-text);margin:0 0 .35rem;">
                                Tautkan Perangkat WhatsApp
                            </h4>
                            <ol style="font-size:.76rem;color:var(--cbm-text-muted);margin:0 0 .9rem;padding-left:1.15rem;line-height:1.55;">
                                <li>Buka WhatsApp &rarr; <strong>Perangkat Tertaut (Linked Devices)</strong>.</li>
                                <li>Ketuk <strong>Tautkan Perangkat</strong> lalu arahkan kamera ke QR Code.</li>
                            </ol>

                            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                                <button type="button" wire:click="restartBotClient" class="wf-btn wf-btn-xs wf-btn-danger">
                                    Minta QR Baru
                                </button>
                                <button type="button" wire:click="refreshBotStatus" class="wf-btn wf-btn-xs wf-btn-success">
                                    Sudah Scan
                                </button>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Modal Body: Responsive 2 Columns (Preview & Dispatch) --}}
                <div class="cbm-modal-body" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 22rem), 1fr));gap:1.25rem;">
                    {{-- Column 1: Preview Pesan --}}
                    <div style="display:flex;flex-direction:column;gap:.6rem;min-width:0;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;">
                            <span style="font-size:.82rem;font-weight:700;color:var(--cbm-text);">Preview Format Laporan</span>
                            <div style="display:flex;gap:.4rem;" x-data="{ copied: false }">
                                <button
                                    type="button"
                                    @click="navigator.clipboard.writeText(document.getElementById('wa-report-text-area').value); copied = true; setTimeout(() => copied = false, 2000);"
                                    class="wf-btn wf-btn-xs"
                                    style="color:var(--cbm-blue);"
                                >
                                    <span x-text="copied ? 'Tersalin' : 'Salin Teks'">Salin Teks</span>
                                </button>
                                <a href="https://wa.me/?text={{ rawurlencode($reportText) }}" target="_blank" class="wf-btn wf-btn-xs wf-btn-success" style="text-decoration:none;">
                                    Buka WA Web &rarr;
                                </a>
                            </div>
                        </div>

                        <div style="background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);border-radius:.85rem;padding:.85rem;display:flex;flex-direction:column;flex:1;min-height:330px;">
                            <textarea id="wa-report-text-area" wire:model.live="reportText" style="width:100%;height:100%;min-height:310px;background:transparent;border:none;color:var(--cbm-text);font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:.8rem;line-height:1.55;resize:vertical;outline:none;white-space:pre-wrap;" spellcheck="false"></textarea>
                        </div>

                        @if(!empty($evidenceSamples))
                            <div style="font-size:.75rem;color:var(--cbm-text-muted);padding:.45rem .7rem;background:var(--cbm-bg-subtle);border-radius:.6rem;border:1px solid var(--cbm-card-border);">
                                <strong>{{ $evidenceCount }} foto eviden</strong> tercatat pada periode ini.
                            </div>
                        @endif
                    </div>

                    {{-- Column 2: Dispatch & Target Selection --}}
                    <div style="display:flex;flex-direction:column;gap:.85rem;min-width:0;">
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.45rem;">
                                <label class="cbm-form-label" style="margin-bottom:0;">Grup WhatsApp Tujuan</label>
                                <button type="button" wire:click="loadWhatsAppGroups" style="font-size:.72rem;font-weight:700;color:var(--cbm-blue);background:transparent;border:none;cursor:pointer;">
                                    Sync Grup
                                </button>
                            </div>

                            <div style="background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);border-radius:.85rem;padding:.7rem;max-height:220px;overflow-y:auto;display:flex;flex-direction:column;gap:.4rem;">
                                @if(count($waGroups) > 0)
                                    <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:.4rem;border-bottom:1px solid var(--cbm-divider);margin-bottom:.2rem;">
                                        <button type="button" wire:click="toggleSelectAllGroups" style="font-size:.72rem;font-weight:700;background:transparent;border:none;color:var(--cbm-blue);cursor:pointer;">
                                            {{ count($selectedWaGroups) === count($waGroups) ? 'Deselect All' : 'Select All (' . count($waGroups) . ')' }}
                                        </button>
                                        <span style="font-size:.72rem;color:var(--cbm-text-muted);">{{ count($selectedWaGroups) }} dipilih</span>
                                    </div>
                                    @foreach($waGroups as $g)
                                        <label style="display:flex;align-items:center;gap:.5rem;font-size:.78rem;color:var(--cbm-text);cursor:pointer;padding:.3rem .4rem;border-radius:.45rem;transition:background .15s ease;">
                                            <input type="checkbox" wire:model.live="selectedWaGroups" value="{{ $g['id'] }}" style="accent-color:var(--cbm-blue);" />
                                            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $g['name'] }}</span>
                                        </label>
                                    @endforeach
                                @else
                                    <div style="padding:1rem .5rem;text-align:center;color:var(--cbm-text-muted);font-size:.78rem;">
                                        Belum ada grup terdeteksi.<br />
                                        @if($botReady)
                                            Klik <strong>Sync Grup</strong> di atas.
                                        @else
                                            Hubungkan gateway melalui <strong>Scan QR Code</strong>.
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Manual Target Number --}}
                        <div>
                            <label class="cbm-form-label">Tambah Nomor / JID Manual</label>
                            <div style="display:flex;gap:.45rem;">
                                <input type="text" wire:model="manualWaTarget" placeholder="081234567890 atau JID grup" class="cbm-form-input" style="flex:1;" />
                                <button type="button" wire:click="addManualWaTarget" class="wf-btn">
                                    + Tambah
                                </button>
                            </div>
                        </div>

                        {{-- Alerts --}}
                        @if($sendSuccessMessage)
                            <div class="cbm-flash cbm-flash-success" style="margin-bottom:0;">
                                {{ $sendSuccessMessage }}
                            </div>
                        @endif

                        @if($sendErrorMessage)
                            <div class="cbm-flash cbm-flash-error" style="margin-bottom:0;">
                                {{ $sendErrorMessage }}
                            </div>
                        @endif

                        {{-- Submit Button --}}
                        <div style="margin-top:auto;padding-top:.75rem;">
                            <button type="button" wire:click="sendReportToSelectedGroups" wire:loading.attr="disabled" class="mod-btn-primary" style="width:100%;height:2.75rem;justify-content:center;">
                                <span wire:loading.remove wire:target="sendReportToSelectedGroups" style="display:inline-flex;align-items:center;gap:.45rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;">
                                        <path d="M3.105 2.289a.75.75 0 00-.826.95l1.414 4.925A1.5 1.5 0 004.75 9.25h6.5a.75.75 0 010 1.5h-6.5a1.5 1.5 0 00-1.057 1.086l-1.414 4.925a.75.75 0 00.826.95 28.896 28.896 0 0015.293-7.154.75.75 0 000-1.114A28.897 28.897 0 003.105 2.289z" />
                                    </svg>
                                    Kirim ke {{ count($selectedWaGroups) }} Grup WhatsApp
                                </span>
                                <span wire:loading wire:target="sendReportToSelectedGroups">
                                    <span class="cbm-spinner"></span> Mengirim...
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
