<div class="kd" wire:loading.class="kd-busy">
    <x-kd-styles />
    <style>
        .lg-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(13rem,1fr)); gap:.75rem 1rem; }
        .lg-job { font-size:.82rem; white-space:normal; min-width:12rem; max-width:24rem; text-align:left; line-height:1.35; }
        .lg-mp { font-size:.8rem; white-space:normal; min-width:8rem; max-width:14rem; text-align:left; line-height:1.3; }
        .lg-team { border:1px solid var(--cbm-divider); border-radius:.8rem; padding:.75rem; margin-top:.75rem; }
        .lg-team h4 { margin:0 0 .5rem; font-size:.8rem; letter-spacing:.06em; text-transform:uppercase; color:var(--cbm-text-muted); }
        .lg-panel { width:100%; max-width:100%; overflow:visible; }
        .lg-top-scroll {
            width:100%;
            overflow-x:auto;
            overflow-y:hidden;
            border-bottom:1px solid var(--cbm-divider);
            scrollbar-width:thin;
            scrollbar-color:var(--cbm-border) transparent;
        }
        .lg-top-scroll::-webkit-scrollbar { height:8px; display:block !important; }
        .lg-top-scroll::-webkit-scrollbar-track { background:transparent; }
        .lg-top-scroll::-webkit-scrollbar-thumb { background:var(--cbm-border, #34333C); border-radius:999px; }
        .lg-top-scroll::-webkit-scrollbar-thumb:hover { background:var(--cbm-blue, #355BF5); }
        .lg-top-scroll-inner { height:1px; }
        .lg-table-wrap {
            width:100%;
            max-width:100%;
            max-height:none !important;
            overflow-x:auto !important;
            overflow-y:visible !important;
            scrollbar-width:thin !important;
            -webkit-overflow-scrolling:touch;
        }
        .lg-table-wrap::-webkit-scrollbar { height:8px !important; width:8px !important; display:block !important; }
        .lg-table { width:max-content !important; min-width:100% !important; }
        .lg-table th { position:static !important; left:auto !important; text-align:left; cursor:default; }
        .lg-table td { vertical-align:top; text-align:left; }
        .lg-table th:first-child,
        .lg-table td:first-child { position:static !important; left:auto !important; z-index:auto !important; background:transparent; }
        @media (max-width:767px) { .lg-top-scroll { display:none; } }
    </style>

    @php
        $tones = ['green' => '#34d399', 'yellow' => '#f59e0b', 'red' => '#ef4444', 'none' => '#94a3b8', 'blue' => '#60a5fa'];
        $bgs = ['green' => 'rgba(52,211,153,.15)', 'yellow' => 'rgba(245,158,11,.17)', 'red' => 'rgba(239,68,68,.16)', 'none' => 'rgba(148,163,184,.13)', 'blue' => 'rgba(96,165,250,.16)'];
        $st = fn ($v) => \App\Services\Kpi\AchievementStatus::for($v, 100);
        $tone = ['CLOSED' => 'green', 'OPEN' => 'yellow', 'CANCEL' => 'red'];
        $badge = fn ($s) => $s ? '<span class="kd-chip" style="min-width:0;color:'.($tones[$tone[$s] ?? 'none'] ?? $tones['none']).';background:'.($bgs[$tone[$s] ?? 'none'] ?? $bgs['none']).';">'.e($s).'</span>' : '<span class="kd-sub">–</span>';
        $hm = function ($min) { return $min === null ? '–' : intdiv($min, 60).'j '.str_pad($min % 60, 2, '0', STR_PAD_LEFT).'m'; };
    @endphp

    <div class="kd-skel" aria-hidden="true"></div>

    <x-master.page-header title="Long Ground Time" subtitle="Draft awal jadwal LGT dibuat oleh COD (A/C Reg, Station, STA, STD, Durasi Ground Time). Team Supporting menginput laporan pekerjaan dari AIEC & CBM (laporan via WhatsApp)." accent="blue" eyebrow="Production" :create-label="$canManage ? 'Tambah LGT' : ($canPlan ? 'Buat Draft LGT' : null)" />

    <x-flash />

    <div class="kd-bar">
        <div class="kd-group">
            <div class="kd-nav">
                <button type="button" wire:click="move(-1)" aria-label="Hari sebelumnya">‹</button>
                <span class="kd-label">{{ $date !== '' ? \Carbon\Carbon::parse($date)->translatedFormat('D, d M Y') : 'Semua Tanggal' }}</span>
                <button type="button" wire:click="move(1)" aria-label="Hari berikutnya">›</button>
                <button type="button" wire:click="today" style="width:auto;padding:0 .7rem;font-size:.8rem;font-weight:700;">Hari ini</button>
                <button type="button" wire:click="allDates" style="width:auto;padding:0 .7rem;font-size:.8rem;font-weight:700;{{ $date === '' ? 'background:var(--cbm-nav-active);color:var(--cbm-nav-active-t);' : '' }}">Semua</button>
            </div>
            <input type="date" wire:model.live="date" aria-label="Tanggal">
        </div>
        <div class="kd-group">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari reg, sta, aoc, task, MP..." aria-label="Cari data LGT" style="min-width:12rem;">
            @if($canFilterStations)
                <select wire:model.live="station" aria-label="Station">
                    <option value="">{{ $seesAll ? 'All stations' : 'All scope stations' }}</option>
                    @foreach($stations as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
                </select>
            @else
                <span class="kd-sub">Station {{ $ownStation ?? 'semua' }}</span>
            @endif
            <select wire:model.live="statusFilter" aria-label="Status">
                <option value="">All status</option>
                @foreach($statuses as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
            </select>
            @if($canManage || $canPlan)
                <button type="button" wire:click="syncFromRotation" wire:loading.attr="disabled" wire:target="syncFromRotation" class="mod-btn-outline" style="padding:.4rem .8rem;font-size:.8rem;color:var(--cbm-blue);border-color:rgba(59,130,246,.35);" title="Tarik jadwal LGT Batik Air minimal 1 jam 30 menit dari Aircraft Rotation">
                    <span wire:loading.remove wire:target="syncFromRotation">Tarik LGT Batik Air</span>
                    <span wire:loading wire:target="syncFromRotation">Menarik...</span>
                </button>
                <button type="button" wire:click="openImportModal" class="mod-btn-outline" style="padding:.4rem .8rem;font-size:.8rem;" title="Impor Excel LGT Monitoring">
                    Import Excel
                </button>
            @endif
            <button type="button" wire:click="exportExcel" class="kd-act-btn" style="background:#107c41;color:#fff;border-color:#107c41;padding:.4rem .8rem;border-radius:6px;font-size:.8rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.35rem;" title="Unduh data LGT dengan header sesuai LGT Monitoring">
                Export Excel
            </button>
        </div>
    </div>

    <div class="kd-cards">
        <div class="kd-card" style="--tone: {{ $tones['blue'] }}"><div class="t">A/C LGT</div><div class="v">{{ number_format($summary['aircraft']) }}</div><div class="s">{{ number_format($summary['tasks']) }} task</div></div>
        <div class="kd-card" style="--tone: {{ $tones[$st($summary['cbm'])] }}"><div class="t">CBM terlaksana</div><div class="v">{{ $summary['cbm'] !== null ? $summary['cbm'].'%' : '–' }}</div></div>
        <div class="kd-card" style="--tone: {{ $tones[$st($summary['aiec'])] }}"><div class="t">AIEC terlaksana</div><div class="v">{{ $summary['aiec'] !== null ? $summary['aiec'].'%' : '–' }}</div></div>
        <div class="kd-card" style="--tone: {{ $summary['open'] ? $tones['yellow'] : $tones['none'] }}"><div class="t">Masih open</div><div class="v">{{ number_format($summary['open']) }}</div><div class="s">{{ number_format($summary['cancel']) }} batal</div></div>
    </div>

    <section
        class="kd-panel lg-panel"
        x-data="{
            trackW: 0,
            syncing: false,
            syncWidth() {
                this.trackW = this.$refs.table ? this.$refs.table.scrollWidth : 0;
            },
            init() {
                this.$nextTick(() => this.syncWidth());
                if (typeof ResizeObserver !== 'undefined' && this.$refs.wrap) {
                    const ro = new ResizeObserver(() => this.syncWidth());
                    ro.observe(this.$refs.wrap);
                }
                if (typeof MutationObserver !== 'undefined' && this.$refs.wrap) {
                    const mo = new MutationObserver(() => this.$nextTick(() => this.syncWidth()));
                    mo.observe(this.$refs.wrap, { childList: true, subtree: true });
                }
            },
            fromTop() {
                if (this.syncing || !this.$refs.wrap || !this.$refs.top) return;
                this.syncing = true;
                this.$refs.wrap.scrollLeft = this.$refs.top.scrollLeft;
                requestAnimationFrame(() => { this.syncing = false; });
            },
            fromWrap() {
                if (this.syncing || !this.$refs.wrap || !this.$refs.top) return;
                this.syncing = true;
                this.$refs.top.scrollLeft = this.$refs.wrap.scrollLeft;
                requestAnimationFrame(() => { this.syncing = false; });
            }
        }"
    >
        @if($rows->isNotEmpty())
            <div class="lg-top-scroll" x-ref="top" x-on:scroll="fromTop()" aria-hidden="true">
                <div class="lg-top-scroll-inner" :style="'width:' + trackW + 'px'"></div>
            </div>
        @endif

        <div class="kd-wrap lg-table-wrap" x-ref="wrap" x-on:scroll="fromWrap()">
            @if($rows->isEmpty())
                <div class="kd-empty">Belum ada data LGT yang cocok.<br><span class="kd-sub">{{ $canManage || $canPlan ? 'Klik tombol di kanan atas untuk mendata A/C LGT atau impor dari Excel LGT Monitoring.' : 'Data diisi oleh yang menyusun rencana LGT.' }}</span></div>
            @else
                <table class="kd-table lg-table" x-ref="table">
                    <thead>
                        <tr>
                            <th>DATE</th>
                            <th>STATION</th>
                            <th>AC REG</th>
                            <th>AOC</th>
                            <th>STA</th>
                            <th>STD</th>
                            <th>GROUND TIME</th>
                            <th>ACTION TAKEN / REASON CANCEL — CBM</th>
                            <th>MP INCH</th>
                            <th>STATUS</th>
                            <th>ACTION TAKEN — AIEC</th>
                            <th>MP INCH</th>
                            <th>STATUS</th>
                            <th>REASON — IF OPEN</th>
                            @if($canManage || $canPlan)<th></th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $r)
                            @php
                                $gt = \App\Livewire\Modules\Lgt\Index::groundMinutes($r->sta_time, $r->std_time);
                                $isDraft = ! $r->cbm_action && ! $r->aiec_action && ! $r->cbm_status && ! $r->aiec_status;
                            @endphp
                            <tr wire:key="lg-{{ $r->id }}">
                                <td style="white-space:nowrap;">{{ $r->work_date ? $r->work_date->format('d M Y') : '–' }}</td>
                                <td><strong>{{ $r->station ?: '–' }}</strong></td>
                                <td>
                                    <strong>{{ $r->aircraft_registration ?: '–' }}</strong>
                                    @if($r->flight_in || $r->flight_out)
                                        <div style="font-size:.68rem;color:var(--cbm-text-muted);margin-top:.12rem;font-family:monospace;">
                                            {{ $r->flight_in ?: '?' }} &rarr; {{ $r->flight_out ?: '?' }}
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $r->aoc ?: '–' }}</td>
                                <td>{{ $r->sta_time ?? '–' }}</td>
                                <td>{{ $r->std_time ?? '–' }}</td>
                                <td>{{ $hm($gt) }}</td>
                                <td>
                                    <div class="lg-job">
                                        @if($isDraft)
                                            <span class="kd-chip" style="min-width:0;color:#60a5fa;background:rgba(96,165,250,.16);">DRAFT</span> <span class="kd-sub">menunggu diisi</span>
                                        @else
                                            {{ $r->cbm_action ?: '–' }}
                                        @endif
                                    </div>
                                </td>
                                <td><div class="lg-mp">{{ $r->cbm_mp ?: '–' }}</div></td>
                                <td>{!! $badge($r->cbm_status) !!}</td>
                                <td><div class="lg-job">{{ $r->aiec_action ?: '–' }}</div></td>
                                <td><div class="lg-mp">{{ $r->aiec_mp ?: '–' }}</div></td>
                                <td>{!! $badge($r->aiec_status) !!}</td>
                                <td><div class="lg-job" style="{{ $r->reason ? 'color:#f59e0b;' : '' }}">{{ $r->reason ?: '–' }}</div></td>
                                @if($canManage || $canPlan)
                                    <td style="text-align:right;white-space:nowrap;">
                                        <div style="display:flex;gap:.35rem;justify-content:flex-end;flex-wrap:wrap;">
                                            @if($canManage)
                                                @if($r->cbm_action && $r->cbm_status !== 'CLOSED')<button type="button" wire:click="markTeamClosed({{ $r->id }}, 'cbm')" class="mod-action-btn">CBM Closed</button>@endif
                                                @if($r->aiec_action && $r->aiec_status !== 'CLOSED')<button type="button" wire:click="markTeamClosed({{ $r->id }}, 'aiec')" class="mod-action-btn">AIEC Closed</button>@endif
                                                <button type="button" wire:click="create({{ $r->id }})" class="mod-action-btn" title="Task lain di A/C yang sama">+ Task</button>
                                            @endif
                                            <button type="button" wire:click="edit({{ $r->id }})" class="mod-action-btn">{{ $canManage && $isDraft ? 'Isi' : 'Edit' }}</button>
                                            <button type="button" wire:click="delete({{ $r->id }})" wire:confirm="Hapus baris ini?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        @if($rows->hasPages())
            <div class="mod-pagination">{{ $rows->links('pagination::tailwind') }}</div>
        @endif
    </section>

    @if($isImportModalOpen)
        <div
            wire:key="lgt-import-modal"
            class="cbm-modal-overlay"
            style="display:flex;"
            x-data="window.cbmChunkUploader({
                uploadUrl: '{{ route('uploads.chunk') }}',
                tokenProp: 'chunkToken',
                nameProp: 'chunkFilename',
                csrfToken: '{{ csrf_token() }}'
            })"
            x-on:keydown.escape.window="$wire.closeImportModal()"
            wire:click.self="closeImportModal"
        >
            <div class="cbm-modal-panel" style="max-width:34rem;" @click.stop>
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Import Excel LGT Monitoring</div>
                        <div class="cbm-modal-subtitle">Mengikuti struktur header sheet DATA pada file LGT Monitoring</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeImportModal" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form wire:submit="importExcel">
                    <div class="cbm-modal-body">
                        @error('importFile')
                            <div style="margin-bottom:.85rem;padding:.7rem .85rem;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.35);border-radius:.6rem;color:#ef4444;font-size:.82rem;">{{ $message }}</div>
                        @enderror
                        <div x-show="uploadError" x-text="uploadError" style="display:none;margin-bottom:.85rem;padding:.7rem .85rem;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.35);border-radius:.6rem;color:#ef4444;font-size:.82rem;"></div>

                        <div class="cbm-form-group" wire:ignore>
                            <label class="cbm-form-label" for="lgt-import-file">Pilih File Excel — .xlsx, .xls, .xlsm, .csv</label>
                            <input id="lgt-import-file" type="file" x-on:change="handleFileChange($event, $wire)" accept=".xlsx,.xls,.xlsm,.csv" class="cbm-form-input">
                            <div x-show="uploading" style="display:none;margin-top:.4rem;font-size:.8rem;color:var(--cbm-blue);font-weight:600;">
                                Mengunggah ke server: <span x-text="progress + '%'"></span>
                            </div>
                            <div x-show="ready && !uploading" style="display:none;margin-top:.4rem;font-size:.8rem;color:#10b981;font-weight:600;">
                                File siap diproses: <span x-text="readyName"></span>
                            </div>
                        </div>

                        <div style="padding:.75rem .9rem;background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);border-radius:.65rem;font-size:.76rem;color:var(--cbm-text-muted);line-height:1.55;">
                            <strong>Urutan Header LGT Monitoring:</strong><br>
                            DATE, STATION, AC REG, AOC, STA, STD, GROUND TIME, ACTION TAKEN / REASON CANCEL (CBM), MP INCH, STATUS, ACTION TAKEN (AIEC), MP INCH, STATUS, REASON (IF OPEN).
                        </div>

                        @if($importResult)
                            <div style="margin-top:.9rem;padding:.75rem .9rem;border:1px solid rgba(16,185,129,.35);background:rgba(16,185,129,.08);border-radius:.65rem;font-size:.82rem;">
                                <strong>Hasil Impor:</strong>
                                {{ number_format($importResult['saved']) }} disimpan, {{ number_format($importResult['skipped']) }} dilewati dari {{ number_format($importResult['read']) }} baris
                                @if($importResult['from'] && $importResult['to'])
                                    ({{ $importResult['from'] }} s/d {{ $importResult['to'] }})
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeImportModal" class="mod-btn-outline">{{ $importResult ? 'Tutup' : 'Batal' }}</button>
                        <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="importExcel" x-bind:disabled="uploading || (!ready && !@js((bool) ($importFile || $chunkToken !== '')))">
                            <span wire:loading.remove wire:target="importExcel">Import Excel</span>
                            <span wire:loading wire:target="importExcel">Memproses...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-master.modal :show="$isOpen" :title="$draftMode ? ($recordId ? 'Edit Draft LGT' : 'Draft LGT') : ($recordId ? 'Edit LGT' : 'Tambah LGT')" submit="save" max-width="42rem">
        <datalist id="lg-aircraft">@foreach($aircraft as $reg)<option value="{{ $reg }}"></option>@endforeach</datalist>
        <div class="lg-grid">
            <div class="cbm-form-group"><label class="cbm-form-label" for="lg-date">Tanggal *</label><input id="lg-date" type="date" wire:model="form_date" class="cbm-form-input">@error('form_date')<span class="mod-field-error">{{ $message }}</span>@enderror</div>
            <div class="cbm-form-group"><label class="cbm-form-label" for="lg-sta">Station *</label><input id="lg-sta" type="text" wire:model="form_station" class="cbm-form-input" maxlength="10" style="text-transform:uppercase;" list="lg-stations" @disabled($ownStation)><datalist id="lg-stations">@foreach($stations as $s)<option value="{{ $s }}"></option>@endforeach</datalist>@error('form_station')<span class="mod-field-error">{{ $message }}</span>@enderror</div>
            <div class="cbm-form-group"><label class="cbm-form-label" for="lg-reg">A/C Reg *</label><input id="lg-reg" type="text" wire:model.live.debounce.300ms="aircraft_registration" class="cbm-form-input" maxlength="20" style="text-transform:uppercase;" list="lg-aircraft" autocomplete="off">@error('aircraft_registration')<span class="mod-field-error">{{ $message }}</span>@enderror</div>
            <div class="cbm-form-group"><label class="cbm-form-label" for="lg-in">Jam STA (tiba)</label><input id="lg-in" type="time" wire:model.live="sta_time" class="cbm-form-input">@error('sta_time')<span class="mod-field-error">{{ $message }}</span>@enderror</div>
            <div class="cbm-form-group"><label class="cbm-form-label" for="lg-out">Jam STD (berangkat)</label><input id="lg-out" type="time" wire:model.live="std_time" class="cbm-form-input">@error('std_time')<span class="mod-field-error">{{ $message }}</span>@enderror</div>
            
            @php
                $modalGt = \App\Livewire\Modules\Lgt\Index::groundMinutes($sta_time, $std_time);
                $modalAocName = $aircraft_registration !== ''
                    ? (app(\App\Services\Audit\AocResolver::class)->resolve($aircraft_registration)?->name ?? '')
                    : '';
                $isBatikModal = str_contains(strtolower((string) $modalAocName), 'batik');
                $gtThresholdLabel = 'Ground Time Standby';
                if ($modalGt !== null) {
                    if ($isBatikModal && $modalGt >= 90) {
                        $gtThresholdLabel = 'Long Ground Time Batik Air · >= 1j 30m';
                    } elseif (! $isBatikModal && $modalGt >= 240) {
                        $gtThresholdLabel = 'Long Ground Time · >= 4 Jam';
                    }
                }
            @endphp
            <div style="grid-column: 1 / -1; background: rgba(59,130,246,0.08); border: 1px dashed rgba(59,130,246,0.3); border-radius: .6rem; padding: .65rem .95rem; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <div style="font-size: .72rem; font-weight: 700; color: var(--cbm-text-muted); text-transform: uppercase;">Total Durasi Ground Time</div>
                    <div style="font-size: 1.15rem; font-weight: 900; color: var(--cbm-blue);">
                        {{ $modalGt !== null ? intdiv($modalGt, 60).' jam '.($modalGt % 60).' menit' : 'Isi STA & STD' }}
                    </div>
                </div>
                <div style="font-size: .75rem; color: var(--cbm-text-muted); text-align: right;">
                    {{ $gtThresholdLabel }}
                </div>
            </div>
        </div>

        @unless($draftMode)
        <div class="lg-team">
            <h4>Tim CBM</h4>
            <div class="cbm-form-group"><label class="cbm-form-label" for="lg-cbm">Task Action</label><input id="lg-cbm" type="text" wire:model="cbm_action" class="cbm-form-input" maxlength="250">@error('cbm_action')<span class="mod-field-error">{{ $message }}</span>@enderror</div>
            <div class="lg-grid">
                <div class="cbm-form-group" style="margin:0;"><label class="cbm-form-label" for="lg-cbm-mp">Pelaksana (ID / nama)</label><input id="lg-cbm-mp" type="text" wire:model="cbm_mp" class="cbm-form-input" maxlength="250"></div>
                <div class="cbm-form-group" style="margin:0;"><label class="cbm-form-label" for="lg-cbm-st">Status</label><div class="cbm-select-wrap"><select id="lg-cbm-st" wire:model="cbm_status" class="cbm-form-select">@foreach($statuses as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select></div></div>
            </div>
        </div>
        <div class="lg-team">
            <h4>Tim AIEC — cleaning</h4>
            <div class="cbm-form-group"><label class="cbm-form-label" for="lg-aiec">Task Action</label><input id="lg-aiec" type="text" wire:model="aiec_action" class="cbm-form-input" maxlength="250"></div>
            <div class="lg-grid">
                <div class="cbm-form-group" style="margin:0;"><label class="cbm-form-label" for="lg-aiec-mp">Pelaksana (ID / nama)</label><input id="lg-aiec-mp" type="text" wire:model="aiec_mp" class="cbm-form-input" maxlength="250"></div>
                <div class="cbm-form-group" style="margin:0;"><label class="cbm-form-label" for="lg-aiec-st">Status</label><div class="cbm-select-wrap"><select id="lg-aiec-st" wire:model="aiec_status" class="cbm-form-select">@foreach($statuses as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select></div></div>
            </div>
        </div>
        <div class="cbm-form-group" style="margin:.75rem 0 0;"><label class="cbm-form-label" for="lg-reason">Alasan (wajib bila batal)</label><input id="lg-reason" type="text" wire:model="reason" class="cbm-form-input" maxlength="250" placeholder="contoh: AC ROTATION CHANGED">@error('reason')<span class="mod-field-error">{{ $message }}</span>@enderror</div>
        @endunless
    </x-master.modal>
</div>
