<?php

namespace App\Livewire\Modules\DailyReport;

use App\Exports\DailyReportDayExport;
use App\Exports\SpecialistProjectExport;
use App\Livewire\Traits\WithLogTable;
use App\Models\AircraftCleaning;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\SheetSyncLog;
use App\Models\WoLog;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Dja\CodReportService;
use App\Services\Dja\DailyReportArchiver;
use App\Services\Dja\LocalLogDeletionService;
use App\Services\TelegramService;
use App\Services\WhatsAppService;
use App\Support\CmlKind;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use WithLogTable, WithPagination;

    public $activeTab = 'summary';

    public string $sourceFilter = 'all';

    public string $cmlKindFilter = 'all';

    public string $anomalyFilter = 'all';

    public array $selectedLogs = [];

    public $search = '';

    public $dateFilter = '';

    public $showCodModal = false;

    public $codReportDate = '';

    public $codReportText = '';

    public $waGroups = [];

    public $selectedWaGroups = [];

    public $manualWaTarget = '';

    public const DEFAULT_WA_GROUP_TOKEN = '__DEFAULT_COD_GROUP__';

    public $telegramChatId = '';

    public $feedbackDate = '';

    public $feedbackFilter = 'all';

    public $feedbackSearch = '';

    public function mount()
    {
        if (filled(config('services.whatsapp.report_group'))) {
            $this->waGroups[] = [
                'id' => self::DEFAULT_WA_GROUP_TOKEN,
                'name' => 'Grup Default COD',
            ];
            $this->selectedWaGroups[] = self::DEFAULT_WA_GROUP_TOKEN;
        }
    }

    public function setCodReportDate(string $preset): void
    {
        if ($preset === 'yesterday') {
            $this->codReportDate = now()->subDay()->format('Y-m-d');
        } elseif ($preset === 'today') {
            $this->codReportDate = now()->format('Y-m-d');
        }
        $this->generateCodReport($this->codReportDate);
    }

    public function updatedCodReportDate(): void
    {
        $this->generateCodReport($this->codReportDate);
    }

    public function setFeedbackDate(string $preset): void
    {
        if ($preset === 'yesterday') {
            $this->feedbackDate = now()->subDay()->format('Y-m-d');
        } elseif ($preset === 'today') {
            $this->feedbackDate = now()->format('Y-m-d');
        }
    }

    public function setTab($tab): void
    {
        $map = [
            'dja-wo' => ['tab' => 'wo', 'source' => 'dja'],
            'unplanned-wo' => ['tab' => 'wo', 'source' => 'unplanned'],
            'dja-dmi' => ['tab' => 'dmi', 'source' => 'dja'],
            'unplanned-dmi' => ['tab' => 'dmi', 'source' => 'unplanned'],
            'dja-nsrdi' => ['tab' => 'nsrdi', 'source' => 'dja'],
            'unplanned-nsrdi' => ['tab' => 'nsrdi', 'source' => 'unplanned'],
            'cml' => ['tab' => 'cml', 'kind' => 'CML'],
            'dbi' => ['tab' => 'cml', 'kind' => 'DBI'],
        ];

        if (isset($map[$tab])) {
            $this->activeTab = $map[$tab]['tab'];
            if (isset($map[$tab]['source'])) {
                $this->sourceFilter = $map[$tab]['source'];
            }
            if (isset($map[$tab]['kind'])) {
                $this->cmlKindFilter = $map[$tab]['kind'];
            }
        } else {
            $this->activeTab = $tab;
        }

        $this->selectedLogs = [];
        $this->resetPage();
    }

    public function setSourceFilter(string $source): void
    {
        $this->sourceFilter = in_array($source, ['all', 'dja', 'unplanned'], true) ? $source : 'all';
        $this->selectedLogs = [];
        $this->resetPage();
    }

    public function setCmlKindFilter(string $kind): void
    {
        $this->cmlKindFilter = in_array($kind, ['all', 'CML', 'DBI'], true) ? $kind : 'all';
        $this->selectedLogs = [];
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->selectedLogs = [];
        $this->resetPage();
    }

    public function updatedDateFilter(): void
    {
        $this->selectedLogs = [];
        $this->resetPage();
    }

    public function deleteLog(string $kind, int $id, LocalLogDeletionService $deletionService): void
    {
        $modelClass = match (strtolower(trim($kind))) {
            'wo' => WoLog::class,
            'dmi' => DmiLog::class,
            'nsrdi' => NsrdiLog::class,
            'cml', 'afml' => CmlLog::class,
            default => null,
        };
        abort_if($modelClass === null, 404);

        $deleted = $deletionService->deleteLog($modelClass::findOrFail($id), 'daily_report_cbm', auth()->user());
        $this->selectedLogs = array_values(array_filter(
            $this->selectedLogs,
            static fn ($selectedId): bool => (int) $selectedId !== $id
        ));

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$deleted['kind']} {$deleted['doc_no']} dihapus dari database lokal (GSS R01 tidak berubah).",
        ]);
    }

    public function deleteSelectedLogs(LocalLogDeletionService $deletionService): void
    {
        $modelClass = match ($this->activeTab) {
            'wo', 'dja-wo', 'unplanned-wo' => WoLog::class,
            'dmi', 'dja-dmi', 'unplanned-dmi' => DmiLog::class,
            'nsrdi', 'dja-nsrdi', 'unplanned-nsrdi' => NsrdiLog::class,
            'cml', 'dbi', 'afml' => CmlLog::class,
            default => null,
        };
        if ($modelClass === null || empty($this->selectedLogs)) {
            return;
        }

        $count = $deletionService->deleteMany($modelClass, $this->selectedLogs, 'daily_report_cbm', auth()->user());
        $this->selectedLogs = [];

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$count} data terpilih dihapus dari database lokal (GSS R01 tidak berubah).",
        ]);
    }

    public function setAnomalyFilter(string $filter): void
    {
        $this->anomalyFilter = in_array($filter, ['all', 'duplicate', 'open_held'], true) ? $filter : 'all';
        $this->resetPage();
    }

    public function dismissAnomaly(int $id): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);
        ModulePermissionService::authorizeManage($user, 'daily_report_cbm');

        SheetSyncLog::where('id', $id)
            ->where('direction', 'import')
            ->whereIn('event', ['duplicate', 'open_held'])
            ->whereNull('resolved_at')
            ->update(['resolved_at' => now()]);
    }

    public function updatedFeedbackFilter(): void
    {
        $this->resetPage();
    }

    public function updatedFeedbackSearch(): void
    {
        $this->resetPage();
    }

    public function refreshRealtime(): void
    {
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => 'Data Daily Report & Feedback Station berhasil ditarik secara real-time!',
        ]);
    }

    public function openWaModal(): void
    {
        RbacTierService::authorizeWrite(auth()->user());
        $date = $this->dateFilter ?: CodReportService::getDefaultOperationalDate();
        $this->dispatch('open-wa-report-modal',
            module: 'cbm',
            startDate: $date,
            endDate: $date,
            station: null
        );
    }

    public function generateCodReport(?string $targetDate = null)
    {
        RbacTierService::authorizeWrite(auth()->user());
        $codService = app(CodReportService::class);
        $this->codReportDate = $targetDate ?: ($this->codReportDate ?: ($this->dateFilter ?: CodReportService::getDefaultOperationalDate()));
        $this->codReportText = $codService->generateReportText($this->codReportDate);
        $this->showCodModal = true;

        // Auto-fetch WhatsApp groups if list is still default
        if (count($this->waGroups) <= 1) {
            $waService = app(WhatsAppService::class);
            $fetched = $waService->getGroups();
            if (! empty($fetched)) {
                $existingIds = collect($this->waGroups)->pluck('id')->all();
                foreach ($fetched as $g) {
                    if (! in_array($g['id'], $existingIds, true)) {
                        $this->waGroups[] = $g;
                    }
                }
            }
        }
    }

    public function loadWhatsAppGroups()
    {
        RbacTierService::authorizeWrite(auth()->user());
        $waService = app(WhatsAppService::class);
        $groups = $waService->getGroups();

        if (! empty($groups)) {
            $existingIds = collect($this->waGroups)->pluck('id')->all();
            foreach ($groups as $g) {
                if (! in_array($g['id'], $existingIds, true)) {
                    $this->waGroups[] = $g;
                }
            }
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Berhasil memuat '.count($groups).' grup dari WhatsApp!']);
        } else {
            $status = $waService->getStatus();
            if (! $status['ready']) {
                $this->dispatch('notify', ['icon' => 'warning', 'message' => 'WhatsApp bot belum terhubung: '.$status['message']]);
            } else {
                $this->dispatch('notify', ['icon' => 'info', 'message' => 'Tidak ada grup baru yang ditemukan di akun WhatsApp.']);
            }
        }
    }

    public function addManualWaTarget()
    {
        RbacTierService::authorizeWrite(auth()->user());
        $target = trim($this->manualWaTarget);
        if (! $target) {
            return;
        }

        $existing = collect($this->waGroups)->firstWhere('id', $target);
        if (! $existing) {
            $this->waGroups[] = [
                'id' => $target,
                'name' => 'Target: '.$target,
            ];
        }

        if (! in_array($target, $this->selectedWaGroups, true)) {
            $this->selectedWaGroups[] = $target;
        }

        $this->manualWaTarget = '';
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Target '{$target}' ditambahkan ke pilihan!"]);
    }

    public function toggleSelectAllWaGroups()
    {
        RbacTierService::authorizeWrite(auth()->user());
        $allIds = collect($this->waGroups)->pluck('id')->all();
        if (count($this->selectedWaGroups) === count($allIds)) {
            $this->selectedWaGroups = [];
        } else {
            $this->selectedWaGroups = $allIds;
        }
    }

    public function sendCodReportToSelectedGroups()
    {
        RbacTierService::authorizeWrite(auth()->user());
        if (empty($this->selectedWaGroups)) {
            $this->dispatch('notify', ['icon' => 'warning', 'message' => 'Silakan pilih minimal 1 grup WhatsApp tujuan!']);

            return;
        }

        $waService = app(WhatsAppService::class);
        $defaultGroup = (string) config('services.whatsapp.report_group', '');
        $success = 0;
        $failed = 0;

        foreach ($this->selectedWaGroups as $targetId) {
            $resolvedTarget = $targetId === self::DEFAULT_WA_GROUP_TOKEN ? $defaultGroup : (string) $targetId;
            if ($resolvedTarget === '') {
                $failed++;

                continue;
            }
            $sent = $waService->sendMessage($resolvedTarget, $this->codReportText);
            if ($sent) {
                $success++;
            } else {
                $failed++;
            }
        }

        if ($success > 0 && $failed === 0) {
            $this->dispatch('notify', [
                'icon' => 'success',
                'message' => "Laporan COD berhasil dikirim ke {$success} grup WhatsApp!",
            ]);
        } elseif ($success > 0 && $failed > 0) {
            $this->dispatch('notify', [
                'icon' => 'warning',
                'message' => "Terkirim ke {$success} grup, gagal pada {$failed} grup.",
            ]);
        } else {
            $this->dispatch('notify', [
                'icon' => 'error',
                'message' => 'Gagal mengirim laporan ke WhatsApp. Pastikan gateway WhatsApp aktif dan terhubung.',
            ]);
        }
    }

    public function sendCodReportViaTelegram()
    {
        RbacTierService::authorizeWrite(auth()->user());
        $teleService = app(TelegramService::class);
        $chatId = trim((string) $this->telegramChatId) ?: config('services.telegram.chat_id');
        $sent = $teleService->sendMessage($chatId, $this->codReportText);
        if ($sent) {
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Laporan COD berhasil dikirim ke Telegram!']);
        } else {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Gagal mengirim ke Telegram. Pastikan integrasi bot Telegram telah dikonfigurasi di server.']);
        }
    }

    public function exportExcel()
    {
        $search = property_exists($this, 'search') ? $this->search : '';
        $dateFilter = property_exists($this, 'dateFilter') ? $this->dateFilter : '';
        $activeTab = property_exists($this, 'activeTab') ? $this->activeTab : '';

        // the whole day in one workbook (DJA, Unplanned, CML, DBI, each with its pivot, plus the advanced pivots)
        $export = new DailyReportDayExport($dateFilter, $search);

        return Excel::download(
            $export,
            'Daily Report '.$export->date().'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function render()
    {
        $user = auth()->user();
        $allowedStations = CbmStation::operationalStationsForUser($user);
        $logs = [];
        $cmlBreakdown = [
            'transit_check' => 0,
            'dbi' => 0,
            'defect_cml' => 0,
            'afml' => 0,
            'total' => 0,
        ];
        $activeDate = now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDays(1)->format('Y-m-d');
        $maxReportDate = now()->format('Y-m-d');

        switch ($this->activeTab) {
            case 'wo':
            case 'dja-wo':
            case 'unplanned-wo':
                $effectiveSource = $this->activeTab === 'dja-wo' ? 'dja' : ($this->activeTab === 'unplanned-wo' ? 'unplanned' : $this->sourceFilter);
                $query = WoLog::with('dailyJobAssignment')->where('is_submitted', true);
                CbmStation::applyOperationalStationScope($query, $user, ['act_station', 'plan_station'], true);

                if ($effectiveSource === 'dja') {
                    $query->whereNotNull('dja_id')->when(! $this->dateFilter, fn ($q) => $q->whereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '<=', $maxReportDate)));
                } elseif ($effectiveSource === 'unplanned') {
                    $query->whereNull('dja_id')->when(! $this->dateFilter, fn ($q) => $q->whereDate('date', '<=', $maxReportDate));
                } elseif (! $this->dateFilter) {
                    $query->where(function ($q) use ($maxReportDate) {
                        $q->where(function ($x) use ($maxReportDate) {
                            $x->whereNotNull('dja_id')->whereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '<=', $maxReportDate));
                        })->orWhere(function ($x) use ($maxReportDate) {
                            $x->whereNull('dja_id')->whereDate('date', '<=', $maxReportDate);
                        });
                    });
                }

                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('wo_number', 'like', '%'.$this->search.'%')
                            ->orWhere('task_card', 'like', '%'.$this->search.'%')
                            ->orWhere('task_card_description', 'like', '%'.$this->search.'%')
                            ->orWhere('description', 'like', '%'.$this->search.'%')
                            ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                            ->orWhere('act_station', 'like', '%'.$this->search.'%')
                            ->orWhere('operator', 'like', '%'.$this->search.'%')
                            ->orWhere('work_group', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->where(function ($q) {
                        $q->whereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $this->dateFilter))
                            ->orWhereDate('date', $this->dateFilter);
                    });
                }
                $logs = $query->orderByRaw('COALESCE(date, created_at) DESC')->orderByDesc('id')->scrollPaginate($this->perPage);
                break;

            case 'dmi':
            case 'dja-dmi':
            case 'unplanned-dmi':
                $effectiveSource = $this->activeTab === 'dja-dmi' ? 'dja' : ($this->activeTab === 'unplanned-dmi' ? 'unplanned' : $this->sourceFilter);
                $query = DmiLog::with('dailyJobAssignment')->where('is_submitted', true);
                CbmStation::applyOperationalStationScope($query, $user, ['act_station', 'plan_station'], true);

                if ($effectiveSource === 'dja') {
                    $query->whereNotNull('dja_id')->when(! $this->dateFilter, fn ($q) => $q->whereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '<=', $maxReportDate)));
                } elseif ($effectiveSource === 'unplanned') {
                    $query->whereNull('dja_id')->when(! $this->dateFilter, fn ($q) => $q->whereDate('date', '<=', $maxReportDate));
                } elseif (! $this->dateFilter) {
                    $query->where(function ($q) use ($maxReportDate) {
                        $q->where(function ($x) use ($maxReportDate) {
                            $x->whereNotNull('dja_id')->whereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '<=', $maxReportDate));
                        })->orWhere(function ($x) use ($maxReportDate) {
                            $x->whereNull('dja_id')->whereDate('date', '<=', $maxReportDate);
                        });
                    });
                }

                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('dmi_number', 'like', '%'.$this->search.'%')
                            ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                            ->orWhere('act_station', 'like', '%'.$this->search.'%')
                            ->orWhere('category', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->where(function ($q) {
                        $q->whereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $this->dateFilter))
                            ->orWhereDate('date', $this->dateFilter);
                    });
                }
                $logs = $query->orderByRaw('COALESCE(date, created_at) DESC')->orderByDesc('id')->scrollPaginate($this->perPage);
                break;

            case 'nsrdi':
            case 'dja-nsrdi':
            case 'unplanned-nsrdi':
                $effectiveSource = $this->activeTab === 'dja-nsrdi' ? 'dja' : ($this->activeTab === 'unplanned-nsrdi' ? 'unplanned' : $this->sourceFilter);
                $query = NsrdiLog::with('dailyJobAssignment')
                    ->where('is_submitted', true)
                    ->where(fn ($q) => $q->where('category', 'CBM')->orWhereNull('category'));
                CbmStation::applyOperationalStationScope($query, $user, ['act_station', 'plan_station'], true);

                if ($effectiveSource === 'dja') {
                    $query->where(function ($q) use ($maxReportDate) {
                        $q->where(function ($x) use ($maxReportDate) {
                            $x->whereNotNull('dja_id')->when(! $this->dateFilter, fn ($d) => $d->whereHas('dailyJobAssignment', fn ($j) => $j->whereDate('date', '<=', $maxReportDate)));
                        })->orWhere(function ($x) use ($maxReportDate) {
                            $x->whereNull('dja_id')->where('import_source', 'dja')->when(! $this->dateFilter, fn ($d) => $d->whereDate('plan_date', '<=', $maxReportDate));
                        });
                    });
                } elseif ($effectiveSource === 'unplanned') {
                    $query->whereNull('dja_id')
                        ->where(function ($q) {
                            $q->whereNull('import_source')->orWhereIn('import_source', ['unplanned', 'reporting']);
                        })
                        ->when(! $this->dateFilter, fn ($q) => $q->whereRaw('DATE(COALESCE(plan_date, report_date)) <= ?', [$maxReportDate]));
                } elseif (! $this->dateFilter) {
                    $query->where(function ($q) use ($maxReportDate) {
                        $q->where(function ($x) use ($maxReportDate) {
                            $x->whereNotNull('dja_id')->whereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', '<=', $maxReportDate));
                        })->orWhere(function ($x) use ($maxReportDate) {
                            $x->whereNull('dja_id')->whereRaw('DATE(COALESCE(plan_date, report_date)) <= ?', [$maxReportDate]);
                        });
                    });
                }

                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('nsrdi_number', 'like', '%'.$this->search.'%')
                            ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                            ->orWhere('act_station', 'like', '%'.$this->search.'%')
                            ->orWhere('category', 'like', '%'.$this->search.'%')
                            ->orWhere('aoc', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->where(function ($q) {
                        $q->whereHas('dailyJobAssignment', function ($d) {
                            $d->whereDate('date', $this->dateFilter);
                        })->orWhereRaw('DATE(COALESCE(plan_date, report_date)) = ?', [$this->dateFilter])
                            ->orWhereDate('close_date', $this->dateFilter);
                    });
                }
                $logs = $query->orderByRaw('COALESCE(plan_date, report_date, created_at) DESC')->orderBy('id')->scrollPaginate($this->perPage);
                break;

            case 'cml':
            case 'dbi':
                $effectiveKind = $this->activeTab === 'dbi' ? 'DBI' : $this->cmlKindFilter;
                $query = CmlLog::query()->withoutAfml()->when(! $this->dateFilter, fn ($q) => $q->whereDate('date', '<=', $maxReportDate));
                CbmStation::applyOperationalStationScope($query, $user, 'station');
                if ($effectiveKind === 'DBI') {
                    $query->where('kind', CmlKind::DBI);
                } elseif ($effectiveKind === 'CML') {
                    $query->where(fn ($q) => $q->whereNull('kind')->orWhere('kind', '!=', CmlKind::DBI));
                }
                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('status', 'like', '%'.$this->search.'%')
                            ->orWhere('doc_type', 'like', '%'.$this->search.'%')
                            ->orWhere('no_doc', 'like', '%'.$this->search.'%')
                            ->orWhere('station', 'like', '%'.$this->search.'%')
                            ->orWhere('operator', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->whereDate('date', $this->dateFilter);
                }
                $logs = $query->orderBy('date', 'desc')->orderByDesc('id')->scrollPaginate($this->perPage);
                break;

            case 'afml':
                $query = CmlLog::query()->afml()->when(! $this->dateFilter, fn ($q) => $q->whereDate('date', '<=', $maxReportDate));
                CbmStation::applyOperationalStationScope($query, $user, 'station');
                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('status', 'like', '%'.$this->search.'%')
                            ->orWhere('doc_type', 'like', '%'.$this->search.'%')
                            ->orWhere('no_doc', 'like', '%'.$this->search.'%')
                            ->orWhere('station', 'like', '%'.$this->search.'%')
                            ->orWhere('operator', 'like', '%'.$this->search.'%')
                            ->orWhere('description', 'like', '%'.$this->search.'%')
                            ->orWhere('task_type', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->whereDate('date', $this->dateFilter);
                }
                $logs = $query->orderBy('date', 'desc')->orderByDesc('id')->scrollPaginate($this->perPage);
                break;

            case 'anomalies':
                $query = SheetSyncLog::where('direction', 'import')->whereNull('resolved_at');
                if (in_array($this->anomalyFilter, ['duplicate', 'open_held'], true)) {
                    $query->where('event', $this->anomalyFilter);
                } else {
                    $query->whereIn('event', ['duplicate', 'open_held']);
                }
                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('doc_no', 'like', '%'.$this->search.'%')
                            ->orWhere('kind', 'like', '%'.$this->search.'%')
                            ->orWhere('message', 'like', '%'.$this->search.'%');
                    });
                }
                $logs = $query->orderByDesc('updated_at')->scrollPaginate($this->perPage);
                break;

            case 'summary':
                // Base filter logic matching other tabs
                $woQuery = WoLog::where('is_submitted', true);
                $dmiQuery = DmiLog::where('is_submitted', true);
                $nsrdiQuery = NsrdiLog::where('is_submitted', true)->where(fn ($q) => $q->where('category', 'CBM')->orWhereNull('category'));
                $cmlQuery = CmlLog::query();
                CbmStation::applyOperationalStationScope($woQuery, $user, ['act_station', 'plan_station'], true);
                CbmStation::applyOperationalStationScope($dmiQuery, $user, ['act_station', 'plan_station'], true);
                CbmStation::applyOperationalStationScope($nsrdiQuery, $user, ['act_station', 'plan_station'], true);
                CbmStation::applyOperationalStationScope($cmlQuery, $user, 'station');

                // Adjust for date boundaries (same as other tabs: before activeDate, or exact dateFilter)
                if ($this->dateFilter) {
                    $woQuery->where(function ($q) {
                        $q->whereHas('dailyJobAssignment', function ($d) {
                            $d->whereDate('date', $this->dateFilter);
                        })
                            ->orWhereDate('date', $this->dateFilter);
                    });
                    $dmiQuery->where(function ($q) {
                        $q->whereHas('dailyJobAssignment', function ($d) {
                            $d->whereDate('date', $this->dateFilter);
                        })
                            ->orWhereDate('date', $this->dateFilter);
                    });
                    $nsrdiQuery->where(function ($q) {
                        $q->whereHas('dailyJobAssignment', function ($d) {
                            $d->whereDate('date', $this->dateFilter);
                        })
                            ->orWhereDate('plan_date', $this->dateFilter)
                            ->orWhereDate('report_date', $this->dateFilter);
                    });
                    $cmlQuery->whereDate('date', $this->dateFilter);
                } else {
                    $woQuery->where(function ($q) use ($activeDate) {
                        $q->whereHas('dailyJobAssignment', function ($d) use ($activeDate) {
                            $d->whereDate('date', '<', $activeDate);
                        })
                            ->orWhereDate('date', '<', $activeDate);
                    });
                    $dmiQuery->where(function ($q) use ($activeDate) {
                        $q->whereHas('dailyJobAssignment', function ($d) use ($activeDate) {
                            $d->whereDate('date', '<', $activeDate);
                        })
                            ->orWhereDate('date', '<', $activeDate);
                    });
                    $nsrdiQuery->where(function ($q) use ($activeDate) {
                        $q->whereHas('dailyJobAssignment', function ($d) use ($activeDate) {
                            $d->whereDate('date', '<', $activeDate);
                        })
                            ->orWhereDate('plan_date', '<', $activeDate)
                            ->orWhereDate('report_date', '<', $activeDate);
                    });
                    $cmlQuery->whereDate('date', '<', $activeDate);
                }

                $wos = $woQuery->get();
                $dmis = $dmiQuery->get();
                $nsrdis = $nsrdiQuery->get();
                $cmls = $cmlQuery->get();

                foreach ($cmls as $cmlItem) {
                    if ($cmlItem->isAfml()) {
                        $cmlBreakdown['afml']++;

                        continue;
                    }
                    $cmlBreakdown['total']++;
                    $kindUpper = strtoupper((string) $cmlItem->kind);
                    $descUpper = strtoupper((string) ($cmlItem->description ?? $cmlItem->task_type ?? ''));
                    if ($kindUpper === 'DBI' || str_contains($descUpper, 'BEAUTIFICATION') || str_contains($descUpper, 'DBI')) {
                        $cmlBreakdown['dbi']++;
                    } elseif (str_contains($descUpper, 'TRANSIT CHECK') || str_contains($descUpper, 'TRANSIT')) {
                        $cmlBreakdown['transit_check']++;
                    } else {
                        $cmlBreakdown['defect_cml']++;
                    }
                }

                $summaryData = [];
                $other = ['WO' => 0, 'DMI' => 0, 'NSRDI' => 0, 'CML' => 0, 'DBI' => 0, 'AFML' => 0, 'TOTAL' => 0];
                // Initialize with Master Data Airports
                $airports = Airport::where('status', 'Aktif')
                    ->when($allowedStations !== null, fn ($q) => $q->whereIn('kode', $allowedStations))
                    ->orderBy('kode')
                    ->pluck('kode');
                foreach ($airports as $airportCode) {
                    $summaryData[strtoupper($airportCode)] = ['WO' => 0, 'DMI' => 0, 'NSRDI' => 0, 'CML' => 0, 'DBI' => 0, 'AFML' => 0, 'TOTAL' => 0];
                }

                foreach ($wos as $wo) {
                    $sta = strtoupper(trim($wo->act_station ?? $wo->plan_station ?? ''));
                    if (isset($summaryData[$sta])) {
                        $summaryData[$sta]['WO']++;
                        $summaryData[$sta]['TOTAL']++;
                    } else {
                        $other['WO']++;
                        $other['TOTAL']++;
                    }
                }
                foreach ($dmis as $dmi) {
                    $sta = strtoupper(trim($dmi->act_station ?? $dmi->plan_station ?? ''));
                    if (isset($summaryData[$sta])) {
                        $summaryData[$sta]['DMI']++;
                        $summaryData[$sta]['TOTAL']++;
                    } else {
                        $other['DMI']++;
                        $other['TOTAL']++;
                    }
                }
                foreach ($nsrdis as $nsrdi) {
                    $sta = strtoupper(trim($nsrdi->act_station ?? $nsrdi->plan_station ?? ''));
                    if (isset($summaryData[$sta])) {
                        $summaryData[$sta]['NSRDI']++;
                        $summaryData[$sta]['TOTAL']++;
                    } else {
                        $other['NSRDI']++;
                        $other['TOTAL']++;
                    }
                }
                foreach ($cmls as $cml) {
                    $sta = strtoupper(trim($cml->station ?? ''));
                    $col = $cml->isAfml()
                        ? 'AFML'
                        : (strtoupper((string) $cml->kind) === 'DBI' ? 'DBI' : 'CML');
                    if (isset($summaryData[$sta])) {
                        $summaryData[$sta][$col]++;
                        $summaryData[$sta]['TOTAL']++;
                    } else {
                        $other[$col]++;
                        $other['TOTAL']++;
                    }
                }

                // Sort by TOTAL desc
                uasort($summaryData, function ($a, $b) {
                    return $b['TOTAL'] <=> $a['TOTAL'];
                });

                if ($other['TOTAL'] > 0) {
                    $summaryData['LAINNYA'] = $other; // stations missing from the airport master
                }

                $logs = $summaryData;
                break;
            case 'station-feedback':
                $targetDate = $this->feedbackDate ?: ($this->dateFilter ?: (now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDay()->format('Y-m-d')));
                $airports = Airport::where('status', 'Aktif')
                    ->when($allowedStations !== null, fn ($q) => $q->whereIn('kode', $allowedStations))
                    ->orderBy('kode')
                    ->get();

                $feedbackRows = [];
                $submittedCount = 0;
                $missingCount = 0;

                foreach ($airports as $airport) {
                    $sta = strtoupper($airport->kode);

                    $woCount = WoLog::where('is_submitted', true)
                        ->where(fn ($q) => $q->where('act_station', $sta)->orWhere('plan_station', $sta))
                        ->where(fn ($q) => $q->whereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $targetDate))->orWhereDate('date', $targetDate))
                        ->count();

                    $dmiCount = DmiLog::where('is_submitted', true)
                        ->where(fn ($q) => $q->where('act_station', $sta)->orWhere('plan_station', $sta))
                        ->where(fn ($q) => $q->whereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $targetDate))->orWhereDate('date', $targetDate))
                        ->count();

                    $nsrdiCount = NsrdiLog::where('is_submitted', true)
                        ->where(fn ($q) => $q->where('act_station', $sta)->orWhere('plan_station', $sta))
                        ->where(fn ($q) => $q->whereHas('dailyJobAssignment', fn ($d) => $d->whereDate('date', $targetDate))->orWhereDate('plan_date', $targetDate)->orWhereDate('report_date', $targetDate))
                        ->count();

                    $cmlCount = CmlLog::query()->withoutAfml()->whereIn('kind', CmlKind::CML_CALC_KINDS)->where('station', $sta)->whereDate('date', $targetDate)->count();
                    $afmlCount = CmlLog::query()->afml()->where('station', $sta)->whereDate('date', $targetDate)->count();
                    $acCount = AircraftCleaning::where('station', $sta)->whereDate('date', $targetDate)->count();

                    $totalItems = $woCount + $dmiCount + $nsrdiCount + $cmlCount + $afmlCount + $acCount;
                    $isSubmitted = $totalItems > 0;

                    if ($isSubmitted) {
                        $submittedCount++;
                    } else {
                        $missingCount++;
                    }

                    $statusKey = $isSubmitted ? 'submitted' : 'missing';
                    if ($this->feedbackFilter !== 'all' && $this->feedbackFilter !== $statusKey) {
                        continue;
                    }

                    if ($this->feedbackSearch !== '') {
                        $term = strtolower(trim($this->feedbackSearch));
                        if (! str_contains(strtolower($sta), $term) && ! str_contains(strtolower($airport->nama ?? ''), $term)) {
                            continue;
                        }
                    }

                    $feedbackRows[] = [
                        'code' => $sta,
                        'name' => $airport->nama ?? $sta,
                        'is_submitted' => $isSubmitted,
                        'status_label' => $isSubmitted ? '✓ Terecord' : '✗ Belum Terecord',
                        'wo' => $woCount,
                        'dmi' => $dmiCount,
                        'nsrdi' => $nsrdiCount,
                        'cml' => $cmlCount,
                        'afml' => $afmlCount,
                        'ac' => $acCount,
                        'total' => $totalItems,
                    ];
                }

                $totalStations = count($airports);
                $percentage = $totalStations > 0 ? round(($submittedCount / $totalStations) * 100, 1) : 0;

                $logs = [
                    'target_date' => $targetDate,
                    'total_stations' => $totalStations,
                    'submitted_count' => $submittedCount,
                    'missing_count' => $missingCount,
                    'percentage' => $percentage,
                    'rows' => $feedbackRows,
                ];
                break;
        }

        $anomalyCount = SheetSyncLog::where('direction', 'import')
            ->whereIn('event', ['duplicate', 'open_held'])
            ->whereNull('resolved_at')
            ->count();

        $canDelete = $user !== null
            && ! RbacTierService::isViewOnly($user)
            && ModulePermissionService::canManage($user, 'daily_report_cbm');

        return view('livewire.modules.daily-report.index', [
            'logs' => $logs,
            'cmlBreakdown' => $cmlBreakdown,
            'anomalyCount' => $anomalyCount,
            'cutoffDate' => $activeDate,
            'held' => app(DailyReportArchiver::class)->held(),
            'canDelete' => $canDelete,
        ])->layout('components.layouts.app', ['title' => 'Daily Report']);
    }
}
