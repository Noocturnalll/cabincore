<?php

namespace App\Livewire\Master;

use App\Helpers\RoleHelper;
use App\Models\PptTheme;
use App\Services\Auth\ModulePermissionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class PptThemes extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $description = '';

    public string $primaryColor = '#0F172A';

    public string $accentColor = '#DC2626';

    public string $textColor = '#FFFFFF';

    public bool $setAsActive = true;

    public $backgroundImage;

    public $pptxTemplate;

    public $logoFile;

    public string $flashMessage = '';

    private function authorizeView(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'ppt_themes');
    }

    private function authorizeManage(): void
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'ppt_themes');
    }

    public function mount(): void
    {
        $this->authorizeView();
    }

    public function hydrate(): void
    {
        $this->authorizeView();
    }

    public function saveTheme(): void
    {
        $this->authorizeManage();
        $this->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'primaryColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accentColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'textColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'backgroundImage' => 'nullable|image|extensions:png,jpg,jpeg|mimes:png,jpg,jpeg|max:10240',
            'pptxTemplate' => 'nullable|file|extensions:pptx|mimes:pptx,zip|max:51200',
            'logoFile' => 'nullable|image|extensions:png,jpg,jpeg|mimes:png,jpg,jpeg|max:5120',
        ]);

        $bgPath = $this->backgroundImage
            ? $this->backgroundImage->store('ppt-themes/backgrounds', 'public')
            : null;
        $tplPath = $this->pptxTemplate
            ? $this->pptxTemplate->store('ppt-themes/templates', 'public')
            : null;
        $logoPath = $this->logoFile
            ? $this->logoFile->store('ppt-themes/logos', 'public')
            : null;

        if ($this->setAsActive) {
            PptTheme::query()->update(['is_active' => false]);
        }

        PptTheme::create([
            'name' => trim($this->name),
            'description' => trim($this->description) !== '' ? trim($this->description) : null,
            'background_image_path' => $bgPath,
            'pptx_template_path' => $tplPath,
            'logo_path' => $logoPath,
            'primary_color' => strtoupper($this->primaryColor),
            'accent_color' => strtoupper($this->accentColor),
            'text_color' => strtoupper($this->textColor),
            'is_active' => $this->setAsActive || ! PptTheme::where('is_active', true)->exists(),
            'uploaded_by' => Auth::id(),
        ]);

        $this->reset(['name', 'description', 'backgroundImage', 'pptxTemplate', 'logoFile']);
        $this->primaryColor = '#0F172A';
        $this->accentColor = '#DC2626';
        $this->textColor = '#FFFFFF';
        $this->setAsActive = true;
        $this->flashMessage = 'Tema PPT perusahaan berhasil disimpan dan diterapkan untuk export PowerPoint.';
        $this->dispatch('notify', ['icon' => 'success', 'message' => $this->flashMessage]);
    }

    public function activate(int $themeId): void
    {
        $this->authorizeManage();
        $theme = PptTheme::findOrFail($themeId);
        PptTheme::query()->update(['is_active' => false]);
        $theme->update(['is_active' => true]);

        $this->flashMessage = "Tema \"{$theme->name}\" diaktifkan sebagai tema wajib export PPT.";
        $this->dispatch('notify', ['icon' => 'success', 'message' => $this->flashMessage]);
    }

    public function deleteTheme(int $themeId): void
    {
        $this->authorizeManage();
        $theme = PptTheme::findOrFail($themeId);
        foreach ([$theme->background_image_path, $theme->pptx_template_path, $theme->logo_path] as $path) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
        }
        $wasActive = $theme->is_active;
        $theme->delete();

        if ($wasActive) {
            $next = PptTheme::latest('id')->first();
            $next?->update(['is_active' => true]);
        }

        $this->flashMessage = 'Tema PPT berhasil dihapus.';
        $this->dispatch('notify', ['icon' => 'success', 'message' => $this->flashMessage]);
    }

    public function render()
    {
        return view('livewire.master.ppt-themes', [
            'themes' => PptTheme::with('uploader:id,name')->orderByDesc('is_active')->orderByDesc('id')->get(),
        ])->layout('components.layouts.app', ['title' => 'Master Data Tema PPT Perusahaan']);
    }
}
