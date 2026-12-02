<div>
    @php
        $chip = [
            'ok' => ['#34d399', 'rgba(52,211,153,.12)'],
            'yellow' => ['#f59e0b', 'rgba(245,158,11,.16)'],
            'red' => ['#ef4444', 'rgba(239,68,68,.16)'],
            'expired' => ['#ef4444', 'rgba(239,68,68,.16)'],
        ];
        $label = fn ($state) => match ($state) { 'yellow' => 'Expiring soon', 'red' => 'Critical', 'expired' => 'Expired', default => '' };
        $fields = $cfg['fields'];
        $cols = $cfg['columns'];
        $detailCols = $showEmployeeMeta
            ? array_values(array_diff($cols, ['nik', 'holder', 'employee', 'station']))
            : $cols;
        $colCount = $showEmployeeMeta
            ? (5 + count($detailCols) + ($hasDue ? 1 : 0) + ($employees !== null ? 3 : 0) + ($canManage ? 1 : 0))
            : (1 + count($cols) + ($module === 'form' ? 1 : 0) + ($hasDue ? 1 : 0) + ($canManage ? 1 : 0));
        $dateChip = function ($date, string $state) use ($chip, $label) {
            if (! $date) {
                return '<span class="mod-subtitle">-</span>';
            }
            $c = $chip[$state] ?? $chip['ok'];
            $html = '<span style="display:inline-block;padding:.15rem .55rem;border-radius:999px;font-size:.75rem;font-weight:600;color:'.$c[0].';background:'.$c[1].';">'.e($date->format('d M Y')).'</span>';

            return $html.($label($state) ? '<div class="mod-subtitle" style="color:'.$c[0].';">'.e($label($state)).'</div>' : '');
        };
        $fmt = function ($key, $value, $record = null) use ($fields) {
            if ($value === null || $value === '') return '-';
            if (($fields[$key][1] ?? '') === 'date') {
                try { return e(\Carbon\Carbon::parse($value)->format('d M Y')); } catch (\Throwable $e) { return e($value); }
            }
            if ($key === 'attendance_status') {
                $tone = match ($value) {
                    'Hadir' => ['#34d399', 'rgba(52,211,153,.15)'],
                    'Tidak Hadir' => ['#ef4444', 'rgba(239,68,68,.16)'],
                    default => ['#60a5fa', 'rgba(96,165,250,.16)'],
                };
                return '<span style="display:inline-block;padding:.15rem .55rem;border-radius:999px;font-size:.75rem;font-weight:700;color:'.$tone[0].';background:'.$tone[1].';">'.e($value).'</span>';
            }
            if ($key === 'absence_reason') {
                $tone = match ($value) {
                    'Sakit' => ['#ef4444', 'rgba(239,68,68,.16)'],
                    'Others' => ['#f59e0b', 'rgba(245,158,11,.17)'],
                    default => ['#94a3b8', 'rgba(148,163,184,.13)'],
                };
                $notes = $record?->data['absence_notes'] ?? null;
                $extra = $notes ? '<div style="font-size:.7rem;color:var(--cbm-text-muted);margin-top:.15rem;">'.e($notes).'</div>' : '';
                return '<span style="display:inline-block;padding:.15rem .55rem;border-radius:999px;font-size:.75rem;font-weight:700;color:'.$tone[0].';background:'.$tone[1].';">'.e($value).'</span>'.$extra;
            }
            return e($value);
        };
    @endphp

    <x-master.page-header :title="$cfg['label']" :subtitle="$cfg['subtitle']" accent="blue" :eyebrow="$groupLabel" :create-label="$canManage ? 'Add Record' : null" />

    <x-flash />

    @if($summary)
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:.75rem;margin-bottom:1rem;">
            <button type="button" wire:click="$toggle('onlyDue')" class="mod-card" style="padding:.9rem 1rem;text-align:left;cursor:pointer;">
                <div class="mod-subtitle">Expiring soon (&le; {{ $cfg['yellow'] }} mo)</div>
                <div style="font-size:1.4rem;font-weight:700;"><span style="color:#f59e0b;">{{ $summary['yellow'] }}</span> amber &middot; <span style="color:#ef4444;">{{ $summary['red'] }}</span> red</div>
                <div class="mod-subtitle">{{ $onlyDue ? 'Click to show all' : 'Click to filter' }}</div>
            </button>
            @if($hrSummary)
                <div class="mod-card" style="padding:.9rem 1rem;">
                    <div class="mod-subtitle">Contract &le; {{ config('hr.contract.yellow') }} mo</div>
                    <div style="font-size:1.4rem;font-weight:700;"><span style="color:#f59e0b;">{{ $hrSummary['contract_yellow'] }}</span> amber &middot; <span style="color:#ef4444;">{{ $hrSummary['contract_red'] }}</span> red</div>
                    <div class="mod-subtitle">Linked from Employee Database via ID</div>
                </div>
                <div class="mod-card" style="padding:.9rem 1rem;">
                    <div class="mod-subtitle">Passport &le; {{ config('hr.passport.yellow') }} mo</div>
                    <div style="font-size:1.4rem;font-weight:700;"><span style="color:#f59e0b;">{{ $hrSummary['passport_yellow'] }}</span> amber &middot; <span style="color:#ef4444;">{{ $hrSummary['passport_red'] }}</span> red</div>
                    <div class="mod-subtitle">Linked from Employee Database via ID</div>
                </div>
                <div class="mod-card" style="padding:.9rem 1rem;">
                    <div class="mod-subtitle">ID Card &le; {{ config('hr.id_card.yellow') }} mo</div>
                    <div style="font-size:1.4rem;font-weight:700;"><span style="color:#f59e0b;">{{ $hrSummary['id_card_yellow'] }}</span> amber &middot; <span style="color:#ef4444;">{{ $hrSummary['id_card_red'] }}</span> red</div>
                    <div class="mod-subtitle">{{ $hrSummary['id_card_missing'] }} holders missing</div>
                </div>
            @endif
        </div>
    @endif

    @php
        $regFilterCount = collect([
            $divisionFilter !== '',
            $stationFilter !== '',
            (bool) $onlyDue,
        ])->filter()->count();
        $regHasAnyFilter = $search !== '' || $regFilterCount > 0;
    @endphp
    <div class="mod-card mod-card-accent-blue mcard-host" x-data="{ filterSheetOpen: false }" @keydown.escape.window="filterSheetOpen = false">
        <div class="mod-toolbar mcard-toolbar-wrap">
            <div class="mod-filters mcard-filters-wrap">
                <div class="mcard-search-row">
                    <div class="mod-field mod-field-search">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="search" placeholder="Cari ID, Nama, Station..." aria-label="Search">
                    </div>
                    <x-mobile.filter-trigger :count="$regFilterCount" />
                </div>

                <x-mobile.filter-sheet title="Filter {{ $cfg['label'] }}" :count="$regFilterCount" reset-action="resetFilters" :has-reset="$regHasAnyFilter">
                    @if($seesAll)
                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Divisi</span>
                            <div class="cbm-select-wrap">
                                <select wire:model.live="divisionFilter" class="cbm-form-select" aria-label="Filter Division">
                                    <option value="">All Divisions</option>
                                    @foreach($divisions as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                    @endif
                    @if(!empty($stationOptions))
                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Station (STA)</span>
                            <div class="cbm-select-wrap">
                                <select wire:model.live="stationFilter" class="cbm-form-select" aria-label="Filter Station">
                                    <option value="">All Stations</option>
                                    @foreach($stationOptions as $stn)<option value="{{ $stn }}">{{ $stn }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                    @endif
                </x-mobile.filter-sheet>

                @if($regHasAnyFilter)
                    <button type="button" wire:click="resetFilters" class="mod-btn-outline mcard-desktop-reset" style="padding:.4rem .75rem;font-size:.8rem;">
                        ✕ Reset
                    </button>
                @endif
            </div>
            <div class="mod-meta mcard-meta-row" style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" class="mod-btn-outline" style="padding:.4rem .75rem;font-size:.8rem;display:inline-flex;align-items:center;gap:.35rem;" title="Download Excel with Pivot Summary">
                    <svg xmlns="http://www.w3.org/2000/svg" style="width:1rem;height:1rem;color:var(--cbm-green,#10b981);" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span wire:loading.remove wire:target="exportExcel">Export (Pivot)</span>
                    <span wire:loading wire:target="exportExcel">Exporting...</span>
                </button>
                @if($canManage)
                    <button type="button" wire:click="openImportModal" class="mod-btn-outline" style="padding:.4rem .75rem;font-size:.8rem;display:inline-flex;align-items:center;gap:.35rem;" title="Import Excel / CSV Data">
                        <svg xmlns="http://www.w3.org/2000/svg" style="width:1rem;height:1rem;color:var(--cbm-blue,#3b82f6);" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        <span>Import</span>
                    </button>
                @endif
                <span class="mod-record-count">{{ number_format($records->total()) }} records</span>
            </div>
        </div>

        <div class="mod-table-wrap mcard-desktop-table">
            <table class="mod-table">
                <thead>
                    <tr>
                        @if($showEmployeeMeta)
                            <th>ID</th>
                            <th>NAME</th>
                            <th>DIVISION</th>
                            <th>STATION</th>
                            <th>POSITION</th>
                            @foreach($detailCols as $c)
                                <th>{{ $c === 'airport' ? 'PAS AIRPORT' : strtoupper($fields[$c][0]) }}</th>
                            @endforeach
                        @else
                            <th>DIVISION</th>
                            @foreach($cols as $c)<th>{{ strtoupper($fields[$c][0]) }}</th>@endforeach
                        @endif
                        @if($module === 'form')<th>ATTACHMENT</th>@endif
                        @if($hasDue)<th>{{ strtoupper($fields[$cfg['due']][0]) }}</th>@endif
                        @if($employees !== null)<th>CONTRACT END</th><th>PASSPORT EXPIRY</th><th>ID CARD EXPIRY</th>@endif
                        @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $r)
                        @php
                            $state = $r->expiryStatus();
                            $rm = $recordMeta[$r->id] ?? [
                                'nik' => '-',
                                'name' => $r->title ?: '-',
                                'division' => $r->division?->name ?? '-',
                                'station' => '-',
                                'position' => '-',
                            ];
                        @endphp
                        <tr wire:key="rec-{{ $r->id }}">
                            @if($showEmployeeMeta)
                                <td><code>{{ $rm['nik'] }}</code></td>
                                <td><strong>{{ $rm['name'] }}</strong></td>
                                <td>{{ $rm['division'] }}</td>
                                <td><strong>{{ $rm['station'] }}</strong></td>
                                <td class="mod-subtitle">{{ $rm['position'] }}</td>
                                @foreach($detailCols as $c)
                                    <td>{!! $fmt($c, $r->data[$c] ?? null, $r) !!}</td>
                                @endforeach
                            @else
                                <td>{{ $r->division?->name ?? '-' }}</td>
                                @foreach($cols as $c)
                                    <td>{!! $fmt($c, $r->data[$c] ?? null, $r) !!}</td>
                                @endforeach
                            @endif
                            @if($module === 'form')
                                <td>
                                    @if(!empty($r->data['file_path']))
                                        <button type="button" wire:click="downloadFormFile({{ $r->id }})" class="mod-action-btn" style="color:var(--cbm-blue);">
                                            Download ({{ $r->data['file_name'] ?? 'file' }})
                                        </button>
                                    @else
                                        <span class="mod-subtitle">-</span>
                                    @endif
                                </td>
                            @endif
                            @if($hasDue)
                                <td>
                                    @if($r->due_date)
                                        <span style="display:inline-block;padding:.15rem .55rem;border-radius:999px;font-size:.75rem;font-weight:600;color:{{ $chip[$state][0] }};background:{{ $chip[$state][1] }};">{{ $r->due_date->format('d M Y') }}</span>
                                        @if($label($state))<div class="mod-subtitle" style="color:{{ $chip[$state][0] }};">{{ $label($state) }}</div>@endif
                                    @else
                                        <span class="mod-subtitle">-</span>
                                    @endif
                                </td>
                            @endif
                            @if($employees !== null)
                                @php $emp = $employees[strtoupper(trim((string) ($r->data['nik'] ?? '')))] ?? null; @endphp
                                <td>
                                    @if(! $emp)
                                        <span class="mod-subtitle" title="ID not found in Employee Database">ID not registered</span>
                                    @elseif($emp->contract_type === 'PKWTT')
                                        <span class="mod-subtitle">PKWTT (Permanent)</span>
                                    @else
                                        {!! $dateChip($emp->contract_end, $emp->contractStatus()) !!}
                                    @endif
                                </td>
                                <td>{!! $emp ? $dateChip($emp->passport_expiry, $emp->passportStatus()) : '<span class="mod-subtitle">-</span>' !!}</td>
                                <td>{!! $emp ? $dateChip($emp->id_card_expiry, $emp->idCardStatus()) : '<span class="mod-subtitle">-</span>' !!}</td>
                            @endif
                            @if($canManage)
                                <td style="text-align:right;">
                                    <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                                        <button type="button" wire:click="edit({{ $r->id }})" class="mod-action-btn">Edit</button>
                                        <button type="button" wire:click="delete({{ $r->id }})" wire:confirm="Delete this record?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Delete</button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $colCount }}">
                            <div class="mod-empty">
                                <div class="mod-empty-title">{{ $search || $onlyDue || $divisionFilter || $stationFilter ? 'No matching records found' : 'No records yet' }}</div>
                                <div class="mod-empty-sub">{{ $canManage ? 'Click "Add Record" to begin.' : 'Records will appear once added.' }}</div>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Expandable Card Grid: Registry / Employee Forms --}}
        <div class="mcard-mobile-list" aria-label="Kartu {{ $cfg['label'] }}">
            @forelse($records as $r)
                @php
                    $state = $r->expiryStatus();
                    $rm = $recordMeta[$r->id] ?? [
                        'nik' => '-',
                        'name' => $r->title ?: '-',
                        'division' => $r->division?->name ?? '-',
                        'station' => '-',
                        'position' => '-',
                    ];
                    $regTone = in_array($state, ['expired', 'red'], true) ? 'danger' : ($state === 'yellow' ? 'warn' : 'info');
                    $activeCols = $showEmployeeMeta ? $detailCols : $cols;
                    $emp = $employees !== null ? ($employees[strtoupper(trim((string) ($r->data['nik'] ?? '')))] ?? null) : null;
                @endphp
                <x-mobile.card wire:key="mcard-reg-{{ $r->id }}" :tone="$regTone">
                    <x-slot:eyebrow>
                        @if($showEmployeeMeta)
                            <code>{{ $rm['nik'] }}</code>
                            <span class="mcard-chip">{{ $rm['station'] }}</span>
                        @endif
                        <span>{{ $showEmployeeMeta ? $rm['division'] : ($r->division?->name ?? '-') }}</span>
                    </x-slot:eyebrow>
                    <x-slot:title>{{ $showEmployeeMeta ? $rm['name'] : ($r->title ?: ($r->data[$cols[0] ?? ''] ?? '-')) }}</x-slot:title>
                    <x-slot:subtitle>{{ $showEmployeeMeta ? $rm['position'] : ($r->division?->name ?? '-') }}</x-slot:subtitle>
                    @if($hasDue && $r->due_date)
                        <x-slot:badge>
                            <span style="display:inline-block;padding:.15rem .55rem;border-radius:999px;font-size:.72rem;font-weight:700;color:{{ $chip[$state][0] }};background:{{ $chip[$state][1] }};">
                                {{ $r->due_date->format('d M Y') }}
                            </span>
                        </x-slot:badge>
                    @endif
                    <div class="mcard-dl">
                        @foreach($activeCols as $c)
                            <div class="mcard-kv">
                                <span class="mcard-k">{{ $c === 'airport' ? 'PAS Airport' : $fields[$c][0] }}</span>
                                <span class="mcard-v">{!! $fmt($c, $r->data[$c] ?? null, $r) !!}</span>
                            </div>
                        @endforeach
                        @if($employees !== null)
                            <div class="mcard-kv">
                                <span class="mcard-k">Contract End</span>
                                <span class="mcard-v">
                                    @if(! $emp)
                                        <span class="mod-subtitle">ID not registered</span>
                                    @elseif($emp->contract_type === 'PKWTT')
                                        PKWTT (Permanent)
                                    @else
                                        {!! $dateChip($emp->contract_end, $emp->contractStatus()) !!}
                                    @endif
                                </span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">ID Card</span>
                                <span class="mcard-v">{!! $emp ? $dateChip($emp->id_card_expiry, $emp->idCardStatus()) : '-' !!}</span>
                            </div>
                        @endif
                    </div>
                    @if($canManage || ($module === 'form' && !empty($r->data['file_path'])))
                        <x-slot:actions>
                            @if($module === 'form' && !empty($r->data['file_path']))
                                <button type="button" wire:click="downloadFormFile({{ $r->id }})" class="mod-action-btn" style="color:var(--cbm-blue);">Download File</button>
                            @endif
                            @if($canManage)
                                <button type="button" wire:click="edit({{ $r->id }})" class="mod-action-btn">Edit</button>
                                <button type="button" wire:click="delete({{ $r->id }})" wire:confirm="Delete this record?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                            @endif
                        </x-slot:actions>
                    @endif
                </x-mobile.card>
            @empty
                <div class="mcard-empty">
                    <div class="mod-empty-title">{{ $regHasAnyFilter ? 'Tidak ada data yang cocok' : 'Belum ada data' }}</div>
                    <div class="mod-empty-sub">{{ $canManage ? 'Klik "Add Record" untuk mulai.' : 'Data akan tampil setelah ditambahkan.' }}</div>
                </div>
            @endforelse
        </div>
        <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
            <span>Menampilkan {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} dari {{ number_format($records->total()) }} data</span>
            @if($records->hasPages())
                <div class="mod-pagination" style="padding:0;border:0;">{{ $records->links() }}</div>
            @endif
        </div>
    </div>

    <x-master.modal :show="$isOpen" :title="($recordId ? 'Edit ' : 'Add ').$cfg['label']" submit="save" max-width="40rem">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(14rem,1fr));gap:.75rem 1rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="rg-div">Division *</label>
                <div class="cbm-select-wrap">
                    <select id="rg-div" wire:model="division_id" class="cbm-form-select" @disabled(! $seesAll)>
                        <option value="">Select division</option>
                        @foreach($divisions as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                    </select>
                </div>
                @error('division_id') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            @foreach($fields as $key => $def)
                @if($def[1] !== 'textarea')
                    @if($module === 'training' && $key === 'attendance_status')
                        <div style="grid-column:1/-1;margin-top:.4rem;padding-top:.7rem;border-top:1px solid var(--cbm-divider);font-size:.85rem;font-weight:700;color:var(--cbm-text);display:flex;align-items:center;gap:.4rem;">
                            Attendance Status &amp; Absence Reason
                        </div>
                    @endif
                    <div class="cbm-form-group">
                        <label class="cbm-form-label" for="rg-{{ $key }}">{{ $def[0] }}{{ $def[2] ? ' *' : '' }}</label>
                        @if($def[1] === 'select')
                            <div class="cbm-select-wrap">
                                <select id="rg-{{ $key }}" wire:model="form.{{ $key }}" class="cbm-form-select">
                                    <option value="">-</option>
                                    @foreach($def[3] as $opt)<option value="{{ $opt }}">{{ $opt }}</option>@endforeach
                                </select>
                            </div>
                        @else
                            <input id="rg-{{ $key }}" type="{{ $def[1] === 'number' ? 'number' : ($def[1] === 'date' ? 'date' : 'text') }}" @if($key === 'nik') wire:model.live.debounce.350ms="form.{{ $key }}" @else wire:model="form.{{ $key }}" @endif class="cbm-form-input" @if($def[1] === 'text') maxlength="255" autocomplete="off" @endif>
                        @endif
                        @error('form.'.$key) <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                @endif
            @endforeach
        </div>
        @if($module === 'form')
            <div class="cbm-form-group" style="margin:.75rem 0 0;">
                <label class="cbm-form-label" for="rg-attachment">Form Document File (PDF / Office / Image, max 10 MB)</label>
                @if($existingFilePath)
                    <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.4rem;font-size:.8rem;">
                        <span>Current file: <strong>{{ $existingFileName ?? basename($existingFilePath) }}</strong></span>
                        <button type="button" wire:click="removeAttachment" class="mod-action-btn" style="color:#ef4444;padding:.15rem .45rem;">Remove</button>
                    </div>
                @endif
                <input id="rg-attachment" type="file" wire:model="attachmentFile" class="cbm-form-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.ppt,.pptx,.png,.jpg,.jpeg">
                @error('attachmentFile') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        @endif
        @foreach($fields as $key => $def)
            @if($def[1] === 'textarea')
                <div class="cbm-form-group" style="margin:.75rem 0 0;">
                    <label class="cbm-form-label" for="rg-{{ $key }}">{{ $def[0] }}{{ $def[2] ? ' *' : '' }}</label>
                    <textarea id="rg-{{ $key }}" wire:model="form.{{ $key }}" class="cbm-form-input" rows="3" maxlength="2000"></textarea>
                    @error('form.'.$key) <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            @endif
        @endforeach
    </x-master.modal>

    {{-- Import Modal --}}
    @if($isImportModalOpen)
        <div style="position:fixed;inset:0;background:var(--cbm-overlay-bg, rgba(10, 10, 14, .75));backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;z-index:9999;padding:1rem;">
            <div class="mod-card" style="width:100%;max-width:32rem;padding:1.5rem;box-shadow:0 20px 25px -5px rgba(0,0,0,.5);border:1px solid var(--cbm-divider);background:var(--cbm-surface-high,#2C2B33);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;border-bottom:1px solid var(--cbm-divider);padding-bottom:.75rem;">
                    <div style="font-size:1.1rem;font-weight:700;color:var(--cbm-text);">Import {{ $cfg['label'] }}</div>
                    <button type="button" wire:click="closeImportModal" style="background:none;border:none;color:var(--cbm-text-muted);cursor:pointer;font-size:1.25rem;">✕</button>
                </div>
                <div style="font-size:.85rem;color:var(--cbm-text-muted);margin-bottom:1.2rem;line-height:1.4;">
                    Upload an Excel (.xlsx, .xls) or CSV file. Row 1 must contain column headers matching this module (e.g. <em>{{ implode(', ', array_map(fn($f) => $f[0], array_slice($fields, 0, 4))) }}</em>).
                </div>
                <div class="cbm-form-group" style="margin-bottom:1.2rem;">
                    <label class="cbm-form-label">Select Spreadsheet File</label>
                    <input type="file" wire:model="importFile" class="cbm-form-input" accept=".xlsx,.xls,.csv" style="padding:.5rem;">
                    @error('importFile') <span class="mod-field-error" style="color:#ef4444;font-size:.78rem;margin-top:.25rem;display:block;">{{ $message }}</span> @enderror
                </div>
                <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                    <button type="button" wire:click="closeImportModal" class="mod-btn-outline">Cancel</button>
                    <button type="button" wire:click="importExcel" wire:loading.attr="disabled" class="mod-btn-primary" style="display:inline-flex;align-items:center;gap:.35rem;">
                        <span wire:loading.remove wire:target="importExcel">Start Import</span>
                        <span wire:loading wire:target="importExcel">Processing...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
