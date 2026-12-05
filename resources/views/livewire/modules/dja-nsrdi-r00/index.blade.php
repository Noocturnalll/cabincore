<div class="cbm-container" style="padding: 1.5rem 2rem;">
    {{-- Header Section --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.35rem;">
                <span class="badge" style="background: rgba(59, 130, 246, 0.15); color: var(--cbm-blue); border: 1px solid rgba(59, 130, 246, 0.3); font-size: 0.725rem; font-weight: 700; padding: 0.2rem 0.6rem; border-radius: 9999px;">
                    PRE-RELEASE PLANNING
                </span>
                <span class="badge" style="background: rgba(16, 185, 129, 0.15); color: var(--cbm-green); border: 1px solid rgba(16, 185, 129, 0.3); font-size: 0.725rem; font-weight: 700; padding: 0.2rem 0.6rem; border-radius: 9999px;">
                    TAB NSRDI ONLY
                </span>
            </div>
            <h1 style="font-size: 1.625rem; font-weight: 800; color: var(--cbm-text); margin: 0; letter-spacing: -0.02em;">
                DJA NSRDI R00
            </h1>
            <p style="color: var(--cbm-text-muted); font-size: 0.875rem; margin-top: 0.25rem;">
                Cek kesiapan part NSRDI dari GSS sebelum rilis DJA R01.
            </p>
        </div>

        {{-- Top Sync Controls --}}
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.5rem; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); padding: 0.35rem 0.75rem; border-radius: 0.5rem;">
                <label style="font-size: 0.75rem; font-weight: 600; color: var(--cbm-text-muted); text-transform: uppercase;">Tgl Plan:</label>
                <input type="date" wire:model.live="planDate" class="cbm-input" style="padding: 0.25rem 0.5rem; font-size: 0.8125rem; background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border); color: var(--cbm-text); border-radius: 0.375rem;">
            </div>

            <button type="button" wire:click="syncFromGss" wire:loading.attr="disabled" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem; background: linear-gradient(135deg, #2563eb, #1d4ed8); color: white; padding: 0.5rem 1rem; font-weight: 600; font-size: 0.875rem; border-radius: 0.5rem; border: none; cursor: pointer; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);">
                <svg wire:loading.remove wire:target="syncFromGss" xmlns="http://www.w3.org/2000/svg" style="width: 1.1rem; height: 1.1rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <svg wire:loading wire:target="syncFromGss" class="animate-spin" style="width: 1.1rem; height: 1.1rem;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Sync Sheet NSRDI</span>
            </button>
        </div>
    </div>

    {{-- GSS Configuration Bar --}}
    <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; padding: 0.85rem 1.25rem; margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 0.75rem; flex: 1; min-width: 280px;">
            <svg xmlns="http://www.w3.org/2000/svg" style="width: 1.25rem; height: 1.25rem; color: #10b981; flex-shrink: 0;" viewBox="0 0 24 24" fill="currentColor">
                <path d="M19.5 21a3 3 0 003-3v-4.5a3 3 0 00-3-3h-1.5V9a3 3 0 00-3-3h-3a3 3 0 00-3 3v1.5H7.5A3 3 0 004.5 13.5V18a3 3 0 003 3h12zM6 13.5A1.5 1.5 0 017.5 12h1.5v4.5H7.5A1.5 1.5 0 016 15v-1.5zm4.5-4.5A1.5 1.5 0 0112 7.5h3A1.5 1.5 0 0116.5 9v1.5H10.5V9zM10.5 12h3v4.5h-3V12zm4.5 0h1.5a1.5 1.5 0 011.5 1.5V15a1.5 1.5 0 01-1.5 1.5H15V12z" />
            </svg>
            <div style="width: 100%;">
                <label style="font-size: 0.75rem; font-weight: 600; color: var(--cbm-text-muted); display: block; margin-bottom: 0.2rem;">
                    Link / ID Dokumen Google Spreadsheet (Hanya membaca tab NSRDI / DJA NSRDI):
                </label>
                <input type="text" wire:model.defer="sheetUrl" placeholder="https://docs.google.com/spreadsheets/d/1BxiMVs0X... atau ID Dokumen" class="cbm-input" style="width: 100%; padding: 0.4rem 0.75rem; font-size: 0.8125rem; background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border); color: var(--cbm-text); border-radius: 0.375rem;">
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 1.25rem; font-size: 0.8125rem; color: var(--cbm-text-muted);">
            <label style="display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer; font-weight: 500;">
                <input type="checkbox" wire:model.live="autoWriteBackToGss" style="accent-color: #2563eb; width: 1rem; height: 1rem; border-radius: 0.25rem;">
                <span style="color: var(--cbm-text);">Auto Tulis Balik ke GSS</span>
            </label>
            @if($lastSync)
            <div style="border-left: 1px solid var(--cbm-card-border); padding-left: 1rem;">
                Sync Terakhir: <strong style="color: var(--cbm-text);">{{ $lastSync->last_synced_at ? $lastSync->last_synced_at->translatedFormat('d M Y H:i') : '-' }}</strong>
            </div>
            @endif
        </div>
    </div>

    {{-- 5 Summary Stat Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        {{-- 1. Total Candidates --}}
        <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; padding: 1rem 1.25rem;">
            <div style="font-size: 0.75rem; font-weight: 700; color: var(--cbm-text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Total Task R00</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem;">{{ number_format($totalCount) }}</div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">Kandidat pengerjaan hari ini</div>
        </div>

        {{-- 2. Ready (OK) --}}
        <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 1.125rem; padding: 1rem 1.25rem; box-shadow: var(--cbm-card-shadow);">
            <div style="font-size: 0.75rem; font-weight: 700; color: #10b981; text-transform: uppercase; letter-spacing: 0.05em;">Part Ready (OK)</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #10b981; margin-top: 0.25rem;">{{ number_format($okCount) }}</div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">Siap masuk ke DJA R01</div>
        </div>

        {{-- 3. Not Ready (NOT OK) --}}
        <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 1.125rem; padding: 1rem 1.25rem; box-shadow: var(--cbm-card-shadow);">
            <div style="font-size: 0.75rem; font-weight: 700; color: #ef4444; text-transform: uppercase; letter-spacing: 0.05em;">Part Not Ready (NOT OK)</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #ef4444; margin-top: 0.25rem;">{{ number_format($notOkCount) }}</div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">Ditahan / menunggu material</div>
        </div>

        {{-- 4. Pending Review --}}
        <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 1.125rem; padding: 1rem 1.25rem; box-shadow: var(--cbm-card-shadow);">
            <div style="font-size: 0.75rem; font-weight: 700; color: #f59e0b; text-transform: uppercase; letter-spacing: 0.05em;">Pending Review</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #f59e0b; margin-top: 0.25rem;">{{ number_format($pendingCount) }}</div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">Belum diputuskan statusnya</div>
        </div>

        {{-- 5. Match Daily Report (Green Indicator) --}}
        <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 1.125rem; padding: 1rem 1.25rem; box-shadow: var(--cbm-card-shadow);">
            <div style="font-size: 0.75rem; font-weight: 700; color: #22c55e; text-transform: uppercase; letter-spacing: 0.05em;">Sudah Closed Lapangan</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #22c55e; margin-top: 0.25rem;">{{ number_format($matchedCount) }}</div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">Tercatat Closed di Daily Report</div>
        </div>
    </div>

    {{-- Filter & Search Toolbar --}}
    <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; padding: 0.85rem 1.25rem; margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
            {{-- AOC Filter --}}
            <select wire:model.live="filterAoc" class="cbm-input" style="padding: 0.4rem 0.75rem; font-size: 0.8125rem; background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border); color: var(--cbm-text); border-radius: 0.375rem;">
                <option value="">All AOC</option>
                @foreach($coreAocs as $code => $name)
                <option value="{{ $code }}">{{ $code }} - {{ $name }}</option>
                @endforeach
            </select>

            {{-- Station Filter --}}
            <select wire:model.live="filterStation" class="cbm-input" style="padding: 0.4rem 0.75rem; font-size: 0.8125rem; background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border); color: var(--cbm-text); border-radius: 0.375rem;">
                <option value="">All Stations</option>
                @foreach($stations as $stn)
                <option value="{{ $stn->station_code }}">{{ $stn->station_code }} ({{ $stn->korhub ?: \App\Livewire\Modules\Painting\DailyReport::resolveOperationalKorhub($stn->station_code) }})</option>
                @endforeach
            </select>

            {{-- Status Filter --}}
            <select wire:model.live="filterStatus" class="cbm-input" style="padding: 0.4rem 0.75rem; font-size: 0.8125rem; background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border); color: var(--cbm-text); border-radius: 0.375rem;">
                <option value="">All Readiness</option>
                <option value="OK">OK (Part Ready)</option>
                <option value="NOT OK">NOT OK (Part No Ready)</option>
                <option value="PENDING">Pending Review</option>
            </select>

            {{-- Daily Report Match Filter --}}
            <select wire:model.live="filterMatch" class="cbm-input" style="padding: 0.4rem 0.75rem; font-size: 0.8125rem; background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border); color: var(--cbm-text); border-radius: 0.375rem;">
                <option value="">All Status Lapangan</option>
                <option value="matched">Match Daily Report (Closed)</option>
                <option value="unmatched">Belum Ada di Daily Report</option>
            </select>
        </div>

        {{-- Search Input --}}
        <div style="min-width: 260px;">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari No NSRDI, Reg, Part..." class="cbm-input" style="width: 100%; padding: 0.4rem 0.75rem; font-size: 0.8125rem; background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border); color: var(--cbm-text); border-radius: 0.375rem;">
        </div>
    </div>

    {{-- Interactive Table --}}
    <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
        <div style="overflow-x: auto;">
            <table class="cbm-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8125rem;">
                <thead>
                    <tr style="background: rgba(255,255,255,0.03); border-bottom: 2px solid var(--cbm-card-border);">
                        <th style="padding: 0.85rem 1rem; color: var(--cbm-text-muted); font-size: 0.75rem; font-weight: 700; width: 40px;">NO</th>
                        <th style="padding: 0.85rem 1rem; color: var(--cbm-text-muted); font-size: 0.75rem; font-weight: 700;">STA</th>
                        <th style="padding: 0.85rem 1rem; color: var(--cbm-text-muted); font-size: 0.75rem; font-weight: 700;">AOC</th>
                        <th style="padding: 0.85rem 1rem; color: var(--cbm-text-muted); font-size: 0.75rem; font-weight: 700;">A/C REG</th>
                        <th style="padding: 0.85rem 1rem; color: var(--cbm-text-muted); font-size: 0.75rem; font-weight: 700;">NO NSRDI</th>
                        <th style="padding: 0.85rem 1rem; color: var(--cbm-text-muted); font-size: 0.75rem; font-weight: 700; min-width: 220px;">FINDING / DEFECT</th>
                        <th style="padding: 0.85rem 1rem; color: var(--cbm-text-muted); font-size: 0.75rem; font-weight: 700; min-width: 180px;">PART NUMBER &amp; DESC</th>
                        <th style="padding: 0.85rem 1rem; color: var(--cbm-text-muted); font-size: 0.75rem; font-weight: 700; text-align: center; min-width: 160px;">READINESS (GSS)</th>
                        <th style="padding: 0.85rem 1rem; color: var(--cbm-text-muted); font-size: 0.75rem; font-weight: 700; min-width: 180px;">REMARKS (GSS)</th>
                        <th style="padding: 0.85rem 1rem; color: var(--cbm-text-muted); font-size: 0.75rem; font-weight: 700; min-width: 180px;">DAILY REPORT STATUS</th>
                        <th style="padding: 0.85rem 1rem; color: var(--cbm-text-muted); font-size: 0.75rem; font-weight: 700; text-align: right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $idx => $row)
                    @php
                        $isOk = $row->readiness_status === 'OK';
                        $isNotOk = $row->readiness_status === 'NOT OK';
                        $isPending = !$isOk && !$isNotOk;
                    @endphp
                    <tr style="border-bottom: 1px solid var(--cbm-card-border); transition: background 0.15s ease;" onmouseover="this.style.background='rgba(255,255,255,0.02)'" onmouseout="this.style.background='transparent'">
                        <td style="padding: 0.85rem 1rem; color: var(--cbm-text-muted);">
                            {{ $logs->firstItem() + $idx }}
                        </td>
                        <td style="padding: 0.85rem 1rem; font-weight: 700; color: var(--cbm-blue);">
                            {{ $row->plan_station ?: '-' }}
                        </td>
                        <td style="padding: 0.85rem 1rem;">
                            @php
                                $aocClass = match($row->aoc) {
                                    'JT' => 'mod-badge-danger',
                                    'ID' => 'mod-badge-lavender',
                                    'IU' => 'mod-badge-warning',
                                    'IW' => 'mod-badge-info',
                                    default => 'mod-badge-neutral',
                                };
                            @endphp
                            <span class="{{ $aocClass }}">
                                {{ $row->aoc ?: '-' }}
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1rem; font-weight: 700; color: var(--cbm-text); white-space: nowrap;">
                            {{ $row->aircraft_registration }}
                        </td>
                        <td style="padding: 0.85rem 1rem; font-family: monospace; font-size: 0.8125rem; color: var(--cbm-text); font-weight: 600;">
                            {{ $row->nsrdi_number }}
                        </td>
                        <td style="padding: 0.85rem 1rem; color: var(--cbm-text-sub); line-height: 1.4;">
                            <div style="font-weight: 500; color: var(--cbm-text);">{{ $row->description ?: '-' }}</div>
                            <div style="font-size: 0.725rem; color: var(--cbm-text-muted); margin-top: 0.2rem;">
                                @if($row->due_date) Due: {{ $row->due_date->format('d/m/Y') }} @endif
                                @if($row->category) • {{ $row->category }} @endif
                            </div>
                        </td>
                        <td style="padding: 0.85rem 1rem; line-height: 1.35;">
                            @if($row->part_number)
                            <div style="font-family: monospace; font-weight: 700; color: var(--cbm-text);">{{ $row->part_number }}</div>
                            <div style="font-size: 0.725rem; color: var(--cbm-text-muted);">{{ $row->part_description ?: '-' }}</div>
                            @else
                            <span style="color: var(--cbm-text-muted); font-size: 0.75rem;">- (No Part Req)</span>
                            @endif
                        </td>

                        {{-- Status Kesiapan (Quick Toggle OK / NOT OK) --}}
                        <td style="padding: 0.85rem 1rem; text-align: center; white-space: nowrap;">
                            <div style="display: inline-flex; border-radius: 0.5rem; overflow: hidden; border: 1px solid var(--cbm-card-border);">
                                <button type="button" wire:click="markOk({{ $row->id }})" title="Set OK (Part Ready)" style="padding: 0.32rem 0.65rem; font-size: 0.74rem; font-weight: 700; border: none; cursor: pointer; transition: all 0.15s ease; {{ $isOk ? 'background: #10b981; color: white;' : 'background: var(--cbm-input-bg); color: var(--cbm-text-muted);' }}">
                                    OK
                                </button>
                                <button type="button" wire:click="openNotOkModal({{ $row->id }})" title="Set NOT OK (No Spare)" style="padding: 0.32rem 0.65rem; font-size: 0.74rem; font-weight: 700; border: none; cursor: pointer; transition: all 0.15s ease; {{ $isNotOk ? 'background: #ef4444; color: white;' : 'background: var(--cbm-input-bg); color: var(--cbm-text-muted);' }}">
                                    NOT OK
                                </button>
                            </div>
                            @if($isPending)
                            <div style="font-size: 0.675rem; color: #f59e0b; margin-top: 0.25rem; font-weight: 600;">Belum Review</div>
                            @endif
                        </td>

                        {{-- User Remark (Written to GSS) --}}
                        <td style="padding: 0.85rem 1rem;">
                            <div wire:click="openEditModal({{ $row->id }})" style="cursor: pointer; padding: 0.25rem 0.5rem; border-radius: 0.375rem; background: rgba(255,255,255,0.02); border: 1px dashed var(--cbm-card-border); font-size: 0.775rem; min-height: 24px;" title="Klik untuk edit catatan">
                                @if($row->readiness_remarks)
                                    <span style="color: {{ $isNotOk ? '#fca5a5' : ($isOk ? '#a7f3d0' : 'var(--cbm-text)') }}; font-weight: 500;">
                                        {{ $row->readiness_remarks }}
                                    </span>
                                @else
                                    <span style="color: var(--cbm-text-muted); font-style: italic;">+ Tambah catatan...</span>
                                @endif
                            </div>
                        </td>

                        {{-- Status Daily Report (Internal Only - Green Badge) --}}
                        <td style="padding: 0.85rem 1rem;">
                            @if($row->is_matched_daily_report)
                            <div style="display: inline-flex; flex-direction: column; background: rgba(34, 197, 94, 0.12); border: 1px solid rgba(34, 197, 94, 0.35); padding: 0.35rem 0.65rem; border-radius: 0.375rem;">
                                <div style="display: flex; align-items: center; gap: 0.35rem; color: #22c55e; font-weight: 700; font-size: 0.75rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" style="width: 0.875rem; height: 0.875rem;" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                    </svg>
                                    <span>Sudah Closed di DR</span>
                                </div>
                                @if($row->daily_report_closed_date)
                                <div style="font-size: 0.675rem; color: #86efac; margin-top: 0.1rem;">
                                    Tgl: {{ $row->daily_report_closed_date->format('d/m/Y') }}
                                </div>
                                @endif
                            </div>
                            @else
                            {{-- Dibiarkan kosong sesuai request user --}}
                            <span style="color: var(--cbm-text-muted); font-size: 0.75rem;">-</span>
                            @endif
                        </td>

                        {{-- Action Button --}}
                        <td style="padding: 0.85rem 1rem; text-align: right; white-space: nowrap;">
                            <button type="button" wire:click="openEditModal({{ $row->id }})" class="btn" style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border); color: var(--cbm-text); padding: 0.3rem 0.6rem; border-radius: 0.375rem; font-size: 0.75rem; cursor: pointer; font-weight: 600;">
                                Edit Detail
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="11" style="text-align: center; padding: 3rem 1rem; color: var(--cbm-text-muted);">
                            <div style="font-size: 1rem; font-weight: 600; color: var(--cbm-text);">Tidak ada data NSRDI R00</div>
                            <div style="font-size: 0.8125rem; margin-top: 0.25rem;">
                                Silakan pastikan link spreadsheet benar dan klik tombol <strong>Sync Sheet NSRDI</strong> di atas.
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($logs->hasPages())
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--cbm-card-border); display: flex; justify-content: space-between; align-items: center;">
            <div style="font-size: 0.8125rem; color: var(--cbm-text-muted);">
                Menampilkan {{ $logs->firstItem() }} - {{ $logs->lastItem() }} dari total {{ $logs->total() }} task
            </div>
            <div>
                {{ $logs->links() }}
            </div>
        </div>
        @endif
    </div>

    {{-- Remark & Decision Modal --}}
    @if($isRemarkModalOpen)
    <div style="position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(4px); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 1rem;">
        <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; width: 100%; max-width: 480px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5); overflow: hidden;" wire:click.outside="closeRemarkModal">
            <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--cbm-card-border); display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 1.125rem; font-weight: 700; color: var(--cbm-text); margin: 0;">
                    NSRDI Readiness Decision
                </h3>
                <button type="button" wire:click="closeRemarkModal" style="background: none; border: none; color: var(--cbm-text-muted); cursor: pointer; font-size: 1.25rem;">&times;</button>
            </div>

            <div style="padding: 1.5rem;">
                <div style="margin-bottom: 1.25rem;">
                    <label style="display: block; font-size: 0.8125rem; font-weight: 600; color: var(--cbm-text); margin-bottom: 0.5rem;">
                        Pilih Status Kesiapan (Akan ditulis ke GSS):
                    </label>
                    <div class="cbm-grid-2">
                        <button type="button" wire:click="$set('editStatus', 'OK')" style="padding: 0.65rem 1rem; border-radius: 0.65rem; font-size: 0.84rem; font-weight: 700; cursor: pointer; border: 1.5px solid {{ $editStatus === 'OK' ? '#10b981' : 'var(--cbm-card-border)' }}; background: {{ $editStatus === 'OK' ? 'rgba(16, 185, 129, 0.14)' : 'var(--cbm-input-bg)' }}; color: {{ $editStatus === 'OK' ? '#10b981' : 'var(--cbm-text-muted)' }};">
                            OK &mdash; Part Ready
                        </button>
                        <button type="button" wire:click="$set('editStatus', 'NOT OK')" style="padding: 0.65rem 1rem; border-radius: 0.65rem; font-size: 0.84rem; font-weight: 700; cursor: pointer; border: 1.5px solid {{ $editStatus === 'NOT OK' ? '#ef4444' : 'var(--cbm-card-border)' }}; background: {{ $editStatus === 'NOT OK' ? 'rgba(239, 68, 68, 0.14)' : 'var(--cbm-input-bg)' }}; color: {{ $editStatus === 'NOT OK' ? '#ef4444' : 'var(--cbm-text-muted)' }};">
                            NOT OK &mdash; No Spare
                        </button>
                    </div>
                </div>

                <div style="margin-bottom: 1.25rem;">
                    <label style="display: block; font-size: 0.8125rem; font-weight: 600; color: var(--cbm-text); margin-bottom: 0.5rem;">
                        Catatan / Remark Kesiapan:
                    </label>
                    <textarea wire:model.defer="editRemarks" rows="3" placeholder="Contoh: Part no ready di SUB / Menunggu PO / Ready di CGK Store..." class="cbm-input" style="width: 100%; padding: 0.6rem 0.75rem; font-size: 0.8125rem; background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border); color: var(--cbm-text); border-radius: 0.375rem; resize: vertical;"></textarea>
                    <div style="font-size: 0.725rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                        *Catatan ini akan ditulis kembali ke baris dokumen di Google Spreadsheet.
                    </div>
                </div>
            </div>

            <div style="padding: 1rem 1.5rem; background: var(--cbm-input-bg); border-top: 1px solid var(--cbm-card-border); display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" wire:click="closeRemarkModal" class="btn" style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border); color: var(--cbm-text); padding: 0.5rem 1rem; font-size: 0.8125rem; border-radius: 0.375rem; cursor: pointer;">
                    Batal
                </button>
                <button type="button" wire:click="saveRemarkModal" wire:loading.attr="disabled" class="btn btn-primary" style="background: #2563eb; color: white; border: none; padding: 0.5rem 1.25rem; font-size: 0.8125rem; font-weight: 600; border-radius: 0.375rem; cursor: pointer;">
                    <span wire:loading.remove wire:target="saveRemarkModal">Simpan &amp; Update GSS</span>
                    <span wire:loading wire:target="saveRemarkModal">Menyimpan...</span>
                </button>
            </div>
        </div>
    </div>
    @endif
</div>

