<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFreeResourceRequest;
use App\Http\Requests\Admin\UpdateFreeResourceRequest;
use App\Models\FreeResource;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class FreeResourceController extends Controller
{
    public function store(StoreFreeResourceRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $disk = (string) config('filesystems.materials_disk', 'local');
        $filePath = null;
        $hasPendingFile = $request->boolean('has_pending_file');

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
            'upload_status' => $hasPendingFile ? 'uploading' : 'ready',
            'upload_error' => null,
        ]);

        ActivityLogger::log('materials', 'created', "Added free resource {$resource->title}", $resource);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $resource->id,
                'upload_status' => $resource->upload_status,
            ], 201);
        }

        return back()->with('status', 'Free resource added.');
    }

    public function update(UpdateFreeResourceRequest $request, FreeResource $freeResource): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $disk = (string) config('filesystems.materials_disk', 'local');
        $filePath = $freeResource->file_path;
        $hasPendingFile = $request->boolean('has_pending_file');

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
            'upload_status' => $hasPendingFile ? 'uploading' : 'ready',
            'upload_error' => null,
        ]);

        ActivityLogger::log('materials', 'updated', "Updated free resource {$freeResource->title}", $freeResource);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $freeResource->id,
                'upload_status' => $freeResource->upload_status,
            ]);
        }

        return back()->with('status', 'Free resource updated.');
    }

    public function uploadChunk(Request $request, FreeResource $freeResource): JsonResponse
    {
        $validated = $request->validate([
            'upload_id' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'chunk_index' => ['required', 'integer', 'min:0'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:1000'],
            'original_name' => ['required', 'string', 'max:255'],
            'chunk' => ['required', 'file', 'max:20480'],
        ]);

        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];
        $uploadId = (string) $validated['upload_id'];

        $chunkDir = storage_path("app/private/upload-chunks/free_{$freeResource->id}_{$uploadId}");
        File::ensureDirectoryExists($chunkDir);

        $request->file('chunk')->move($chunkDir, "chunk_{$chunkIndex}");

        if ($chunkIndex < $totalChunks - 1) {
            return response()->json([
                'status' => 'uploading',
                'chunk_index' => $chunkIndex,
            ]);
        }

        $tmpDir = storage_path('app/private/upload-tmp');
        File::ensureDirectoryExists($tmpDir);

        $extension = strtolower(pathinfo((string) $validated['original_name'], PATHINFO_EXTENSION));
        $safeExt = $extension !== '' ? '.'.preg_replace('/[^a-z0-9]/i', '', $extension) : '';
        $storedName = Str::random(40).$safeExt;
        $assembledPath = "{$tmpDir}/{$storedName}";
        $targetPath = "free-resources/{$storedName}";

        $output = fopen($assembledPath, 'wb');
        if ($output === false) {
            return response()->json(['message' => 'Unable to assemble uploaded file.'], 500);
        }

        try {
            for ($i = 0; $i < $totalChunks; $i++) {
                $partPath = "{$chunkDir}/chunk_{$i}";
                if (! is_file($partPath)) {
                    fclose($output);
                    File::delete($assembledPath);

                    return response()->json(['message' => "Missing upload chunk {$i}."], 422);
                }

                $input = fopen($partPath, 'rb');
                if ($input !== false) {
                    stream_copy_to_stream($input, $output);
                    fclose($input);
                }
            }
        } finally {
            if (is_resource($output)) {
                fclose($output);
            }
            File::deleteDirectory($chunkDir);
        }

        $freeResource->update([
            'upload_status' => 'processing',
            'upload_error' => null,
        ]);

        $disk = (string) config('filesystems.materials_disk', 'local');
        $previousFilePath = $freeResource->file_path;

        dispatch(function () use ($freeResource, $assembledPath, $targetPath, $disk, $previousFilePath): void {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }

            try {
                $stream = fopen($assembledPath, 'rb');
                if ($stream === false) {
                    throw new \RuntimeException('Failed to open assembled upload file.');
                }

                $written = Storage::disk($disk)->writeStream($targetPath, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }

                if ($written === false) {
                    throw new \RuntimeException("Failed to write file to {$disk} disk.");
                }

                if ($previousFilePath !== null && $previousFilePath !== $targetPath) {
                    $this->deleteStoredFile($previousFilePath);
                }

                $freeResource->update([
                    'file_path' => $targetPath,
                    'upload_status' => 'ready',
                    'upload_error' => null,
                ]);
            } catch (Throwable $exception) {
                Log::error('Background free resource upload failed', [
                    'free_resource_id' => $freeResource->id,
                    'error' => $exception->getMessage(),
                ]);

                $freeResource->update([
                    'upload_status' => 'failed',
                    'upload_error' => $exception->getMessage(),
                ]);
            } finally {
                File::delete($assembledPath);
            }
        })->afterResponse();

        return response()->json([
            'status' => 'processing',
            'free_resource_id' => $freeResource->id,
        ]);
    }

    public function uploadStatus(FreeResource $freeResource): JsonResponse
    {
        return response()->json([
            'id' => $freeResource->id,
            'upload_status' => $freeResource->upload_status,
            'upload_error' => $freeResource->upload_error,
            'file_path' => $freeResource->file_path,
        ]);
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
