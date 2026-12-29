<div class="cbm-page-container rp-hub">
    <style>
        .rp-hub .mod-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .rp-hub .rp-header-toolbar {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            flex-wrap: wrap;
            padding: 0.45rem 0.6rem 0.45rem 0.9rem;
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: 0.85rem;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            max-width: 100%;
        }
        .rp-hub .cbm-input,
        .rp-hub .cbm-select-control {
            appearance: none;
            -webkit-appearance: none;
            background-color: var(--cbm-input-bg, var(--cbm-card-bg));
            color: var(--cbm-text);
            border: 1px solid var(--cbm-input-border, rgba(148, 163, 184, 0.38));
            border-radius: 0.65rem;
            padding: 0.52rem 0.8rem;
            font-size: 0.83rem;
            font-weight: 600;
            line-height: 1.35;
            min-height: 2.55rem;
            transition: border-color 0.16s ease, box-shadow 0.16s ease, background-color 0.16s ease;
            box-sizing: border-box;
        }
        .rp-hub .cbm-select-control {
            padding-right: 2.1rem;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%2364748b' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.75' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
            background-position: right 0.6rem center;
            background-repeat: no-repeat;
            background-size: 1.15rem 1.15rem;
        }
        .rp-hub textarea.cbm-input {
            min-height: 5.4rem;
            padding: 0.68rem 0.85rem;
            line-height: 1.5;
            font-weight: 500;
            resize: vertical;
        }
        .rp-hub .cbm-input::placeholder {
            color: var(--cbm-text-muted);
            opacity: 0.65;
            font-weight: 500;
        }
        .rp-hub .cbm-input:hover,
        .rp-hub .cbm-select-control:hover {
            border-color: rgba(53, 91, 245, 0.45);
        }
        .rp-hub .cbm-input:focus,
        .rp-hub .cbm-select-control:focus {
            outline: none;
            border-color: var(--cbm-blue, #3A4EFB);
            box-shadow: 0 0 0 3px rgba(53, 91, 245, 0.14);
        }
        .rp-hub input[type="file"].cbm-input {
            padding: 0.32rem 0.55rem;
            font-size: 0.79rem;
            cursor: pointer;
        }
        .rp-hub input[type="file"].cbm-input::file-selector-button {
            margin-right: 0.65rem;
            padding: 0.35rem 0.75rem;
            border-radius: 0.45rem;
            border: 1px solid rgba(53, 91, 245, 0.28);
            background: rgba(53, 91, 245, 0.1);
            color: var(--cbm-blue, #3A4EFB);
            font-weight: 700;
            font-size: 0.76rem;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .rp-hub input[type="file"].cbm-input::file-selector-button:hover {
            background: rgba(53, 91, 245, 0.18);
        }
        .rp-hub .cbm-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            padding: 0.85rem 1.25rem;
            border-bottom: 1px solid var(--cbm-card-border);
            background: var(--cbm-bg-subtle);
        }
        .rp-hub .rp-form-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem 1.15rem;
        }
        @media (min-width: 640px) {
            .rp-hub .rp-form-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .rp-hub .rp-form-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
            .rp-hub .rp-span-2-lg {
                grid-column: span 2 / span 2;
            }
        }
        .rp-hub .rp-textarea-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1rem 1.15rem;
            margin-top: 1.05rem;
        }
        .rp-hub .rp-field-label {
            display: block;
            font-size: 0.74rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--cbm-text-muted);
            margin-bottom: 0.38rem;
        }
    </style>
    @php
        $dailyReportLink = match ($activeDivision) {
            'painting' => Route::has('modules.painting.daily-report') ? route('modules.painting.daily-report') : route('modules.daily-report'),
            'aiec' => Route::has('modules.cleaning.daily-report') ? route('modules.cleaning.daily-report') : route('modules.daily-report'),
            default => route('modules.daily-report'),
        };
        $dailyReportLabel = match ($activeDivision) {
            'painting' => 'Buka Daily Report Painting',
            'aiec' => 'Buka Daily Report AIEC',
            default => 'Buka Daily Report CBM',
        };
        $accentClass = match ($activeDivision) {
            'painting' => 'mod-card-accent-purple',
            'aiec' => 'mod-card-accent-green',
            default => 'mod-card-accent-blue',
        };
    @endphp

    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block" style="min-width: 260px; flex: 1;">
            <div class="mod-title-accent mod-title-accent-blue">Satu Pintu Pelaporan Harian</div>
            <div class="mod-title">Reporting Hub</div>
            <div class="mod-subtitle">Input dan import laporan harian terpusat untuk CBM, Painting, dan AIEC lengkap dengan status STA per divisi.</div>
        </div>
        <div class="rp-header-toolbar">
            <label style="display:inline-flex;align-items:center;gap:.5rem;font-size:.78rem;font-weight:800;color:var(--cbm-text-muted);white-space:nowrap;">
                <span>Tanggal Laporan:</span>
                <input type="date" wire:model.live="reportDate" class="cbm-input" style="min-height:2.25rem;padding:.35rem .65rem;font-size:.82rem;width:auto;" />
            </label>
            <a href="{{ $dailyReportLink }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;border-radius:.6rem;padding:.45rem .85rem;font-size:.8rem;font-weight:700;white-space:nowrap;">
                {{ $dailyReportLabel }} &rarr;
            </a>
        </div>
    </div>

    {{-- Division Main Tabs (CBM | Painting | AIEC) --}}
    <div class="ch-tabs" role="tablist" aria-label="Pilih Divisi Reporting" style="margin-bottom:1.15rem;">
        @foreach(['cbm' => 'CBM · Cabin Maintenance', 'painting' => 'Painting · Aircraft Painting', 'aiec' => 'AIEC · Aircraft Cleaning'] as $divKey => $divLabel)
            @php
                $sum = $divisionSummaries[$divKey] ?? ['reported' => 0, 'total' => 0, 'missing' => 0];
                $allReported = $sum['total'] > 0 && $sum['missing'] === 0;
            @endphp
            <button
                type="button"
                role="tab"
                aria-selected="{{ $activeDivision === $divKey ? 'true' : 'false' }}"
                wire:click="setDivision('{{ $divKey }}')"
                class="ch-tab {{ $activeDivision === $divKey ? 'on' : '' }}"
                style="display:inline-flex;align-items:center;gap:.5rem;"
            >
                <span>{{ $divLabel }}</span>
                <span style="font-size:.7rem;font-weight:800;padding:.12rem .45rem;border-radius:999px;{{ $allReported ? 'background:rgba(16,185,129,0.18);color:#3A4EFB;border:1px solid rgba(16,185,129,0.35);' : 'background:rgba(239,68,68,0.15);color:#f87171;border:1px solid rgba(239,68,68,0.32);' }}">
                    {{ $sum['reported'] }}/{{ $sum['total'] }} STA
                </span>
            </button>
        @endforeach
    </div>

    @if($successMessage !== '')
        <div class="cbm-flash cbm-flash-success" style="margin-bottom:1rem;">
            {{ $successMessage }}
        </div>
    @endif

    @if($errorMessage !== '')
        <div class="cbm-flash cbm-flash-error" style="margin-bottom:1rem;">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- STA Status Checklist Panel (Only STA with active MP for this division) --}}
    <div class="mod-card {{ $accentClass }}" style="margin-bottom:1.25rem;padding:1.15rem 1.25rem;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;margin-bottom:.9rem;">
            <div>
                <div style="font-weight:800;font-size:.95rem;color:var(--cbm-text);display:flex;align-items:center;gap:.5rem;">
                    <span>Status Laporan STA &mdash; {{ strtoupper($activeDivision) }}</span>
                    <span style="font-size:.74rem;font-weight:700;color:var(--cbm-text-muted);">({{ $divisionStatus['date'] }})</span>
                </div>
                <div style="font-size:.76rem;color:var(--cbm-text-muted);margin-top:.15rem;">
                    Menampilkan <strong>{{ $divisionStatus['total_stations'] }} STA</strong> aktif sesuai pengaturan Master STA untuk divisi {{ strtoupper($activeDivision) }}. Klik STA untuk mengisi form secara langsung.
                </div>
            </div>

            <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                <button type="button" wire:click="setStationStatusFilter('all')" class="mod-btn-outline" style="padding:.3rem .65rem;font-size:.74rem;{{ $stationStatusFilter === 'all' ? 'border-color:var(--cbm-blue);color:var(--cbm-blue);' : '' }}">
                    Semua ({{ $divisionStatus['total_stations'] }})
                </button>
                <button type="button" wire:click="setStationStatusFilter('reported')" class="mod-btn-outline" style="padding:.3rem .65rem;font-size:.74rem;display:inline-flex;align-items:center;gap:.35rem;{{ $stationStatusFilter === 'reported' ? 'border-color:#3A4EFB;color:#3A4EFB;background:rgba(16,185,129,0.1);' : '' }}">
                    <span style="width:.55rem;height:.55rem;border-radius:999px;background:#3A4EFB;display:inline-block;"></span>
                    Sudah Masuk ({{ $divisionStatus['reported_count'] }})
                </button>
                <button type="button" wire:click="setStationStatusFilter('missing')" class="mod-btn-outline" style="padding:.3rem .65rem;font-size:.74rem;display:inline-flex;align-items:center;gap:.35rem;{{ $stationStatusFilter === 'missing' ? 'border-color:#252943;color:#f87171;background:rgba(239,68,68,0.1);' : '' }}">
                    <span style="width:.55rem;height:.55rem;border-radius:999px;background:#252943;display:inline-block;"></span>
                    Belum Masuk ({{ $divisionStatus['missing_count'] }})
                </button>
            </div>
        </div>

        @if(empty($filteredStations))
            <div style="padding:1rem;text-align:center;color:var(--cbm-text-muted);font-size:.82rem;border:1px dashed var(--cbm-card-border);border-radius:.5rem;">
                Tidak ada STA pada filter yang dipilih.
            </div>
        @else
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(148px,1fr));gap:.55rem;">
                @foreach($filteredStations as $staRow)
                    @php
                        $isGreen = $staRow['has_data'];
                        $dotColor = $isGreen ? '#3A4EFB' : '#252943';
                        $bgStyle = $isGreen
                            ? 'background:rgba(16,185,129,0.10);border:1px solid rgba(16,185,129,0.38);'
                            : 'background:rgba(239,68,68,0.09);border:1px solid rgba(239,68,68,0.34);';
                        $statusTextColor = $isGreen ? '#3A4EFB' : '#f87171';
                        $breakdownTitle = collect($staRow['breakdown'])
                            ->except('total')
                            ->map(fn ($v, $k) => strtoupper($k).': '.$v)
                            ->implode(', ');
                    @endphp
                    <button
                        type="button"
                        wire:key="sta-chip-{{ $activeDivision }}-{{ $staRow['code'] }}"
                        wire:click="selectStation('{{ $staRow['code'] }}')"
                        title="{{ $staRow['name'] }} ({{ $staRow['mp_count'] }} MP) — {{ $breakdownTitle }}"
                        data-sta-code="{{ $staRow['code'] }}"
                        data-sta-status="{{ $isGreen ? 'green' : 'red' }}"
                        style="{{ $bgStyle }} border-radius:.55rem;padding:.55rem .7rem;text-align:left;cursor:pointer;display:flex;flex-direction:column;gap:.2rem;transition:transform .12s ease;"
                    >
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:.35rem;width:100%;">
                            <span style="display:inline-flex;align-items:center;gap:.4rem;font-weight:800;font-size:.88rem;color:var(--cbm-text);">
                                <span style="width:.6rem;height:.6rem;border-radius:999px;background:{{ $dotColor }};display:inline-block;flex-shrink:0;"></span>
                                {{ $staRow['code'] }}
                            </span>
                            @if($staRow['mp_count'] > 0)
                                <span style="font-size:.68rem;font-weight:700;color:var(--cbm-text-muted);">{{ $staRow['mp_count'] }} MP</span>
                            @endif
                        </div>
                        <div style="font-size:.71rem;font-weight:700;color:{{ $statusTextColor }};">
                            @if($isGreen)
                                &#10003; {{ $staRow['total'] }} data masuk
                            @else
                                &#10007; Belum ada data
                            @endif
                        </div>
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 1: CBM (Cabin Maintenance)                                        --}}
    {{-- ===================================================================== --}}
    @if($activeDivision === 'cbm')
        {{-- Import Excel CBM --}}
        <div
            wire:key="reporting-upload-cbm"
            class="mod-card mod-card-accent-blue"
            style="margin-bottom:1.25rem;padding:1.15rem 1.25rem;"
        >
            <div
                wire:ignore
                x-data="window.cbmDirectChunkUploader($el)"
                data-upload-url="{{ route('uploads.chunk') }}"
                data-csrf="{{ csrf_token() }}"
                data-method="importCbmExcel"
            >
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
                    <div>
                        <div style="font-weight:800;font-size:.92rem;color:var(--cbm-text);">Import Excel &mdash; CBM &middot; WO, DMI, NSRDI, CML, DBI, AFML</div>
                        <div style="font-size:.76rem;color:var(--cbm-text-muted);margin-top:.2rem;">
                            Header Standar STA: <code>DATE</code>, <code>REG A/C</code>, <code>STA</code>, <code>DOC TYPE</code>, <code>STATUS</code>, <code>NO. DOC</code>, <code>ACTION TAKEN / REASON</code>, <code>MP 1&ndash;MP 5</code>, <code>ACTUAL MH</code>.
                        </div>
                    </div>
                    <form @submit.prevent="submitImport($wire)" style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;">
                        <button type="button" wire:click="downloadCbmTemplate" class="mod-btn-outline" style="font-size:.78rem;padding:.42rem .8rem;">
                            Download Template CBM
                        </button>
                        <input x-ref="fileInput" type="file" x-on:change="handleFileChange($event)" x-bind:disabled="uploading || importing" accept=".xlsx,.xls,.xlsm,.csv" class="cbm-input" style="font-size:.8rem;padding:.38rem .55rem;" />
                        <button type="submit" class="mod-btn-primary" x-bind:disabled="uploading || importing || !ready">
                            <span x-show="!uploading && !importing">Import Excel CBM</span>
                            <span x-show="uploading" style="display:none;">Mengupload <span x-text="progress + '%'"></span></span>
                            <span x-show="importing && !uploading" x-text="importStatus || 'Mengimport...'" style="display:none;">Mengimport...</span>
                        </button>
                    </form>
                </div>
                <div x-show="uploading" style="color:var(--cbm-blue,#3A4EFB);font-size:.75rem;font-weight:700;margin-top:.4rem;display:none;">
                    Sedang mengupload file Excel CBM ke server: <span x-text="progress + '%'"></span>
                </div>
                <div x-show="importing && !uploading && importStatus" x-text="importStatus" style="color:var(--cbm-blue,#3A4EFB);font-size:.75rem;font-weight:700;margin-top:.4rem;display:none;"></div>
                <div x-show="ready && !uploading && !importing" style="color:var(--cbm-status-success,#3A4EFB);font-size:.75rem;font-weight:700;margin-top:.4rem;display:none;">
                    File siap diimport: <span x-text="readyName"></span>
                </div>
                <div x-show="uploadError" x-text="uploadError" style="color:#252943;font-size:.74rem;margin-top:.4rem;display:none;"></div>
            </div>
            @error('cbmImportFile') <div style="color:#252943;font-size:.74rem;margin-top:.4rem;">{{ $message }}</div> @enderror
        </div>

        {{-- Input Manual CBM --}}
        <div class="mod-card mod-card-accent-blue" style="margin-bottom:1.25rem;">
            <div class="cbm-tabs" role="tablist" aria-label="Pilih Jenis Laporan CBM">
                <button type="button" wire:click="$set('reportType', 'wo')" class="cbm-tab {{ $reportType === 'wo' ? 'active' : '' }}">Work Order</button>
                <button type="button" wire:click="$set('reportType', 'dmi')" class="cbm-tab {{ $reportType === 'dmi' ? 'active' : '' }}">DMI</button>
                <button type="button" wire:click="$set('reportType', 'nsrdi')" class="cbm-tab {{ $reportType === 'nsrdi' ? 'active' : '' }}">NSRDI</button>
                <button type="button" wire:click="$set('reportType', 'cml')" class="cbm-tab {{ $reportType === 'cml' ? 'active' : '' }}">CML / DBI</button>
                <button type="button" wire:click="$set('reportType', 'afml')" class="cbm-tab {{ $reportType === 'afml' ? 'active' : '' }}">AFML</button>
            </div>

            <form wire:submit="submitReport" style="padding:1.35rem;">
                <div class="rp-form-grid">
                    <div>
                        <label class="rp-field-label">Tanggal Laporan *</label>
                        <input type="date" wire:model.live="reportDate" class="cbm-input" style="width:100%;" required />
                        @error('reportDate') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="rp-field-label">A/C Registration *</label>
                        <input type="text" wire:model="aircraftRegistration" class="cbm-input" placeholder="Contoh: PK-LUV" style="width:100%;text-transform:uppercase;" required />
                        @error('aircraftRegistration') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="rp-field-label">
                            No. Dokumen ({{ strtoupper($reportType) }}) *
                        </label>
                        @php
                            $docPlaceholder = match ($reportType) {
                                'dmi' => 'Contoh: DMI-2026-001',
                                'nsrdi' => 'Contoh: NSRDI-2026-001',
                                'cml' => 'Contoh: CML-2026-001',
                                'afml' => 'Contoh: AFML-2026-001',
                                default => 'Contoh: WO-2026-001',
                            };
                        @endphp
                        <input type="text" wire:model="docNumber" data-nodoc-input class="cbm-input" placeholder="{{ $docPlaceholder }}" style="width:100%;text-transform:uppercase;" required />
                        @error('docNumber') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="rp-field-label">Station CBM *</label>
                        <input type="text" wire:model="station" list="reportingCbmStationsList" class="cbm-input" placeholder="Contoh: CGK" style="width:100%;text-transform:uppercase;" required />
                        <datalist id="reportingCbmStationsList">
                            @foreach($stations as $staCode)
                                <option value="{{ $staCode }}"></option>
                            @endforeach
                        </datalist>
                        @error('station') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    @if($reportType === 'wo')
                        <div class="rp-span-2-lg">
                            <label class="rp-field-label">WO Category</label>
                            <select wire:model="category" class="cbm-select-control" style="width:100%;">
                                <option value="">-- Pilih WO Category --</option>
                                @foreach($woCategories as $cat)
                                    <option value="{{ $cat->kode }}">{{ $cat->kode }} &mdash; {{ $cat->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif($reportType === 'nsrdi')
                        <div>
                            <label class="rp-field-label">Kategori NSRDI</label>
                            <select wire:model="nsrdiCategory" class="cbm-select-control" style="width:100%;">
                                <option value="CBM">CBM</option>
                                <option value="PAINTING">Painting</option>
                            </select>
                        </div>
                    @elseif($reportType === 'cml')
                        <div class="rp-span-2-lg">
                            <label class="rp-field-label">Jenis CML</label>
                            <select wire:model="cmlDocType" class="cbm-select-control" style="width:100%;">
                                <option value="CML">CML</option>
                                <option value="DBI">DBI</option>
                            </select>
                        </div>
                    @elseif($reportType === 'afml')
                        <div class="rp-span-2-lg">
                            <label class="rp-field-label">Task Type / Kategori AFML</label>
                            <input type="text" wire:model="category" class="cbm-input" placeholder="Contoh: AFML / CABIN DEFECT" style="width:100%;text-transform:uppercase;" />
                        </div>
                    @else
                        <div class="rp-span-2-lg">
                            <label class="rp-field-label">Kategori DMI</label>
                            <input type="text" wire:model="category" class="cbm-input" placeholder="Contoh: CAT C / CABIN" style="width:100%;" />
                        </div>
                    @endif

                    <div>
                        <label class="rp-field-label">Status *</label>
                        <select wire:model="status" class="cbm-select-control" style="width:100%;">
                            <option value="Closed">Closed</option>
                            <option value="Open">Open</option>
                        </select>
                    </div>

                    @if(in_array($reportType, ['dmi', 'nsrdi'], true))
                        <div>
                            <label class="rp-field-label">Part Number</label>
                            <input type="text" wire:model="partNumber" class="cbm-input" placeholder="Opsional" style="width:100%;" />
                        </div>
                    @endif

                    @if(in_array($reportType, ['wo', 'nsrdi', 'cml', 'afml'], true))
                        <div>
                            <label class="rp-field-label">Man Hours</label>
                            <input type="number" step="0.1" min="0" wire:model="manHour" class="cbm-input" placeholder="0.5" style="width:100%;" />
                        </div>
                    @endif
                </div>

                <div class="rp-textarea-grid">
                    <div>
                        <label class="rp-field-label">Deskripsi Pekerjaan / Temuan *</label>
                        <textarea wire:model="description" rows="3" class="cbm-input" style="width:100%;" placeholder="Uraikan pekerjaan atau temuan..." required></textarea>
                        @error('description') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="rp-field-label">Catatan / Remarks</label>
                        <textarea wire:model="remarks" rows="3" class="cbm-input" style="width:100%;" placeholder="Opsional..."></textarea>
                    </div>
                </div>

                <div style="margin-top:1.15rem;display:flex;justify-content:flex-end;gap:.65rem;">
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="submitReport">Kirim ke Daily Report CBM</span>
                        <span wire:loading wire:target="submitReport">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Recent Submitted CBM Entries --}}
        <div class="mod-card">
            <div class="mod-toolbar">
                <strong>Entri Reporting CBM Terbaru · Daily Report CBM</strong>
                <span class="mod-subtitle">Menampilkan 5 entri terakhir per kategori</span>
            </div>
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>MODUL</th>
                            <th>TANGGAL</th>
                            <th>AC REG</th>
                            <th>NO. DOKUMEN</th>
                            <th>STA</th>
                            <th>DESKRIPSI</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentWo as $r)
                            <tr>
                                <td><strong>WO</strong> @if($r->wo_category)<span class="mod-subtitle">({{ $r->wo_category }})</span>@endif</td>
                                <td>{{ $r->date }}</td>
                                <td><strong>{{ $r->aircraft_registration }}</strong></td>
                                <td>{{ $r->wo_number }}</td>
                                <td>{{ $r->act_station ?: $r->plan_station }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($r->description, 70) }}</td>
                                <td><span class="{{ $r->status === 'Closed' ? 'mod-badge-closed' : 'mod-badge-open' }}">{{ $r->status }}</span></td>
                            </tr>
                        @endforeach
                        @foreach($recentDmi as $r)
                            <tr>
                                <td><strong>DMI</strong></td>
                                <td>{{ $r->date }}</td>
                                <td><strong>{{ $r->aircraft_registration }}</strong></td>
                                <td>{{ $r->dmi_number }}</td>
                                <td>{{ $r->act_station ?: $r->plan_station }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($r->description, 70) }}</td>
                                <td><span class="{{ $r->status === 'Closed' ? 'mod-badge-closed' : 'mod-badge-open' }}">{{ $r->status }}</span></td>
                            </tr>
                        @endforeach
                        @foreach($recentNsrdi as $r)
                            <tr>
                                <td><strong>NSRDI</strong> <span class="mod-subtitle">({{ $r->category ?: 'CBM' }})</span></td>
                                <td>{{ $r->plan_date ?: $r->report_date }}</td>
                                <td><strong>{{ $r->aircraft_registration }}</strong></td>
                                <td>{{ $r->nsrdi_number }}</td>
                                <td>{{ $r->act_station ?: $r->plan_station }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($r->description, 70) }}</td>
                                <td><span class="{{ $r->status === 'Closed' ? 'mod-badge-closed' : 'mod-badge-open' }}">{{ $r->status }}</span></td>
                            </tr>
                        @endforeach
                        @foreach($recentCml as $r)
                            <tr>
                                <td><strong>{{ $r->kind ?: 'CML' }}</strong></td>
                                <td>{{ $r->date }}</td>
                                <td><strong>{{ $r->aircraft_registration }}</strong></td>
                                <td>{{ $r->no_doc }}</td>
                                <td>{{ $r->station }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($r->description, 70) }}</td>
                                <td><span class="{{ $r->status === 'Closed' ? 'mod-badge-closed' : 'mod-badge-open' }}">{{ $r->status }}</span></td>
                            </tr>
                        @endforeach
                        @foreach($recentAfml ?? [] as $r)
                            <tr>
                                <td><strong style="color:#fbbf24;">AFML</strong></td>
                                <td>{{ $r->date }}</td>
                                <td><strong>{{ $r->aircraft_registration }}</strong></td>
                                <td>{{ $r->no_doc }}</td>
                                <td>{{ $r->station }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($r->description, 70) }}</td>
                                <td><span class="{{ $r->status === 'Closed' ? 'mod-badge-closed' : 'mod-badge-open' }}">{{ $r->status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 2: PAINTING (Aircraft Painting)                                   --}}
    {{-- ===================================================================== --}}
    @if($activeDivision === 'painting')
        {{-- Import Excel Painting --}}
        <div
            wire:key="reporting-upload-painting"
            class="mod-card mod-card-accent-purple"
            style="margin-bottom:1.25rem;padding:1.15rem 1.25rem;"
        >
            <div
                wire:ignore
                x-data="window.cbmDirectChunkUploader($el)"
                data-upload-url="{{ route('uploads.chunk') }}"
                data-csrf="{{ csrf_token() }}"
                data-method="importPaintingExcel"
            >
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
                    <div>
                        <div style="font-weight:800;font-size:.92rem;color:var(--cbm-text);">Import Excel &mdash; Report of Aircraft Painting</div>
                        <div style="font-size:.76rem;color:var(--cbm-text-muted);margin-top:.2rem;">
                            Header Standar: <code>Date</code>, <code>OPERATOR</code>, <code>AC TYPE</code>, <code>AC REG</code>, <code>AC Status</code>, <code>STATION</code>, <code>SHIFT</code>, <code>TASK TYPE</code>, <code>DOC TYPE</code>, <code>DOC NUMBER</code>, <code>STATUS</code>, <code>DEFECT FINDING</code>, <code>ACTION TAKEN</code>, <code>START</code>, <code>FINISH</code>, <code>MP 1–MP 6</code>.
                        </div>
                    </div>
                    <form @submit.prevent="submitImport($wire)" style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;">
                        <button type="button" wire:click="downloadPaintingTemplate" class="mod-btn-outline" style="font-size:.78rem;padding:.42rem .8rem;">
                            Download Template Painting
                        </button>
                        <input x-ref="fileInput" type="file" x-on:change="handleFileChange($event)" x-bind:disabled="uploading || importing" accept=".xlsx,.xls,.xlsm,.csv" class="cbm-input" style="font-size:.8rem;padding:.38rem .55rem;" />
                        <button type="submit" class="mod-btn-primary" x-bind:disabled="uploading || importing || !ready">
                            <span x-show="!uploading && !importing">Import Excel Painting</span>
                            <span x-show="uploading" style="display:none;">Mengupload <span x-text="progress + '%'"></span></span>
                            <span x-show="importing && !uploading" style="display:none;">Mengimport...</span>
                        </button>
                    </form>
                </div>
                <div x-show="uploading" style="color:var(--cbm-blue,#3A4EFB);font-size:.75rem;font-weight:700;margin-top:.4rem;display:none;">
                    Sedang mengupload file Excel Painting ke server: <span x-text="progress + '%'"></span>
                </div>
                <div x-show="ready && !uploading && !importing" style="color:var(--cbm-status-success,#3A4EFB);font-size:.75rem;font-weight:700;margin-top:.4rem;display:none;">
                    File siap diimport: <span x-text="readyName"></span>
                </div>
                <div x-show="uploadError" x-text="uploadError" style="color:#252943;font-size:.74rem;margin-top:.4rem;display:none;"></div>
            </div>
            @error('paintingImportFile') <div style="color:#252943;font-size:.74rem;margin-top:.4rem;">{{ $message }}</div> @enderror
        </div>

        {{-- Input Manual Painting --}}
        <div class="mod-card mod-card-accent-purple" style="margin-bottom:1.25rem;">
            <div class="mod-toolbar" style="flex-wrap:wrap;gap:.5rem;">
                <div>
                    <strong>Input Laporan Harian Aircraft Painting</strong>
                    <span class="mod-subtitle">Format kolom mengikuti Report of Aircraft Painting untuk CML, NSRDIL, AFML, WO, DMI, MDDR, JOBCARD</span>
                </div>
                <div style="display:inline-flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                    <span style="font-size:.72rem;font-weight:700;color:var(--cbm-text-muted);">Quick Doc Type:</span>
                    @foreach(['CML', 'NSRDIL', 'AFML', 'WO', 'DMI'] as $quickDoc)
                        <button type="button" wire:click="$set('paintingDocType', '{{ $quickDoc }}')" class="mod-btn-outline" style="padding:.22rem .55rem;font-size:.72rem;font-weight:700;{{ strtoupper($paintingDocType) === $quickDoc ? ($quickDoc === 'AFML' ? 'border-color:#33A4FA;color:#fbbf24;background:rgba(245,158,11,0.12);' : 'border-color:var(--cbm-blue);color:var(--cbm-blue);') : '' }}">
                            {{ $quickDoc }}
                        </button>
                    @endforeach
                </div>
            </div>

            <form wire:submit="submitPaintingReport" style="padding:1.35rem;">
                <div class="rp-form-grid">
                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Date *</label>
                        <input type="date" wire:model.live="reportDate" class="cbm-input" style="width:100%;" required />
                        @error('reportDate') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Operator</label>
                        <select wire:model="paintingOperator" class="cbm-select-control" style="width:100%;">
                            <option value="">Auto dari AC Reg</option>
                            @foreach(\App\Models\Aoc::activeUpperNames() as $opName)
                                <option value="{{ $opName }}">{{ $opName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">AC Type</label>
                        <input type="text" wire:model="paintingAcType" class="cbm-input" placeholder="A320 / B737 / A330" style="width:100%;text-transform:uppercase;" />
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">AC Reg *</label>
                        <input type="text" wire:model="paintingAircraftRegistration" class="cbm-input" placeholder="Contoh: PK-SGD" style="width:100%;text-transform:uppercase;" required />
                        @error('paintingAircraftRegistration') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">AC Status</label>
                        <select wire:model="paintingAcStatus" class="cbm-select-control" style="width:100%;">
                            @foreach(app(\App\Services\Master\MasterSettings::class)->options('aircraft_ops_status') as $stCode => $stLabel)
                                <option value="{{ $stCode }}">{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Station *</label>
                        <input type="text" wire:model="paintingStation" list="reportingPaintingStationsList" class="cbm-input" placeholder="Contoh: CGK" style="width:100%;text-transform:uppercase;" required />
                        <datalist id="reportingPaintingStationsList">
                            @foreach($stations as $staCode)
                                <option value="{{ $staCode }}"></option>
                            @endforeach
                        </datalist>
                        @error('paintingStation') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Shift</label>
                        <select wire:model="paintingShift" class="cbm-select-control" style="width:100%;">
                            <option value="NIGHT">NIGHT</option>
                            <option value="DAY">DAY</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Task Type</label>
                        <select wire:model="paintingTaskType" class="cbm-select-control" style="width:100%;">
                            <option value="UNSCHEDULE">UNSCHEDULE</option>
                            <option value="SCHEDULE">SCHEDULE</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Doc Type</label>
                        @php
                            $paintingDocOptions = app(\App\Services\Master\MasterSettings::class)->options('maintenance_doc_type');
                            if (! array_key_exists('AFML', $paintingDocOptions)) {
                                $paintingDocOptions['AFML'] = 'AFML';
                            }
                        @endphp
                        <select wire:model="paintingDocType" class="cbm-select-control" style="width:100%;">
                            @foreach($paintingDocOptions as $docCode => $docLabel)
                                <option value="{{ $docCode }}">{{ $docLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Doc Number *</label>
                        <input type="text" wire:model="paintingDocNumber" data-nodoc-input class="cbm-input" placeholder="Contoh: P137469" style="width:100%;text-transform:uppercase;" required />
                        @error('paintingDocNumber') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Status *</label>
                        <select wire:model="paintingStatus" class="cbm-select-control" style="width:100%;">
                            <option value="Closed">CLOSED</option>
                            <option value="Open">OPEN</option>
                        </select>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:.5rem;">
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Start</label>
                            <input type="time" wire:model="paintingStartTime" class="cbm-input" style="width:100%;" />
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Finish</label>
                            <input type="time" wire:model="paintingFinishTime" class="cbm-input" style="width:100%;" />
                        </div>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(125px, 1fr)); gap:.65rem; margin-top:1rem;">
                    @for($mpIdx = 1; $mpIdx <= 6; $mpIdx++)
                        <div>
                            <label style="display:block;font-size:.72rem;font-weight:700;color:var(--cbm-text-muted);margin-bottom:.3rem;">MP {{ $mpIdx }} (NIK)</label>
                            <input type="text" wire:model="paintingMp{{ $mpIdx }}" class="cbm-input" placeholder="NIK MP {{ $mpIdx }}" style="width:100%;" />
                        </div>
                    @endfor
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;margin-top:1rem;">
                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Defect Finding *</label>
                        <textarea wire:model="paintingDescription" rows="3" class="cbm-input" style="width:100%;" placeholder="Contoh: LH LOWER WING PAINT PEEL OFF" required></textarea>
                        @error('paintingDescription') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Action Taken</label>
                        <textarea wire:model="paintingActionTaken" rows="3" class="cbm-input" style="width:100%;" placeholder="Contoh: PERFORM REPAINT LH LOWER WING"></textarea>
                    </div>
                </div>

                <div style="margin-top:1.15rem;display:flex;justify-content:flex-end;">
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="submitPaintingReport">Kirim ke Report Painting</span>
                        <span wire:loading wire:target="submitPaintingReport">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Recent Painting Entries --}}
        <div class="mod-card">
            <div class="mod-toolbar">
                <strong>Entri Report Aircraft Painting Terbaru</strong>
                <span class="mod-subtitle">Menampilkan 15 entri terakhir sesuai tabel standar Painting</span>
            </div>
            <div class="mod-table-wrap">
                <table class="mod-table" style="white-space:nowrap;font-size:.8rem;">
                    <thead>
                        <tr>
                            <th>DATE</th>
                            <th>OPERATOR</th>
                            <th>AC TYPE</th>
                            <th>AC REG</th>
                            <th>AC STATUS</th>
                            <th>STATION</th>
                            <th>KORHUB</th>
                            <th>SHIFT</th>
                            <th>TASK TYPE</th>
                            <th>DOC TYPE</th>
                            <th>DOC NUMBER</th>
                            <th>STATUS</th>
                            <th>DEFECT FINDING</th>
                            <th>ACTION TAKEN</th>
                            <th>START</th>
                            <th>FINISH</th>
                            <th>MP 1</th>
                            <th>MP 2</th>
                            <th>MP 3</th>
                            <th>MP 4</th>
                            <th>MP 5</th>
                            <th>MP 6</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentPainting as $r)
                            @php
                                $rSta = strtoupper(trim((string) ($r->act_station ?: ($r->plan_station ?: '-'))));
                                $rKh = \App\Livewire\Modules\Painting\DailyReport::resolveOperationalKorhub($rSta, true);
                            @endphp
                            <tr>
                                <td>{{ $r->plan_date ? $r->plan_date->format('Y-m-d') : ($r->report_date ? $r->report_date->format('Y-m-d') : '-') }}</td>
                                <td>{{ $r->operator_name ?: ($r->aoc ?: '-') }}</td>
                                <td>{{ $r->type ?: '-' }}</td>
                                <td><strong>{{ $r->aircraft_registration }}</strong></td>
                                <td>{{ $r->ac_status ?: '-' }}</td>
                                <td><strong>{{ $rSta }}</strong></td>
                                <td>{{ $rKh !== 'Unassigned' ? $rKh : '-' }}</td>
                                <td>{{ $r->shift ?: '-' }}</td>
                                <td>{{ $r->task_type ?: 'UNSCHEDULE' }}</td>
                                <td>{{ $r->doc_type ?: 'NSRDIL' }}</td>
                                <td>{{ $r->nsrdi_number ?: '-' }}</td>
                                <td><span class="{{ strtolower((string) $r->status) === 'closed' ? 'mod-badge-closed' : 'mod-badge-open' }}">{{ strtoupper((string) $r->status) }}</span></td>
                                <td>{{ \Illuminate\Support\Str::limit($r->description, 60) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($r->action_taken ?: $r->remarks, 60) ?: '-' }}</td>
                                <td>{{ $r->start_time ?: '-' }}</td>
                                <td>{{ $r->finish_time ?: '-' }}</td>
                                <td>{{ $r->mp_1 ?: '-' }}</td>
                                <td>{{ $r->mp_2 ?: '-' }}</td>
                                <td>{{ $r->mp_3 ?: '-' }}</td>
                                <td>{{ $r->mp_4 ?: '-' }}</td>
                                <td>{{ $r->mp_5 ?: '-' }}</td>
                                <td>{{ $r->mp_6 ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="22" style="text-align:center;padding:1.5rem;color:var(--cbm-text-muted);">Belum ada entri Painting terbaru.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 3: AIEC (Aircraft Interior & Exterior Cleaning)                   --}}
    {{-- ===================================================================== --}}
    @if($activeDivision === 'aiec')
        {{-- Import Excel AIEC --}}
        <div
            wire:key="reporting-upload-aiec"
            class="mod-card mod-card-accent-green"
            style="margin-bottom:1.25rem;padding:1.15rem 1.25rem;"
        >
            <div
                wire:ignore
                x-data="window.cbmDirectChunkUploader($el)"
                data-upload-url="{{ route('uploads.chunk') }}"
                data-csrf="{{ csrf_token() }}"
                data-method="importAiecExcel"
            >
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
                    <div>
                        <div style="font-weight:800;font-size:.92rem;color:var(--cbm-text);">Import Excel &mdash; AIEC Report</div>
                        <div style="font-size:.76rem;color:var(--cbm-text-muted);margin-top:.2rem;">
                            Header AIEC: <code>DATE</code>, <code>OPERATOR</code>, <code>A/C TYPE</code>, <code>A/C REG</code>, <code>A/C STATUS</code>, <code>STA</code>, <code>SHIFT</code>, <code>TASK TYPE</code>, <code>DOC TYPE</code>, <code>STATUS</code>, <code>NO. DOC</code>, <code>CLEANING TYPE</code>, <code>START PERFORM</code>, <code>FINISH PERFORM</code>, <code>MP 1&ndash;MP 15</code>, <code>TOTAL MP</code>, <code>INDIVIDUAL MHRS</code>, <code>ACTUAL MHRS</code>.
                        </div>
                    </div>
                    <form @submit.prevent="submitImport($wire)" style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;">
                        <button type="button" wire:click="downloadAiecTemplate" class="mod-btn-outline" style="font-size:.78rem;padding:.42rem .8rem;">
                            Download Template AIEC
                        </button>
                        <input x-ref="fileInput" type="file" x-on:change="handleFileChange($event)" x-bind:disabled="uploading || importing" accept=".xlsx,.xls,.xlsm,.csv" class="cbm-input" style="font-size:.8rem;padding:.38rem .55rem;" />
                        <button type="submit" class="mod-btn-primary" x-bind:disabled="uploading || importing || !ready">
                            <span x-show="!uploading && !importing">Import Excel AIEC</span>
                            <span x-show="uploading" style="display:none;">Mengupload <span x-text="progress + '%'"></span></span>
                            <span x-show="importing && !uploading" style="display:none;">Memproses Data AIEC...</span>
                        </button>
                    </form>
                </div>
                <div x-show="uploading" style="color:var(--cbm-blue,#3A4EFB);font-size:.75rem;font-weight:700;margin-top:.4rem;display:none;">
                    Sedang mengupload file Excel AIEC ke server: <span x-text="progress + '%'"></span>
                </div>
                <div x-show="ready && !uploading && !importing" style="color:var(--cbm-status-success,#3A4EFB);font-size:.75rem;font-weight:700;margin-top:.4rem;display:none;">
                    File siap diimport: <span x-text="readyName"></span>
                </div>
                <div x-show="uploadError" x-text="uploadError" style="color:#252943;font-size:.74rem;margin-top:.4rem;display:none;"></div>
            </div>
            @error('aiecImportFile') <div style="color:#252943;font-size:.74rem;margin-top:.4rem;">{{ $message }}</div> @enderror
        </div>

        {{-- Input Manual AIEC --}}
        <div class="mod-card mod-card-accent-green" style="margin-bottom:1.25rem;">
            <div class="mod-toolbar">
                <strong>Input Laporan Harian AIEC</strong>
                <span class="mod-subtitle">Langsung masuk ke Daily Report AIEC &amp; memperbarui indikator STA</span>
            </div>

            <form wire:submit="submitAiecReport" style="padding:1.35rem;">
                <div class="rp-form-grid">
                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Date *</label>
                        <input type="date" wire:model.live="reportDate" class="cbm-input" style="width:100%;" required />
                        @error('reportDate') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">A/C Reg *</label>
                        <input type="text" wire:model="aiecAircraftRegistration" class="cbm-input" placeholder="Contoh: PK-LUV" style="width:100%;text-transform:uppercase;" required />
                        @error('aiecAircraftRegistration') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">A/C Type</label>
                        <input type="text" wire:model="aiecAircraftType" class="cbm-input" placeholder="Opsional (otomatis dari master)" style="width:100%;text-transform:uppercase;" />
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Operator / AOC</label>
                        <input type="text" wire:model="aiecOperator" class="cbm-input" placeholder="Opsional (contoh: Lion Air)" style="width:100%;" />
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Station AIEC *</label>
                        <input type="text" wire:model="aiecStation" list="reportingAiecStationsList" class="cbm-input" placeholder="Contoh: CGK" style="width:100%;text-transform:uppercase;" required />
                        <datalist id="reportingAiecStationsList">
                            @foreach($stations as $staCode)
                                <option value="{{ $staCode }}"></option>
                            @endforeach
                        </datalist>
                        @error('aiecStation') <div style="color:#252943;font-size:.74rem;margin-top:.25rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Shift *</label>
                        <select wire:model="aiecShift" class="cbm-select-control" style="width:100%;">
                            @foreach(app(\App\Services\Master\MasterSettings::class)->shiftLabels() as $shiftOpt)
                                <option value="{{ $shiftOpt }}">{{ $shiftOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Tipe Cleaning *</label>
                        <select wire:model="aiecCleaningType" class="cbm-select-control" style="width:100%;">
                            @foreach(app(\App\Services\Master\MasterSettings::class)->options('cleaning_type') as $clCode => $clLabel)
                                <option value="{{ $clCode }}">{{ $clLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">A/C Status</label>
                        <select wire:model="aiecAcStatus" class="cbm-select-control" style="width:100%;">
                            @foreach(app(\App\Services\Master\MasterSettings::class)->options('aircraft_ops_status') as $stCode => $stLabel)
                                <option value="{{ $stCode }}">{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">No. Doc / Ref</label>
                        <input type="text" wire:model="aiecRefNo" data-nodoc-input class="cbm-input" placeholder="Opsional" style="width:100%;text-transform:uppercase;" />
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Status *</label>
                        <select wire:model="aiecStatus" class="cbm-select-control" style="width:100%;">
                            <option value="Closed">Closed</option>
                            <option value="Open">Open</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Total MP</label>
                        <input type="number" min="1" max="50" wire:model="aiecManPower" class="cbm-input" style="width:100%;" />
                    </div>

                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Actual MHRS</label>
                        <input type="number" step="0.1" min="0" wire:model="aiecManHour" class="cbm-input" placeholder="2.0" style="width:100%;" />
                    </div>
                </div>

                <div style="margin-top:1rem;">
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Remarks</label>
                    <textarea wire:model="aiecRemarks" rows="2" class="cbm-input" style="width:100%;" placeholder="Catatan tambahan (opsional)..."></textarea>
                </div>

                <div style="margin-top:1.15rem;display:flex;justify-content:flex-end;">
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="submitAiecReport">Kirim ke Daily Report AIEC</span>
                        <span wire:loading wire:target="submitAiecReport">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Recent AIEC Entries --}}
        <div class="mod-card">
            <div class="mod-toolbar">
                <strong>Entri Reporting AIEC Terbaru</strong>
                <span class="mod-subtitle">Menampilkan 15 entri Aircraft Cleaning terakhir</span>
            </div>
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>DATE</th>
                            <th>AC REG</th>
                            <th>OPERATOR</th>
                            <th>STA</th>
                            <th>SHIFT</th>
                            <th>TIPE</th>
                            <th>MP / MHRS</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAiec as $r)
                            <tr>
                                <td>{{ $r->date }}</td>
                                <td><strong>{{ $r->aircraft_registration }}</strong></td>
                                <td>{{ $r->operator ?: '-' }}</td>
                                <td>{{ $r->station }}</td>
                                <td>{{ $r->shift ?: '-' }}</td>
                                <td><strong>{{ $r->type }}</strong></td>
                                <td>{{ $r->man_power ?: '-' }} MP / {{ $r->man_hour !== null ? number_format((float) $r->man_hour, 1) : '-' }}h</td>
                                <td><span class="{{ $r->status === 'Closed' ? 'mod-badge-closed' : 'mod-badge-open' }}">{{ $r->status }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align:center;padding:1.5rem;color:var(--cbm-text-muted);">Belum ada entri AIEC terbaru.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
