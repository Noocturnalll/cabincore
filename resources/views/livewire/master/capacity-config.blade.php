<div>
    <x-master.page-header title="Capacity Settings" subtitle="Pengaturan Master Capacity terpisah untuk 3 divisi: Capacity CBM, Capacity Painting, dan Capacity AIEC." accent="purple" eyebrow="Master Data" />

    <x-flash />

    {{-- 4 Tab Utama (CBM | Painting | AIEC | Unit Kerja & Effective MH) --}}
    <div style="display:flex; gap:.5rem; flex-wrap:wrap; margin-bottom:1.1rem; padding-bottom:.85rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,.08));">
        <button type="button" wire:click="setDivisionTab('cbm')" class="mod-action-btn" style="padding:.5rem 1.05rem; font-size:.84rem; {{ $divisionTab === 'cbm' ? 'background:var(--cbm-blue,#355BF5);color:#fff;border-color:var(--cbm-blue,#355BF5);font-weight:800;' : '' }}">
            Capacity CBM
        </button>
        <button type="button" wire:click="setDivisionTab('painting')" class="mod-action-btn" style="padding:.5rem 1.05rem; font-size:.84rem; {{ $divisionTab === 'painting' ? 'background:var(--cbm-blue,#355BF5);color:#fff;border-color:var(--cbm-blue,#355BF5);font-weight:800;' : '' }}">
            Capacity Painting
        </button>
        <button type="button" wire:click="setDivisionTab('aiec')" class="mod-action-btn" style="padding:.5rem 1.05rem; font-size:.84rem; {{ $divisionTab === 'aiec' ? 'background:var(--cbm-blue,#355BF5);color:#fff;border-color:var(--cbm-blue,#355BF5);font-weight:800;' : '' }}">
            Capacity AIEC
        </button>
        <button type="button" wire:click="setDivisionTab('work_units')" class="mod-action-btn" style="padding:.5rem 1.05rem; font-size:.84rem; {{ $divisionTab === 'work_units' ? 'background:var(--cbm-blue,#355BF5);color:#fff;border-color:var(--cbm-blue,#355BF5);font-weight:800;' : '' }}">
            Unit Kerja &amp; Effective MH
        </button>
    </div>

    @if($divisionTab === 'painting')
        <livewire:master.painting-aiec-capacity forced-tab="painting" :embedded="true" wire:key="cap-master-painting" />
    @elseif($divisionTab === 'aiec')
        <livewire:master.painting-aiec-capacity forced-tab="aiec" :embedded="true" wire:key="cap-master-aiec" />
    @elseif($divisionTab === 'work_units')
        <div class="mod-card mod-card-accent-purple">
            <div class="mod-toolbar" style="flex-wrap:wrap;gap:.75rem;">
                <div>
                    <div style="font-size:1rem;font-weight:800;color:var(--cbm-text);">Effective Days &amp; Effective Hours per Unit Kerja</div>
                    <div class="mod-subtitle" style="margin-top:.15rem;">Atur hari efektif kerja dalam 1 tahun dan jam efektif kerja per hari untuk menghitung kapasitas Available Man-Hours berdasarkan karyawan aktif di Employee Database.</div>
                </div>
                <button type="button" wire:click="saveUnitWorkConfigs" wire:loading.attr="disabled" wire:target="saveUnitWorkConfigs" class="mod-btn-primary">
                    <span wire:loading.remove wire:target="saveUnitWorkConfigs">Simpan Pengaturan Unit Kerja</span>
                    <span wire:loading wire:target="saveUnitWorkConfigs"><span class="cbm-spinner"></span> Menyimpan...</span>
                </button>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>UNIT KERJA (DIVISI)</th>
                            <th style="text-align:center;">KARYAWAN AKTIF</th>
                            <th style="text-align:right;width:11rem;">EFFECTIVE DAYS / THN</th>
                            <th style="text-align:right;width:11rem;">EFFECTIVE HOURS / HARI</th>
                            <th style="text-align:right;">AVAILABLE MH / HARI</th>
                            <th style="text-align:right;">RATA-RATA MH / BULAN</th>
                            <th style="text-align:right;">AVAILABLE MH / TAHUN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $liveTotalMp = 0;
                            $liveTotalDaily = 0.0;
                            $liveTotalMonthly = 0.0;
                            $liveTotalAnnual = 0.0;
                        @endphp
                        @forelse($unitCapacity['units'] as $unit)
                            @php
                                $uid = $unit['id'];
                                $inputDays = (int) ($unitWorkConfigs[$uid]['effective_days_per_year'] ?? $unit['effective_days_per_year']);
                                $inputHours = (float) ($unitWorkConfigs[$uid]['effective_hours_per_day'] ?? $unit['effective_hours_per_day']);
                                $mp = (int) $unit['active_employees'];
                                $dailyMh = round($mp * max(0, $inputHours), 1);
                                $annualMh = round($mp * max(0, $inputDays) * max(0, $inputHours), 1);
                                $monthlyMh = round($annualMh / 12, 1);

                                $liveTotalMp += $mp;
                                $liveTotalDaily += $dailyMh;
                                $liveTotalMonthly += $monthlyMh;
                                $liveTotalAnnual += $annualMh;
                            @endphp
                            <tr wire:key="work-unit-{{ $uid }}">
                                <td><div class="mod-aircraft-name">{{ $unit['name'] }}</div></td>
                                <td style="text-align:center;font-weight:700;">{{ number_format($mp) }}</td>
                                <td style="text-align:right;">
                                    <input type="number" min="1" max="366" step="1" wire:model.live="unitWorkConfigs.{{ $uid }}.effective_days_per_year" class="cbm-form-input" style="max-width:7.5rem;margin-left:auto;text-align:right;" aria-label="Effective days {{ $unit['name'] }}">
                                    @error("unitWorkConfigs.{$uid}.effective_days_per_year") <span class="mod-field-error">{{ $message }}</span> @enderror
                                </td>
                                <td style="text-align:right;">
                                    <input type="number" min="0.5" max="24" step="0.25" wire:model.live="unitWorkConfigs.{{ $uid }}.effective_hours_per_day" class="cbm-form-input" style="max-width:7.5rem;margin-left:auto;text-align:right;" aria-label="Effective hours {{ $unit['name'] }}">
                                    @error("unitWorkConfigs.{$uid}.effective_hours_per_day") <span class="mod-field-error">{{ $message }}</span> @enderror
                                </td>
                                <td style="text-align:right;font-weight:700;color:var(--cbm-blue,#38bdf8);">{{ number_format($dailyMh, 1) }} MH</td>
                                <td style="text-align:right;font-weight:700;">{{ number_format($monthlyMh, 1) }} MH</td>
                                <td style="text-align:right;font-weight:800;color:#10b981;">{{ number_format($annualMh, 1) }} MH</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">Belum ada unit kerja aktif</div>
                                        <div class="mod-empty-sub">Tambahkan unit kerja melalui Master Data &rarr; Divisions.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($unitCapacity['units'] !== [])
                    <tfoot>
                        <tr style="font-weight:800;background:var(--cbm-nav-hover);">
                            <td>TOTAL SELURUH UNIT KERJA</td>
                            <td style="text-align:center;">{{ number_format($liveTotalMp) }}</td>
                            <td colspan="2" style="text-align:right;color:var(--cbm-text-muted);font-weight:600;font-size:.78rem;">Formula: MP Aktif &times; Hari Efektif &times; Jam Efektif</td>
                            <td style="text-align:right;color:var(--cbm-blue,#38bdf8);">{{ number_format($liveTotalDaily, 1) }} MH</td>
                            <td style="text-align:right;">{{ number_format($liveTotalMonthly, 1) }} MH</td>
                            <td style="text-align:right;color:#10b981;">{{ number_format($liveTotalAnnual, 1) }} MH</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
            @if(($unitCapacity['unassigned_active_employees'] ?? 0) > 0)
                <div style="padding:.75rem 1rem;border-top:1px solid var(--cbm-divider);font-size:.8rem;color:#f59e0b;">
                    Catatan: Terdapat <strong>{{ number_format($unitCapacity['unassigned_active_employees']) }}</strong> karyawan aktif di Employee Database yang belum memiliki Unit Kerja / Divisi sehingga belum masuk ke perhitungan Available Man-Hours di atas.
                </div>
            @endif
        </div>
    @else
    <div class="cbm-seg" role="tablist" aria-label="Pengaturan capacity CBM">
        <button type="button" role="tab" wire:click="setTab('stations')" class="cbm-seg-btn {{ $activeTab === 'stations' ? 'active' : '' }}" aria-selected="{{ $activeTab === 'stations' ? 'true' : 'false' }}">Station <span class="cbm-tab-count">{{ $stations->count() }}</span></button>
        <button type="button" role="tab" wire:click="setTab('targets')" class="cbm-seg-btn {{ $activeTab === 'targets' ? 'active' : '' }}" aria-selected="{{ $activeTab === 'targets' ? 'true' : 'false' }}">Target NSRDI</button>
        <button type="button" role="tab" wire:click="setTab('surveillance')" class="cbm-seg-btn {{ $activeTab === 'surveillance' ? 'active' : '' }}" aria-selected="{{ $activeTab === 'surveillance' ? 'true' : 'false' }}">Target Surveillance</button>
    </div>

    @if($activeTab === 'stations')
        <div class="mod-card mod-card-accent-purple">
            <div class="mod-toolbar">
                <div class="mod-meta"><span class="mod-record-count">{{ $stations->count() }} station &middot; urut berdasarkan Order No</span></div>
                <div class="mod-meta">
                    <button type="button" wire:click="createStation" class="mod-btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/></svg>
                        Tambah Station
                    </button>
                </div>
            </div>

            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr><th>NO</th><th>KH REGION</th><th>GROUP</th><th>STA</th><th>CODE STORE</th><th>HOURS</th><th style="text-align:center;">DAY</th><th style="text-align:center;">NIGHT</th><th style="text-align:right;">ACTION</th></tr>
                    </thead>
                    <tbody>
                        @forelse($stations as $s)
                            <tr wire:key="station-{{ $s->id }}">
                                <td>{{ $s->order_no }}</td>
                                <td style="font-weight:800;">{{ $s->kh_region }}</td>
                                <td>{{ $s->group_type }}</td>
                                <td><div class="mod-aircraft-name">{{ $s->station_code }}</div></td>
                                <td>{{ $s->code_store }}</td>
                                <td>{{ $s->working_hours }}</td>
                                <td style="text-align:center;">{{ $s->tech_day ?? '-' }}</td>
                                <td style="text-align:center;">{{ $s->tech_night ?? '-' }}</td>
                                <td style="text-align:right;">
                                    <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                                        <button type="button" wire:click="editStation({{ $s->id }})" class="mod-action-btn">Edit</button>
                                        <button type="button" wire:click="deleteStation({{ $s->id }})" wire:confirm="Hapus station {{ $s->station_code }} dari daftar capacity?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9"><div class="mod-empty"><div class="mod-empty-title">Belum ada station</div><div class="mod-empty-sub">Klik "Tambah Station" untuk mulai.</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-master.modal :show="$isModalOpen" :title="$station_id ? 'Edit Station' : 'Tambah Station'" subtitle="Muncul di tabel Capacity Management." submit="saveStation" close="closeModal" max-width="40rem">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:1rem;">
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="cs-order">Order No</label>
                    <input id="cs-order" type="number" min="0" wire:model="order_no" class="cbm-form-input">
                    @error('order_no') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="cs-kh">KH Region *</label>
                    <input id="cs-kh" type="text" wire:model="kh_region" class="cbm-form-input" placeholder="KH-1">
                    @error('kh_region') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="cs-group">Group</label>
                    <input id="cs-group" type="text" wire:model="group_type" class="cbm-form-input" placeholder="A">
                    @error('group_type') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="cs-sta">Station *</label>
                    <div class="cbm-select-wrap">
                        <select id="cs-sta" wire:model="station_code" class="cbm-form-select">
                            <option value="">-- Pilih station --</option>
                            @if($station_code && ! $airports->contains('kode', $station_code))
                                <option value="{{ $station_code }}">{{ $station_code }} (tidak ada di master bandara)</option>
                            @endif
                            @foreach($airports as $airport)<option value="{{ $airport->kode }}">{{ $airport->kode }} - {{ $airport->nama }}</option>@endforeach
                        </select>
                    </div>
                    @error('station_code') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="cs-store">Code Store</label>
                    <input id="cs-store" type="text" wire:model="code_store" class="cbm-form-input" placeholder="K1, K22">
                    @error('code_store') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="cs-hours">Working Hours</label>
                    <input id="cs-hours" type="text" wire:model="working_hours" class="cbm-form-input" placeholder="19.00-07.00">
                    @error('working_hours') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group" style="margin-bottom:0;">
                    <label class="cbm-form-label" for="cs-day">Teknisi Day</label>
                    <input id="cs-day" type="number" min="0" wire:model="tech_day" class="cbm-form-input">
                    @error('tech_day') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group" style="margin-bottom:0;">
                    <label class="cbm-form-label" for="cs-night">Teknisi Night</label>
                    <input id="cs-night" type="number" min="0" wire:model="tech_night" class="cbm-form-input">
                    @error('tech_night') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            </div>
        </x-master.modal>
    @elseif($activeTab === 'targets')
        <div class="mod-card mod-card-accent-purple" style="max-width:36rem;padding:1.5rem;">
            <h3 style="font-size:1rem;font-weight:800;color:var(--cbm-text);margin-bottom:.25rem;">NSRDI Closed Target per Airline</h3>
            <p style="font-size:.8125rem;color:var(--cbm-text-muted);margin-bottom:1.25rem;line-height:1.6;">Jumlah NSRDI yang harus ditutup per hari. Dipakai oleh kartu target di halaman Capacity Management.</p>
            <form wire:submit="updateTargets">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(9rem,1fr));gap:1rem;">
                    @foreach(['jt' => 'JT (Lion)', 'iu' => 'IU (Super Air Jet)', 'id' => 'ID (Batik)', 'iw' => 'IW (Wings Air)'] as $key => $label)
                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="tg-{{ $key }}">{{ $label }}</label>
                            <input id="tg-{{ $key }}" type="number" min="0" wire:model="target_{{ $key }}" class="cbm-form-input">
                            @error('target_'.$key) <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="updateTargets">
                    <span wire:loading.remove wire:target="updateTargets">Simpan Target</span>
                    <span wire:loading wire:target="updateTargets"><span class="cbm-spinner"></span> Menyimpan...</span>
                </button>
            </form>
        </div>
    @elseif($activeTab === 'surveillance')
        <div class="mod-card mod-card-accent-purple" style="max-width:40rem;padding:1.5rem;">
            <h3 style="font-size:1rem;font-weight:800;color:var(--cbm-text);margin-bottom:.25rem;">Target AC Surveillance per Bulan (ACSC)</h3>
            <p style="font-size:.8125rem;color:var(--cbm-text-muted);margin-bottom:1.25rem;line-height:1.6;">Target jumlah pesawat yang harus disurvei (ACSC) per bulan untuk masing-masing operator (AOC). Nilai ini dipakai di modul AC Surveillance untuk menghitung capaian bulanan dan kuartalan.</p>
            
            <form wire:submit="updateSurveillanceTargets">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(9.5rem,1fr));gap:1rem;margin-bottom:1.25rem;">
                    <div class="cbm-form-group">
                        <label class="cbm-form-label" for="surv-id">ID (Batik Air)</label>
                        <input id="surv-id" type="number" min="0" wire:model="target_surv_id" class="cbm-form-input">
                        @error('target_surv_id') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="cbm-form-group">
                        <label class="cbm-form-label" for="surv-jt">JT (Lion Air)</label>
                        <input id="surv-jt" type="number" min="0" wire:model="target_surv_jt" class="cbm-form-input">
                        @error('target_surv_jt') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="cbm-form-group">
                        <label class="cbm-form-label" for="surv-iu">IU (Super Air Jet)</label>
                        <input id="surv-iu" type="number" min="0" wire:model="target_surv_iu" class="cbm-form-input">
                        @error('target_surv_iu') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="cbm-form-group">
                        <label class="cbm-form-label" for="surv-iw">IW (Wings Air)</label>
                        <input id="surv-iw" type="number" min="0" wire:model="target_surv_iw" class="cbm-form-input">
                        @error('target_surv_iw') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Summary Metrics --}}
                @php
                    $totMonth = (int)$target_surv_id + (int)$target_surv_jt + (int)$target_surv_iu + (int)$target_surv_iw;
                    $totQuarter = $totMonth * 3;
                    $totYear = $totMonth * 12;
                @endphp
                <div style="display:grid;grid-template-columns:repeat(3, 1fr);gap:0.75rem;background:var(--cbm-input-bg, #1e2a40);border:1px solid var(--cbm-card-border);border-radius:0.5rem;padding:0.85rem;margin-bottom:1.25rem;text-align:center;">
                    <div>
                        <div style="font-size:0.68rem;font-weight:700;color:var(--cbm-text-muted);text-transform:uppercase;">TOTAL PER BULAN</div>
                        <div style="font-size:1.35rem;font-weight:800;color:#10b981;margin-top:0.2rem;">{{ $totMonth }} <span style="font-size:0.75rem;color:var(--cbm-text-muted);">A/C</span></div>
                    </div>
                    <div>
                        <div style="font-size:0.68rem;font-weight:700;color:var(--cbm-text-muted);text-transform:uppercase;">TOTAL PER KUARTAL</div>
                        <div style="font-size:1.35rem;font-weight:800;color:#38bdf8;margin-top:0.2rem;">{{ $totQuarter }} <span style="font-size:0.75rem;color:var(--cbm-text-muted);">A/C</span></div>
                    </div>
                    <div>
                        <div style="font-size:0.68rem;font-weight:700;color:var(--cbm-text-muted);text-transform:uppercase;">TOTAL PER TAHUN</div>
                        <div style="font-size:1.35rem;font-weight:800;color:#f59e0b;margin-top:0.2rem;">{{ $totYear }} <span style="font-size:0.75rem;color:var(--cbm-text-muted);">A/C</span></div>
                    </div>
                </div>

                <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="updateSurveillanceTargets">
                    <span wire:loading.remove wire:target="updateSurveillanceTargets">Simpan Target Surveillance</span>
                    <span wire:loading wire:target="updateSurveillanceTargets"><span class="cbm-spinner"></span> Menyimpan...</span>
                </button>
            </form>
        </div>
    @endif
    @endif
</div>
