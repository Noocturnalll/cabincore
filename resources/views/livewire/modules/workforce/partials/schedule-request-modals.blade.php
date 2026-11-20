{{-- Create / Edit Request Modal --}}
@if($showRequestModal)
    @php
        $fixedMod = $fixedModuleType ?? null;
        $needle = strtoupper(trim($reqEmpSearch));
        $filteredDir = collect($employeeDirectory ?? [])->filter(function (array $e) use ($needle): bool {
            if ($needle === '') {
                return true;
            }

            return str_contains(strtoupper($e['nik']), $needle) || str_contains(strtoupper($e['name']), $needle) || str_contains(strtoupper($e['station']), $needle);
        })->take(100);
        $catList = ($categoriesByModule[$reqModuleType] ?? $categories ?? []);
        $courseOpts = method_exists($this, 'trainingCourseOptions') ? $this->trainingCourseOptions() : collect();
        $sessionOpts = method_exists($this, 'bookableSessionOptions') ? $this->bookableSessionOptions() : collect();
        $conflictPreview = method_exists($this, 'currentRequestConflictPreview') ? $this->currentRequestConflictPreview() : ['ok' => true, 'has_hard_block' => false, 'has_station_block' => false, 'cohort_warnings' => []];
        $canApprove = method_exists($this, 'canApproveWorkforce') ? $this->canApproveWorkforce() : false;
    @endphp
    <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" x-data x-on:keydown.escape.window="$wire.closeRequestModal()" wire:click.self="closeRequestModal">
        <div class="wf-modal" style="overscroll-behavior:contain;" role="dialog" aria-modal="true" aria-labelledby="wf-req-modal-title">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                <div>
                    <h3 id="wf-req-modal-title" style="margin:0;font-size:1.05rem;font-weight:800;">
                        {{ $editingRequestId ? 'Edit Schedule Request' : 'Submit Schedule Change Request' }}
                    </h3>
                    <div class="mod-subtitle">
                        Target roster code: <strong>{{ \App\Models\RosterScheduleRequest::MODULE_TARGET_CODES[$reqModuleType] ?? 'TR' }}</strong>
                        @if($editingRequestId) · Editing resets status to Pending Approval @endif
                    </div>
                </div>
                <button type="button" wire:click="closeRequestModal" class="wf-btn" aria-label="Close modal">&times;</button>
            </div>

            <form wire:submit="saveScheduleRequest" style="display:flex;flex-direction:column;gap:.75rem;">
                @if(!$fixedMod)
                    <div>
                        <label class="cbm-form-label" for="wf-req-module">Request Type</label>
                        <select id="wf-req-module" wire:model.live="reqModuleType" class="cbm-form-select" @disabled($editingRequestId !== null)>
                            <option value="training">Training (TR)</option>
                            <option value="spd">Official Travel / SPD (SPD)</option>
                            <option value="assessment">Assessment (ASM)</option>
                        </select>
                    </div>
                @endif

                @if($reqModuleType === 'training' && ($courseOpts->isNotEmpty() || $sessionOpts->isNotEmpty()))
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="wf-req-course">Training Course</label>
                            <select id="wf-req-course" wire:model.live="reqTrainingCourseId" class="cbm-form-select">
                                <option value="">-- Custom / Other Training --</option>
                                @foreach($courseOpts as $co)
                                    <option value="{{ $co->id }}">{{ $co->code ? "[{$co->code}] " : '' }}{{ $co->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="wf-req-session">Available Batch / Slot (Optional)</label>
                            <select id="wf-req-session" wire:model.live="reqTrainingSessionId" class="cbm-form-select">
                                <option value="">-- Manual Date Range --</option>
                                @foreach($sessionOpts as $so)
                                    <option value="{{ $so->id }}">
                                        {{ $so->session_code }} · {{ $so->start_date->format('d M') }}–{{ $so->end_date->format('d M') }} ({{ $so->host_station }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif

                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.25rem;flex-wrap:wrap;gap:.35rem;">
                        <label class="cbm-form-label" for="wf-req-emp-search" style="margin:0;">
                            Pilih Peserta (Bisa pilih 4–5+ orang sekaligus) * ({{ count($reqSelectedNiks) }} dipilih)
                        </label>
                        <input id="wf-req-emp-search" type="search" wire:model.live.debounce.200ms="reqEmpSearch" class="cbm-form-input" style="max-width:15rem;padding:.25rem .55rem;font-size:.76rem;" placeholder="Cari ID, Nama, atau Station...">
                    </div>
                    <div class="wf-emp-list">
                        @forelse($filteredDir as $emp)
                            @php $picked = in_array($emp['nik'], $reqSelectedNiks, true); @endphp
                            <div wire:click="toggleNikSelection('{{ $emp['nik'] }}')" class="wf-emp-item {{ $picked ? 'selected' : '' }}">
                                <div style="display:flex;align-items:center;gap:.45rem;">
                                    <input type="checkbox" @checked($picked) style="pointer-events:none;">
                                    <strong>{{ $emp['name'] }}</strong>
                                    <span class="mod-subtitle">· {{ $emp['nik'] }}</span>
                                </div>
                                <div style="display:flex;align-items:center;gap:.4rem;">
                                    <span class="mod-subtitle">{{ $emp['station'] }} {{ $emp['team'] ? '· '.$emp['team'] : '' }}</span>
                                    <span class="wf-badge {{ $picked ? 'wf-badge-approved' : 'wf-badge-cancelled' }}">{{ $picked ? 'Terpilih' : 'Pilih' }}</span>
                                </div>
                            </div>
                        @empty
                            <div style="padding:.75rem;text-align:center;" class="mod-subtitle">No matching employees</div>
                        @endforelse
                    </div>
                    @error('reqSelectedNiks') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                    <div>
                        <label class="cbm-form-label" for="wf-req-start">Tanggal Mulai *</label>
                        <input id="wf-req-start" type="date" wire:model.live="reqStartDate" class="cbm-form-input" required>
                        @error('reqStartDate') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="cbm-form-label" for="wf-req-end">Tanggal Selesai *</label>
                        <input id="wf-req-end" type="date" wire:model.live="reqEndDate" class="cbm-form-input" required>
                        @error('reqEndDate') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:{{ $reqModuleType === 'training' ? '1fr 1fr 1.2fr' : '1fr 1fr' }};gap:.65rem;">
                    <div>
                        <label class="cbm-form-label" for="wf-req-start-time">Jam Mulai</label>
                        <input id="wf-req-start-time" type="time" wire:model="reqStartTime" class="cbm-form-input">
                    </div>
                    <div>
                        <label class="cbm-form-label" for="wf-req-end-time">Jam Selesai</label>
                        <input id="wf-req-end-time" type="time" wire:model="reqEndTime" class="cbm-form-input">
                    </div>
                    @if($reqModuleType === 'training')
                        <div>
                            <label class="cbm-form-label" for="wf-req-cert-exp">Masa Expired Baru</label>
                            <input id="wf-req-cert-exp" type="date" wire:model="reqCertificateExpiryDate" class="cbm-form-input">
                        </div>
                    @endif
                </div>

                {{-- Live Anti-Overlap & Quorum Alert Banner --}}
                @error('training_conflict')
                    <div style="padding:.65rem .8rem;border-radius:.65rem;border:1px solid #dc2626;background:rgba(220,38,38,.09);color:#991b1b;font-size:.82rem;">
                        <strong>Conflict Detected:</strong> {{ $message }}
                    </div>
                @enderror

                @if(!$conflictPreview['ok'] || !empty($conflictPreview['cohort_warnings']))
                    <div style="padding:.65rem .8rem;border-radius:.65rem;border:1px solid {{ $conflictPreview['has_hard_block'] ? '#dc2626' : '#d97706' }};background:{{ $conflictPreview['has_hard_block'] ? 'rgba(220,38,38,.08)' : 'rgba(217,119,6,.08)' }};font-size:.8rem;">
                        <div style="font-weight:700;margin-bottom:.25rem;">
                            {{ $conflictPreview['has_hard_block'] ? 'Personal Schedule Conflict' : ($conflictPreview['has_station_block'] ? 'Station Quorum Alert' : 'Cohort Notice') }}
                        </div>
                        @if(!empty($conflictPreview['summary_message']))
                            <div>{{ $conflictPreview['summary_message'] }}</div>
                        @endif
                        @foreach(($conflictPreview['cohort_warnings'] ?? []) as $cw)
                            <div style="margin-top:.2rem;">{{ $cw }}</div>
                        @endforeach
                        @if($conflictPreview['has_station_block'] && !$conflictPreview['has_hard_block'] && $canApprove && $reqModuleType === 'training')
                            <div style="margin-top:.5rem;">
                                <label class="cbm-form-label" for="wf-req-override" style="font-size:.76rem;">Approver Override Reason (Optional)</label>
                                <input id="wf-req-override" type="text" wire:model="reqConflictOverrideReason" class="cbm-form-input" placeholder="Official operational reason if station quorum override is required...">
                            </div>
                        @endif
                    </div>
                @endif

                <div>
                    <label class="cbm-form-label" for="wf-req-title">Title / Activity Name *</label>
                    <input id="wf-req-title" type="text" wire:model="reqTitle" class="cbm-form-input" placeholder="e.g. Human Factors Recurrent / Station Support SUB / Internal Competency Audit" required>
                    @error('reqTitle') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                    <div>
                        <label class="cbm-form-label" for="wf-req-cat">Category</label>
                        <select id="wf-req-cat" wire:model="reqCategory" class="cbm-form-select">
                            <option value="">-- Select Category --</option>
                            @foreach($catList as $catOpt)
                                <option value="{{ $catOpt }}">{{ $catOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="cbm-form-label" for="wf-req-loc">{{ $reqModuleType === 'spd' ? 'Destination Station / City' : 'Location / Destination' }}</label>
                        <input id="wf-req-loc" type="text" wire:model="reqLocation" class="cbm-form-input" placeholder="e.g. Batam / CGK / SUB">
                    </div>
                </div>

                @if($reqModuleType === 'spd')
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="wf-req-origin">Origin Station</label>
                            <input id="wf-req-origin" type="text" wire:model="reqOriginStation" class="cbm-form-input" placeholder="e.g. CGK (auto from home station)">
                            @error('reqOriginStation') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label" for="wf-req-transport">Transport Mode</label>
                            <select id="wf-req-transport" wire:model="reqTransportMode" class="cbm-form-select">
                                <option value="">-- Select Transport Mode --</option>
                                @foreach(\App\Models\RosterScheduleRequest::SPD_TRANSPORT_MODES as $modeOpt)
                                    <option value="{{ $modeOpt }}">{{ $modeOpt }}</option>
                                @endforeach
                            </select>
                            @error('reqTransportMode') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                @endif

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                    <div>
                        <label class="cbm-form-label" for="wf-req-station">Station Override (Optional)</label>
                        <input id="wf-req-station" type="text" wire:model="reqStation" class="cbm-form-input" placeholder="Auto from employee profile" {{ $seesAllStations ? '' : 'readonly' }}>
                    </div>
                    <div>
                        <label class="cbm-form-label" for="wf-req-ref">Reference / Document No.</label>
                        <input id="wf-req-ref" type="text" wire:model="reqReferenceNo" class="cbm-form-input" placeholder="e.g. SPD-019/XI/2026">
                    </div>
                </div>

                <div>
                    <label class="cbm-form-label" for="wf-req-notes">Notes</label>
                    <textarea id="wf-req-notes" wire:model="reqNotes" rows="2" class="cbm-form-input" placeholder="Additional remarks for approver..."></textarea>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:.25rem;">
                    <button type="button" wire:click="closeRequestModal" class="wf-btn">Cancel</button>
                    <button type="submit" class="wf-btn wf-btn-primary">Submit for Approval</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- Decision Modal (Approve / Reject / Cancel) --}}
@if($showDecisionModal)
    @php
        $actionTitle = match ($decisionAction) {
            'approve' => 'Approve Schedule Request',
            'reject' => 'Reject Schedule Request',
            default => 'Cancel Schedule Request',
        };
        $decConflict = method_exists($this, 'decisionConflictPreview') ? $this->decisionConflictPreview() : null;
    @endphp
    <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" x-data x-on:keydown.escape.window="$wire.closeDecisionModal()" wire:click.self="closeDecisionModal">
        <div class="wf-modal" style="max-width:32rem;overscroll-behavior:contain;" role="dialog" aria-modal="true" aria-labelledby="wf-dec-modal-title">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                <h3 id="wf-dec-modal-title" style="margin:0;font-size:1rem;font-weight:800;">{{ $actionTitle }}</h3>
                <button type="button" wire:click="closeDecisionModal" class="wf-btn" aria-label="Close dialog">&times;</button>
            </div>
            <form wire:submit="confirmDecision" style="display:flex;flex-direction:column;gap:.75rem;">
                @error('training_conflict')
                    <div style="padding:.6rem .75rem;border-radius:.6rem;border:1px solid #dc2626;background:rgba(220,38,38,.09);color:#991b1b;font-size:.82rem;">
                        <strong>Conflict Alert:</strong> {{ $message }}
                    </div>
                @enderror

                @if($decisionAction === 'approve' && $decConflict && !$decConflict['ok'])
                    <div style="padding:.6rem .75rem;border-radius:.6rem;border:1px solid {{ $decConflict['has_hard_block'] ? '#dc2626' : '#d97706' }};background:{{ $decConflict['has_hard_block'] ? 'rgba(220,38,38,.08)' : 'rgba(217,119,6,.08)' }};font-size:.8rem;">
                        <strong>{{ $decConflict['has_hard_block'] ? 'Hard Schedule Collision' : 'Station Quorum Exceeded' }}</strong>
                        <div style="margin-top:.2rem;">{{ $decConflict['summary_message'] }}</div>
                    </div>
                    @if($decConflict['has_station_block'] && !$decConflict['has_hard_block'])
                        <div>
                            <label class="cbm-form-label" for="wf-dec-override">Conflict Override Reason (Required to Override)</label>
                            <input id="wf-dec-override" type="text" wire:model="decisionOverrideReason" class="cbm-form-input" placeholder="Official operational reason for overriding station quorum...">
                        </div>
                    @endif
                @endif

                <div>
                    <label class="cbm-form-label" for="wf-dec-notes">Decision Notes (Optional)</label>
                    <textarea id="wf-dec-notes" wire:model="decisionNotes" rows="3" class="cbm-form-input" placeholder="Enter approval or rejection notes..."></textarea>
                </div>
                <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                    <button type="button" wire:click="closeDecisionModal" class="wf-btn">Close</button>
                    <button type="submit" class="wf-btn {{ $decisionAction === 'approve' ? 'wf-btn-success' : ($decisionAction === 'reject' ? 'wf-btn-danger' : 'wf-btn-warn') }}">
                        Confirm
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

