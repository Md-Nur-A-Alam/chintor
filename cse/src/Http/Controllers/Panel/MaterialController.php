<?php

namespace Cse\Http\Controllers\Panel;

use Cse\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Upload, rename, move and delete study PDFs. Files go to the private disk
 * (storage/app/private/cse/materials/{folder}), never to public/.
 */
class MaterialController
{
    public function index(): View
    {
        return view('cse::panel.materials', [
            'materials' => Material::query()->orderBy('folder_name')->orderBy('title')->get(),
            'folders' => $this->folders(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'mimes:pdf', 'max:102400'],
            'folder' => ['nullable', 'required_without:folder_new', Rule::in($this->folders()->keys())],
            'folder_new' => ['nullable', 'required_without:folder', 'string', 'max:80'],
            'folder_new_bn' => ['nullable', 'string', 'max:80'],
            'title' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'max:255'],
        ]);

        [$folder, $folderName, $folderNameBn] = $this->folderFor($data);
        $files = $request->file('files');

        foreach ($files as $file) {
            $name = $this->freeName($folder, Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file');
            Storage::disk('local')->putFileAs(Material::DIRECTORY."/{$folder}", $file, $name);

            Material::query()->create([
                'folder' => $folder,
                'folder_name' => $folderName,
                'folder_name_bn' => $folderNameBn,
                'title' => count($files) === 1 && ! empty($data['title']) ? $data['title'] : Str::headline(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)),
                'file_name' => $name,
                'bytes' => $file->getSize(),
                'source' => $data['source'] ?? null,
                'added_on' => today(),
            ]);
        }

        return back()->with('status', trans_choice('cse::ui.panel.materials.uploaded', count($files), ['count' => count($files)]));
    }

    public function update(Request $request, Material $material): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'max:255'],
            'folder' => ['required', Rule::in($this->folders()->keys())],
        ]);

        if ($data['folder'] !== $material->folder) {
            $target = $this->folders()[$data['folder']];
            $name = $this->freeName($data['folder'], pathinfo($material->file_name, PATHINFO_FILENAME));
            Storage::disk('local')->move($material->path(), Material::DIRECTORY."/{$data['folder']}/{$name}");
            $material->fill(['folder' => $data['folder'], 'folder_name' => $target['name'], 'folder_name_bn' => $target['name_bn'], 'file_name' => $name]);
        }

        $material->fill(['title' => $data['title'], 'source' => $data['source'] ?? null])->save();

        return back()->with('status', __('cse::ui.panel.saved'));
    }

    public function destroy(Material $material): RedirectResponse
    {
        Storage::disk('local')->delete($material->path());
        $material->delete();

        return back()->with('status', __('cse::ui.panel.deleted'));
    }

    /**
     * Folders in use: slug => names.
     *
     * @return Collection<string, array{name: string, name_bn: ?string}>
     */
    private function folders()
    {
        return Material::query()->select('folder', 'folder_name', 'folder_name_bn')->distinct()->orderBy('folder_name')->get()
            ->mapWithKeys(fn (Material $material): array => [$material->folder => ['name' => $material->folder_name, 'name_bn' => $material->folder_name_bn]]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: string, 2: ?string}
     */
    private function folderFor(array $data): array
    {
        if (! empty($data['folder_new'])) {
            $slug = Str::slug($data['folder_new']) ?: 'folder';

            return [$slug, $data['folder_new'], $data['folder_new_bn'] ?? null];
        }

        $folder = $this->folders()[$data['folder']];

        return [$data['folder'], $folder['name'], $folder['name_bn']];
    }

    /**
     * A file name not yet used in the folder ("name.pdf", "name-2.pdf", ...).
     */
    private function freeName(string $folder, string $base): string
    {
        $name = "{$base}.pdf";
        $suffix = 2;

        while (Material::query()->where('folder', $folder)->where('file_name', $name)->exists() || Storage::disk('local')->exists(Material::DIRECTORY."/{$folder}/{$name}")) {
            $name = "{$base}-{$suffix}.pdf";
            $suffix++;
        }

        return $name;
    }
}
