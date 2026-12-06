<?php

namespace App\Livewire\Modules\Assets;

use App\Models\Asset;
use App\Models\AssetMaintenanceLog;
use App\Services\Asset\QrCodeService;
use App\Services\Master\MasterSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Track extends Component
{
    #[Locked]
    public string $code;

    public ?Asset $asset = null;

    public string $qrSvg = '';

    public string $qrDataUri = '';

    public string $verificationStatus = 'not_found'; // verified | registered_legacy | tampered | not_found

    public ?string $scannedSig = null;

    public bool $canViewFull = false;

    /** @var array<string, mixed>|null */
    public ?array $publicAssetSummary = null;

    // Quick Maintenance Logging Modal state
    public bool $isMaintenanceModalOpen = false;

    public string $maintenanceType = 'CORRECTIVE';

    public string $conditionBefore = 'GOOD';

    public string $conditionAfter = 'UNDER REPAIR';

    public string $issueDescription = '';

    public string $actionTaken = '';

    public string $technicianVendor = '';

    public string $reporterName = '';

    public ?string $startedAt = null;

    public ?string $completedAt = null;

    public string $status = 'IN_PROGRESS';

    public ?float $cost = null;

    public function mount(string $code): void
    {
        $this->canViewFull = Auth::check() && (bool) Auth::user()?->can('asset.view');
        $this->code = $code;
        $rawSig = request()->query('sig');
        $this->scannedSig = $rawSig !== null ? trim((string) $rawSig) : null;
        $this->loadAsset();
    }

    public function loadAsset(): void
    {
        if (! $this->canViewFull) {
            $this->asset = null;
            $this->qrSvg = '';
            $this->qrDataUri = '';
            $this->publicAssetSummary = null;

            $found = Asset::query()
                ->select([
                    'id',
                    'code',
                    'barcode',
                    'name',
                    'category',
                    'type',
                    'brand',
                    'color',
                    'condition',
                    'item_state',
                    'station',
                    'room_name',
                    'room_code',
                    'updated_at',
                ])
                ->where('code', $this->code)
                ->orWhere('barcode', $this->code)
                ->first();

            if (! $found) {
                $this->verificationStatus = 'not_found';

                return;
            }

            if ($this->scannedSig !== null && $this->scannedSig !== '') {
                if (QrCodeService::verifyAssetSignature($found, $this->scannedSig)) {
                    $this->verificationStatus = 'verified';
                    $this->publicAssetSummary = [
                        'code' => $found->code,
                        'barcode' => $found->barcode,
                        'name' => $found->name,
                        'category' => $found->category ?: 'GENERAL',
                        'type' => $found->type,
                        'brand' => $found->brand,
                        'color' => $found->color,
                        'condition' => $found->condition ?: 'GOOD',
                        'item_state' => $found->item_state ?: 'NEW',
                        'station' => $found->station ?: '-',
                        'room_name' => $found->room_name,
                        'room_code' => $found->room_code,
                        'updated_at_display' => $found->updated_at?->format('d M Y H:i') ?? '-',
                    ];
                } else {
                    $this->verificationStatus = 'tampered';
                }

                return;
            }

            $this->verificationStatus = 'registered_legacy';

            return;
        }

        $this->publicAssetSummary = null;
        $this->asset = Asset::with(['division', 'assignments.employee', 'maintenanceLogs.reporter'])
            ->where('code', $this->code)
            ->orWhere('barcode', $this->code)
            ->first();

        if (! $this->asset) {
            $this->verificationStatus = 'not_found';
            $this->qrSvg = '';
            $this->qrDataUri = '';

            return;
        }

        if ($this->scannedSig !== null && $this->scannedSig !== '') {
            $this->verificationStatus = QrCodeService::verifyAssetSignature($this->asset, $this->scannedSig)
                ? 'verified'
                : 'tampered';
        } else {
            $this->verificationStatus = 'registered_legacy';
        }

        $trackUrl = QrCodeService::assetTrackUrl($this->asset);
        $this->qrSvg = QrCodeService::svg($trackUrl, 200, 4);
        $this->qrDataUri = QrCodeService::pngDataUri($trackUrl, 240, 4);
    }

    public function openMaintenanceModal(): void
    {
        abort_unless(Auth::user()?->can('asset.manage'), 403);
        $this->conditionBefore = $this->asset->condition ?? 'GOOD';
        $this->conditionAfter = 'UNDER REPAIR';
        $this->issueDescription = '';
        $this->actionTaken = '';
        $this->technicianVendor = '';
        $this->reporterName = Auth::user()?->name ?? $this->asset->pic_name ?? '';
        $this->startedAt = now()->format('Y-m-d');
        $this->completedAt = null;
        $this->status = 'IN_PROGRESS';
        $this->cost = null;
        $this->isMaintenanceModalOpen = true;
    }

    public function closeMaintenanceModal(): void
    {
        $this->isMaintenanceModalOpen = false;
    }

    public function saveMaintenance(): void
    {
        abort_unless(Auth::user()?->can('asset.manage'), 403);
        if (! $this->asset) {
            return;
        }
        $this->validate([
            'issueDescription' => 'required|string|min:5|max:1000',
            'conditionAfter' => ['required', Rule::in(app(MasterSettings::class)->codes('asset_condition'))],
            'status' => 'required|in:IN_PROGRESS,COMPLETED,CANCELLED',
        ]);

        $ticketNo = 'MT-'.date('Y').'-'.str_pad((string) (AssetMaintenanceLog::count() + 1), 4, '0', STR_PAD_LEFT);

        AssetMaintenanceLog::create([
            'asset_id' => $this->asset->id,
            'reported_by_id' => Auth::id(),
            'ticket_no' => $ticketNo,
            'reporter_name' => $this->reporterName ?: (Auth::user()?->name ?? 'User CBM'),
            'maintenance_type' => $this->maintenanceType,
            'condition_before' => $this->conditionBefore,
            'condition_after' => $this->conditionAfter,
            'issue_description' => $this->issueDescription,
            'action_taken' => $this->actionTaken,
            'technician_vendor' => $this->technicianVendor,
            'cost' => $this->cost ?? 0,
            'started_at' => $this->startedAt ?: now()->toDateString(),
            'completed_at' => $this->status === 'COMPLETED' ? ($this->completedAt ?: now()->toDateString()) : null,
            'status' => $this->status,
        ]);

        // Update asset condition
        $this->asset->update([
            'condition' => $this->conditionAfter,
        ]);

        session()->flash('success', "Tiket servis {$ticketNo} berhasil dicatat & kondisi aset diperbarui.");
        $this->closeMaintenanceModal();
        $this->loadAsset();
    }

    public function render(): View
    {
        if (! $this->canViewFull) {
            return view('livewire.modules.assets.track-public')
                ->layout('components.layouts.bare', ['title' => 'Verifikasi QR Aset · '.$this->code]);
        }

        return view('livewire.modules.assets.track')
            ->layout('components.layouts.app', ['title' => 'Asset Passport · '.($this->asset->code ?? 'Tracking')]);
    }
}
