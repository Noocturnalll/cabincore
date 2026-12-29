<?php

namespace App\Livewire\Modules\Inspection;

use App\Models\PnMaster as PnMasterModel;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PnMaster extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $aocFilter = '';

    #[Url]
    public string $acTypeFilter = '';

    #[Url]
    public string $categoryFilter = '';

    #[Url]
    public string $catalogFilter = '';

    // Modals
    public bool $showDetailModal = false;

    public ?PnMasterModel $selectedPn = null;

    public bool $showNotAvailModal = false;

    public string $notAvailPnQuery = '';

    public bool $showCreateModal = false;

    public bool $showImportModal = false;

    // Create / Edit Form Fields
    #[Locked]
    public ?int $editingId = null;

    public string $form_part_number = '';

    public string $form_description = '';

    public string $form_category = 'PAX SEAT';

    public string $form_ata_chapter = '25';

    public string $form_effectivity_aoc = 'JT';

    public string $form_effectivity_ac_type = 'B737-800';

    public string $form_effectivity_ac_reg = '';

    public string $form_effectivity_summary = '';

    public string $form_amm_ref = '';

    public string $form_cmm_ref = '';

    public string $form_ipc_ref = '';

    public string $form_alternate_pn = '';

    public string $form_vendor_name = '';

    public string $form_drawing_no = '';

    public string $form_catalog_source = 'CMM / IPC';

    public string $form_remarks = '';

    // Import Raw Text / CSV
    public string $importText = '';

    protected $paginationTheme = 'tailwind';

    public function updatedSearch(): void
    {
        $this->resetPage();
        if (trim($this->search) !== '') {
            $hasMatch = PnMasterModel::query()->search($this->search)->exists();
            if (! $hasMatch) {
                $this->notAvailPnQuery = trim($this->search);
                $this->showNotAvailModal = true;
            } else {
                $this->showNotAvailModal = false;
            }
        } else {
            $this->showNotAvailModal = false;
        }
    }

    public function updatedAocFilter(): void
    {
        $this->resetPage();
    }

    public function updatedAcTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCatalogFilter(): void
    {
        $this->resetPage();
    }

    public function openDetail(int $id): void
    {
        $this->selectedPn = PnMasterModel::find($id);
        if ($this->selectedPn) {
            $this->showDetailModal = true;
        }
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedPn = null;
    }

    public function openNotAvailModal(): void
    {
        $this->notAvailPnQuery = trim($this->search) !== '' ? trim($this->search) : 'P/N';
        $this->showNotAvailModal = true;
    }

    public function closeNotAvailModal(): void
    {
        $this->showNotAvailModal = false;
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->editingId = null;
        if (trim($this->search) !== '') {
            $this->form_part_number = trim($this->search);
        }
        $this->showNotAvailModal = false;
        $this->showCreateModal = true;
    }

    public function editPn(int $id): void
    {
        $pn = PnMasterModel::find($id);
        if (! $pn) {
            return;
        }

        $this->editingId = $pn->id;
        $this->form_part_number = (string) $pn->part_number;
        $this->form_description = (string) $pn->description;
        $this->form_category = (string) ($pn->category ?? 'PAX SEAT');
        $this->form_ata_chapter = (string) ($pn->ata_chapter ?? '25');
        $this->form_effectivity_aoc = (string) ($pn->effectivity_aoc ?? 'JT');
        $this->form_effectivity_ac_type = (string) ($pn->effectivity_ac_type ?? 'B737-800');
        $this->form_effectivity_ac_reg = (string) ($pn->effectivity_ac_reg ?? '');
        $this->form_effectivity_summary = (string) ($pn->effectivity_summary ?? '');
        $this->form_amm_ref = (string) ($pn->amm_ref ?? '');
        $this->form_cmm_ref = (string) ($pn->cmm_ref ?? '');
        $this->form_ipc_ref = (string) ($pn->ipc_ref ?? '');
        $this->form_alternate_pn = (string) ($pn->alternate_pn ?? '');
        $this->form_vendor_name = (string) ($pn->vendor_name ?? '');
        $this->form_drawing_no = (string) ($pn->drawing_no ?? '');
        $this->form_catalog_source = (string) ($pn->catalog_source ?? 'CMM / IPC');
        $this->form_remarks = (string) ($pn->remarks ?? '');

        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetForm();
    }

    public function savePn(): void
    {
        $this->validate([
            'form_part_number' => 'required|string|max:100',
            'form_description' => 'required|string|max:255',
            'form_category' => 'required|string|max:100',
            'form_ata_chapter' => 'nullable|string|max:20',
            'form_effectivity_aoc' => 'required|string|max:100',
            'form_effectivity_ac_type' => 'required|string|max:100',
            'form_amm_ref' => 'nullable|string|max:255',
            'form_cmm_ref' => 'nullable|string|max:255',
            'form_ipc_ref' => 'nullable|string|max:255',
        ]);

        $summary = trim($this->form_effectivity_summary);
        if ($summary === '') {
            $summary = trim($this->form_effectivity_aoc).' • '.trim($this->form_effectivity_ac_type);
        }

        $data = [
            'part_number' => strtoupper(trim($this->form_part_number)),
            'description' => strtoupper(trim($this->form_description)),
            'category' => $this->form_category,
            'ata_chapter' => trim($this->form_ata_chapter) ?: null,
            'effectivity_aoc' => strtoupper(trim($this->form_effectivity_aoc)),
            'effectivity_ac_type' => trim($this->form_effectivity_ac_type),
            'effectivity_ac_reg' => trim($this->form_effectivity_ac_reg) ?: null,
            'effectivity_summary' => $summary,
            'amm_ref' => trim($this->form_amm_ref) ?: null,
            'cmm_ref' => trim($this->form_cmm_ref) ?: null,
            'ipc_ref' => trim($this->form_ipc_ref) ?: null,
            'alternate_pn' => trim($this->form_alternate_pn) ?: null,
            'vendor_name' => trim($this->form_vendor_name) ?: null,
            'drawing_no' => trim($this->form_drawing_no) ?: null,
            'catalog_source' => trim($this->form_catalog_source) ?: 'CMM / IPC',
            'remarks' => trim($this->form_remarks) ?: null,
            'created_by' => auth()->user()?->name ?? 'System',
        ];

        if ($this->editingId) {
            $pn = PnMasterModel::find($this->editingId);
            $pn?->update($data);
            session()->flash('message', "Part Number {$data['part_number']} berhasil diperbarui!");
        } else {
            PnMasterModel::create($data);
            session()->flash('message', "Part Number {$data['part_number']} berhasil didaftarkan ke Master Catalog!");
        }

        $this->closeCreateModal();
    }

    public function deletePn(int $id): void
    {
        $pn = PnMasterModel::find($id);
        if ($pn) {
            $pnNo = $pn->part_number;
            $pn->delete();
            session()->flash('message', "Part Number {$pnNo} berhasil dihapus dari Master Catalog.");
        }
    }

    public function openImportModal(): void
    {
        $this->importText = '';
        $this->showImportModal = true;
    }

    public function closeImportModal(): void
    {
        $this->showImportModal = false;
        $this->importText = '';
    }

    public function processImport(): void
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($this->importText));
        if (empty($lines)) {
            $this->addError('importText', 'Masukkan setidaknya 1 baris data!');

            return;
        }

        $imported = 0;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            // Supports CSV or TSV or Semicolon format:
            // PN, Description, Category, AOC, AC Type, AMM, CMM, IPC, Alternate PN
            $cols = str_getcsv($line, str_contains($line, "\t") ? "\t" : (str_contains($line, ';') ? ';' : ','));
            if (count($cols) < 2) {
                continue;
            }

            $pn = strtoupper(trim($cols[0] ?? ''));
            $desc = strtoupper(trim($cols[1] ?? ''));
            if ($pn === '' || $desc === '') {
                continue;
            }

            $cat = ! empty($cols[2]) ? trim($cols[2]) : 'PAX SEAT';
            $aoc = ! empty($cols[3]) ? strtoupper(trim($cols[3])) : 'ALL';
            $acType = ! empty($cols[4]) ? trim($cols[4]) : 'ALL';
            $amm = ! empty($cols[5]) ? trim($cols[5]) : null;
            $cmm = ! empty($cols[6]) ? trim($cols[6]) : null;
            $ipc = ! empty($cols[7]) ? trim($cols[7]) : null;
            $alt = ! empty($cols[8]) ? trim($cols[8]) : null;

            PnMasterModel::updateOrCreate(
                ['part_number' => $pn, 'effectivity_ac_type' => $acType],
                [
                    'description' => $desc,
                    'category' => $cat,
                    'ata_chapter' => '25',
                    'effectivity_aoc' => $aoc,
                    'effectivity_summary' => "{$aoc} • {$acType}",
                    'amm_ref' => $amm,
                    'cmm_ref' => $cmm,
                    'ipc_ref' => $ipc,
                    'alternate_pn' => $alt,
                    'catalog_source' => 'BATCH IMPORT',
                    'created_by' => auth()->user()?->name ?? 'Bulk Import',
                ]
            );

            $imported++;
        }

        session()->flash('message', "Berhasil mengimpor {$imported} data Part Number ke Master Catalog!");
        $this->closeImportModal();
    }

    public function exportCsv(): StreamedResponse
    {
        $headers = [
            'Content-type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="PN Master Catalog '.now()->format('Ymd His').'.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($handle, [
                'NO',
                'PART NUMBER',
                'DESCRIPTION',
                'CATEGORY',
                'ATA CHAPTER',
                'EFFECTIVITY AOC',
                'EFFECTIVITY AC TYPE',
                'EFFECTIVITY SUMMARY',
                'AMM REFERENCE',
                'CMM REFERENCE',
                'IPC REFERENCE',
                'ALTERNATE PN',
                'VENDOR NAME',
                'CATALOG SOURCE',
            ]);

            $query = PnMasterModel::query()->orderBy('part_number');
            if ($this->search) {
                $query->search($this->search);
            }
            if ($this->aocFilter) {
                $query->where('effectivity_aoc', 'like', '%'.$this->aocFilter.'%');
            }
            if ($this->acTypeFilter) {
                $query->where('effectivity_ac_type', 'like', '%'.$this->acTypeFilter.'%');
            }
            if ($this->categoryFilter) {
                $query->where('category', $this->categoryFilter);
            }

            $num = 1;
            foreach ($query->cursor() as $row) {
                fputcsv($handle, [
                    $num++,
                    $row->part_number,
                    $row->description,
                    $row->category,
                    $row->ata_chapter,
                    $row->effectivity_aoc,
                    $row->effectivity_ac_type,
                    $row->effectivity_summary,
                    $row->amm_ref,
                    $row->cmm_ref,
                    $row->ipc_ref,
                    $row->alternate_pn,
                    $row->vendor_name,
                    $row->catalog_source,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->aocFilter = '';
        $this->acTypeFilter = '';
        $this->categoryFilter = '';
        $this->catalogFilter = '';
        $this->showNotAvailModal = false;
        $this->resetPage();
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->form_part_number = '';
        $this->form_description = '';
        $this->form_category = 'PAX SEAT';
        $this->form_ata_chapter = '25';
        $this->form_effectivity_aoc = 'JT';
        $this->form_effectivity_ac_type = 'B737-800';
        $this->form_effectivity_ac_reg = '';
        $this->form_effectivity_summary = '';
        $this->form_amm_ref = '';
        $this->form_cmm_ref = '';
        $this->form_ipc_ref = '';
        $this->form_alternate_pn = '';
        $this->form_vendor_name = '';
        $this->form_drawing_no = '';
        $this->form_catalog_source = 'CMM / IPC';
        $this->form_remarks = '';
    }

    public function render()
    {
        $query = PnMasterModel::query();

        if (trim($this->search) !== '') {
            $query->search($this->search);
        }

        if ($this->aocFilter !== '') {
            $query->where('effectivity_aoc', 'like', '%'.$this->aocFilter.'%');
        }

        if ($this->acTypeFilter !== '') {
            $query->where('effectivity_ac_type', 'like', '%'.$this->acTypeFilter.'%');
        }

        if ($this->categoryFilter !== '') {
            $query->where('category', $this->categoryFilter);
        }

        if ($this->catalogFilter !== '') {
            $query->where('catalog_source', 'like', '%'.$this->catalogFilter.'%');
        }

        $records = $query->orderBy('part_number')->scrollPaginate(50);

        $stats = [
            'total' => PnMasterModel::count(),
            'seats' => PnMasterModel::where('category', 'PAX SEAT')->count(),
            'lavatories' => PnMasterModel::where('category', 'LAVATORY')->count(),
            'galleys' => PnMasterModel::where('category', 'GALLEY')->count(),
            'lighting' => PnMasterModel::where('category', 'LIGHTING')->count(),
            'emergency' => PnMasterModel::where('category', 'EMERGENCY EQUIPMENT')->count(),
        ];

        return view('livewire.modules.inspection.pn-master', [
            'records' => $records,
            'stats' => $stats,
            'aocOptions' => PnMasterModel::getAocOptions(),
            'acTypeOptions' => PnMasterModel::getAcTypeOptions(),
            'categoryOptions' => PnMasterModel::getCategoryOptions(),
        ])->layout('components.layouts.app', ['title' => 'P/N Master Catalog (AMM / CMM / IPC)']);
    }
}
