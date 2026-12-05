<?php

namespace App\Livewire\Modules\Ims\Master;

use App\Models\Ims\Supplier;
use App\Models\Ims\Transaction;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Suppliers extends Component
{
    private function authorizeMaster(): void
    {
        abort_unless(auth()->user()?->can('ims.master.manage'), 403, 'Anda tidak memiliki akses ke halaman ini.');
    }

    public function mount()
    {
        $this->authorizeMaster();
    }

    public function hydrate(): void
    {
        $this->authorizeMaster();
    }

    use WithPagination;

    public $search = '';

    public $isOpen = false;

    public $isEdit = false;

    #[Locked]
    public $editId = null;

    public $form = [
        'code' => '',
        'name' => '',
        'contact_person' => '',
        'phone' => '',
        'is_active' => true,
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function create()
    {
        $this->resetForm();
        $this->isEdit = false;
        $this->isOpen = true;
    }

    public function edit($id)
    {
        $this->resetForm();
        $record = Supplier::findOrFail($id);
        $this->editId = $id;
        $this->isEdit = true;

        foreach (array_keys($this->form) as $key) {
            $this->form[$key] = $record->{$key};
        }

        $this->isOpen = true;
    }

    public function save()
    {
        $this->authorizeMaster();
        $this->validate([
            'form.code' => 'required|string|max:255',
            'form.name' => 'required|string|max:255',
            'form.contact_person' => 'required|string|max:255',
            'form.phone' => 'required|string|max:255',
            'form.is_active' => 'boolean',
        ]);

        if ($this->isEdit) {
            $record = Supplier::findOrFail($this->editId);
            $record->update($this->form);
            session()->flash('success', 'Data berhasil diperbarui.');
        } else {
            Supplier::create($this->form);
            session()->flash('success', 'Data berhasil ditambahkan.');
        }

        $this->isOpen = false;
    }

    public function delete($id)
    {
        $this->authorizeMaster();
        $record = Supplier::findOrFail($id);

        if (Transaction::where('supplier_id', $record->id)->exists()) {
            session()->flash('error', 'Supplier masih dipakai pada transaksi. Nonaktifkan saja.');

            return;
        }

        try {
            $record->delete();
            session()->flash('success', 'Data berhasil dihapus.');
        } catch (QueryException $e) {
            // still referenced by items / stock / transactions
            session()->flash('error', 'Data tidak dapat dihapus karena masih dipakai. Nonaktifkan saja.');
        }
    }

    public function resetForm()
    {
        $this->form['code'] = '';
        $this->form['name'] = '';
        $this->form['contact_person'] = '';
        $this->form['phone'] = '';
        $this->form['is_active'] = true;
        $this->editId = null;
    }

    public function render()
    {
        $query = Supplier::query();

        if ($this->search) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('code', 'like', '%'.$this->search.'%'));
        }

        return view('livewire.modules.ims.master.'.strtolower('Suppliers'), [
            'records' => $query->scrollPaginate(50),
        ])->layout('components.layouts.app', ['title' => 'Data Supplier - IMS Master']);
    }
}
