<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFreeResourceRequest;
use App\Http\Requests\Admin\UpdateFreeResourceRequest;
use App\Models\FreeResource;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class FreeResourceController extends Controller
{
    public function store(StoreFreeResourceRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $disk = (string) config('filesystems.materials_disk', 'local');
        $filePath = null;

        if ($request->hasFile('file')) {
            $filePath = $request->file('file')?->store('free-resources', $disk);
        }

        $resource = FreeResource::query()->create([
            'type' => $validated['type'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'file_path' => $filePath,
            'external_url' => $validated['external_url'] ?? null,
            'button_label' => $validated['button_label'] ?? null,
            'is_published' => (bool) ($validated['is_published'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        ActivityLogger::log('materials', 'created', "Added free resource {$resource->title}", $resource);

        return back()->with('status', 'Free resource added.');
    }

    public function update(UpdateFreeResourceRequest $request, FreeResource $freeResource): RedirectResponse
    {
        $validated = $request->validated();
        $disk = (string) config('filesystems.materials_disk', 'local');
        $filePath = $freeResource->file_path;

        if ($request->hasFile('file')) {
            $this->deleteStoredFile($freeResource->file_path);
            $filePath = $request->file('file')?->store('free-resources', $disk);
        }

        $freeResource->update([
            'type' => $validated['type'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'file_path' => $filePath,
            'external_url' => $validated['external_url'] ?? null,
            'button_label' => $validated['button_label'] ?? null,
            'is_published' => (bool) ($validated['is_published'] ?? $freeResource->is_published),
            'sort_order' => (int) ($validated['sort_order'] ?? $freeResource->sort_order),
        ]);

        ActivityLogger::log('materials', 'updated', "Updated free resource {$freeResource->title}", $freeResource);

        return back()->with('status', 'Free resource updated.');
    }

    public function destroy(FreeResource $freeResource): RedirectResponse
    {
        $title = $freeResource->title;
        $this->deleteStoredFile($freeResource->file_path);

        ActivityLogger::log('materials', 'deleted', "Deleted free resource {$title}", $freeResource);

        $freeResource->delete();

        return back()->with('status', 'Free resource deleted.');
    }

    private function deleteStoredFile(?string $filePath): void
    {
        if ($filePath === null) {
            return;
        }

        $configuredDisk = (string) config('filesystems.materials_disk', 'local');

        foreach (array_unique([$configuredDisk, 'local']) as $disk) {
            if (Storage::disk($disk)->exists($filePath)) {
                Storage::disk($disk)->delete($filePath);
            }
        }
    }
}
