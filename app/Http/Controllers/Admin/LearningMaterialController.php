<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LearningMaterialType;
use App\Enums\OnboardingStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLearningMaterialRequest;
use App\Http\Requests\Admin\UpdateLearningMaterialRequest;
use App\Models\Enrollment;
use App\Models\LearningMaterial;
use App\Notifications\RecordingPublishedNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class LearningMaterialController extends Controller
{
    public function store(StoreLearningMaterialRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $filePath = null;
        $disk = (string) config('filesystems.materials_disk', 'local');
        $hasPendingFile = $request->boolean('has_pending_file');

        if ($request->hasFile('file')) {
            $filePath = $request->file('file')?->store('materials', $disk);
        }

        $material = LearningMaterial::query()->create([
            'workshop_id' => $validated['workshop_id'],
            'workshop_group_id' => $validated['workshop_group_id'] ?? null,
            'type' => $validated['type'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'file_path' => $filePath,
            'external_url' => $validated['external_url'] ?? null,
            'is_published' => (bool) ($validated['is_published'] ?? false),
            'upload_status' => $hasPendingFile ? 'uploading' : 'ready',
            'upload_error' => null,
        ]);

        if (! $hasPendingFile && $material->is_published && $material->type === LearningMaterialType::Recording) {
            $this->notifyRecordingPublished($material);
        }

        ActivityLogger::log('materials', 'created', "Added material {$material->title}", $material);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $material->id,
                'upload_status' => $material->upload_status,
            ], 201);
        }

        return back()->with('status', 'Learning material saved.');
    }

    public function update(UpdateLearningMaterialRequest $request, LearningMaterial $material): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $wasPublishedRecording = $material->is_published && $material->type === LearningMaterialType::Recording;

        $filePath = $material->file_path;
        $disk = (string) config('filesystems.materials_disk', 'local');
        $hasPendingFile = $request->boolean('has_pending_file');

        if ($request->hasFile('file')) {
            if ($filePath !== null) {
                Storage::disk($disk)->delete($filePath);
            }

            $filePath = $request->file('file')?->store('materials', $disk);
        }

        $material->update([
            'workshop_group_id' => $validated['workshop_group_id'] ?? null,
            'type' => $validated['type'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'file_path' => $filePath,
            'external_url' => $validated['external_url'] ?? null,
            'is_published' => (bool) ($validated['is_published'] ?? false),
            'upload_status' => $hasPendingFile ? 'uploading' : 'ready',
            'upload_error' => null,
        ]);

        if (! $hasPendingFile && ! $wasPublishedRecording && $material->is_published && $material->type === LearningMaterialType::Recording) {
            $this->notifyRecordingPublished($material);
        }

        ActivityLogger::log('materials', 'updated', "Updated material {$material->title}", $material);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $material->id,
                'upload_status' => $material->upload_status,
            ]);
        }

        return back()->with('status', 'Learning material updated.');
    }

    public function uploadChunk(Request $request, LearningMaterial $material): JsonResponse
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

        $chunkDir = storage_path("app/private/upload-chunks/{$material->id}_{$uploadId}");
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
        $targetPath = "materials/{$storedName}";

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

        $material->update([
            'upload_status' => 'processing',
            'upload_error' => null,
        ]);

        $disk = (string) config('filesystems.materials_disk', 'local');
        $previousFilePath = $material->file_path;
        $shouldNotifyRecording = $material->is_published
            && $material->type === LearningMaterialType::Recording
            && $previousFilePath === null;

        dispatch(function () use ($material, $assembledPath, $targetPath, $disk, $previousFilePath, $shouldNotifyRecording): void {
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
                    Storage::disk($disk)->delete($previousFilePath);
                    if ($disk !== 'local') {
                        Storage::disk('local')->delete($previousFilePath);
                    }
                }

                $material->update([
                    'file_path' => $targetPath,
                    'upload_status' => 'ready',
                    'upload_error' => null,
                ]);

                if ($shouldNotifyRecording) {
                    $this->notifyRecordingPublished($material->fresh());
                }
            } catch (Throwable $exception) {
                Log::error('Background material upload failed', [
                    'material_id' => $material->id,
                    'error' => $exception->getMessage(),
                ]);

                $material->update([
                    'upload_status' => 'failed',
                    'upload_error' => $exception->getMessage(),
                ]);
            } finally {
                File::delete($assembledPath);
            }
        })->afterResponse();

        return response()->json([
            'status' => 'processing',
            'material_id' => $material->id,
        ]);
    }

    public function uploadStatus(LearningMaterial $material): JsonResponse
    {
        return response()->json([
            'id' => $material->id,
            'upload_status' => $material->upload_status,
            'upload_error' => $material->upload_error,
            'file_path' => $material->file_path,
        ]);
    }

    public function destroy(LearningMaterial $material): RedirectResponse
    {
        $disk = (string) config('filesystems.materials_disk', 'local');

        if ($material->file_path !== null) {
            Storage::disk($disk)->delete($material->file_path);
        }

        $title = $material->title;
        ActivityLogger::log('materials', 'deleted', "Deleted material {$title}", $material);

        $material->delete();

        return back()->with('status', 'Learning material deleted.');
    }

    private function notifyRecordingPublished(LearningMaterial $material): void
    {
        $material->load('workshop');

        $enrollments = Enrollment::query()
            ->with('user')
            ->where('workshop_id', $material->workshop_id)
            ->where('onboarding_stage', OnboardingStage::GroupAssigned)
            ->when(
                $material->workshop_group_id !== null,
                fn ($query) => $query->where('workshop_group_id', $material->workshop_group_id),
            )
            ->get();

        foreach ($enrollments as $enrollment) {
            $enrollment->user->notify(new RecordingPublishedNotification(
                workshopTitle: $material->workshop->title,
                recordingTitle: $material->title,
            ));
        }
    }
}
