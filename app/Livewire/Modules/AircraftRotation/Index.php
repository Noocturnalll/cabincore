<?php

namespace App\Livewire\Modules\AircraftRotation;

use App\Models\Rotation;
use App\Services\Auth\RbacTierService;
use App\Services\Rotation\RotationFlightSearchService;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class Index extends Component
{
    /** How many uploads the history list shows before "Muat lebih banyak". */
    public int $limit = 20;

    public ?int $selectedRotationId = null;

    public string $flightSearch = '';

    public string $airlineFilter = '';

    public function mount(): void
    {
        $this->selectedRotationId = Rotation::latest()->latest('id')->value('id');
    }

    public function selectRotation(int $id): void
    {
        $this->selectedRotationId = $id;
    }

    public function setAirlineFilter(string $code): void
    {
        $upper = strtoupper(trim($code));
        $this->airlineFilter = $this->airlineFilter === $upper ? '' : $upper;
    }

    public function clearFlightSearch(): void
    {
        $this->flightSearch = '';
        $this->airlineFilter = '';
    }

    public function swapRoute(): void
    {
        $tokens = array_values(array_filter(
            preg_split('/[\s\-\/>→,]+/u', strtoupper(trim($this->flightSearch))) ?: [],
            fn (string $t): bool => $t !== ''
        ));

        if (count($tokens) === 2 && preg_match('/^[A-Z]{3}$/', $tokens[0]) && preg_match('/^[A-Z]{3}$/', $tokens[1])) {
            $this->flightSearch = "{$tokens[1]} {$tokens[0]}";
        }
    }

    public function loadMore(): void
    {
        $this->limit += 20;
    }

    public function deleteRotation($id)
    {
        RbacTierService::authorizeWrite();
        abort_unless(auth()->user()?->canAny(['menu.capacity', 'menu.capacity.rotation', 'menu.production']), 403);

        $rotation = Rotation::findOrFail($id);

        // Storage::delete ignores files that are already gone, so a stale record can still be removed
        Storage::delete(array_filter([$rotation->file_path, $rotation->html_path, $rotation->pdf_path]));
        $rotation->delete();

        if ($this->selectedRotationId === (int) $id) {
            $this->selectedRotationId = Rotation::latest()->latest('id')->value('id');
        }

        session()->flash('success', 'File rotasi "'.$rotation->title.'" berhasil dihapus.');
        $this->dispatch('rotation-deleted', id: (int) $id);
    }

    private function fileSize(?string $path): ?int
    {
        try {
            return $path && Storage::exists($path) ? Storage::size($path) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function render()
    {
        $total = Rotation::count();
        $rotations = Rotation::latest()->latest('id')->take($this->limit)->get()
            ->each(fn ($r) => $r->setAttribute('size_bytes', $this->fileSize($r->file_path)));

        $selectedRotation = $this->selectedRotationId
            ? ($rotations->firstWhere('id', $this->selectedRotationId) ?? Rotation::find($this->selectedRotationId))
            : $rotations->first();

        $searchResult = null;
        if ($selectedRotation && (trim($this->flightSearch) !== '' || $this->airlineFilter !== '')) {
            $searchResult = app(RotationFlightSearchService::class)->search(
                $selectedRotation,
                $this->flightSearch,
                $this->airlineFilter
            );
        }

        return view('livewire.modules.aircraft-rotation.index', [
            'rotations' => $rotations,
            'total' => $total,
            'selectedRotation' => $selectedRotation,
            'searchResult' => $searchResult,
        ])->layout('components.layouts.app', ['title' => 'Aircraft Rotation']);
    }
}
