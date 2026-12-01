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
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class LearningMaterialController extends Controller
{
    public function store(StoreLearningMaterialRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $filePath = null;
        $disk = (string) config('filesystems.materials_disk', 'local');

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
        ]);

        if ($material->is_published && $material->type === LearningMaterialType::Recording) {
            $this->notifyRecordingPublished($material);
        }

        ActivityLogger::log('materials', 'created', "Added material {$material->title}", $material);

        return back()->with('status', 'Learning material saved.');
    }

    public function update(UpdateLearningMaterialRequest $request, LearningMaterial $material): RedirectResponse
    {
        $validated = $request->validated();
        $wasPublishedRecording = $material->is_published && $material->type === LearningMaterialType::Recording;

        $filePath = $material->file_path;
        $disk = (string) config('filesystems.materials_disk', 'local');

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
        ]);

        if (! $wasPublishedRecording && $material->is_published && $material->type === LearningMaterialType::Recording) {
            $this->notifyRecordingPublished($material);
        }

        ActivityLogger::log('materials', 'updated', "Updated material {$material->title}", $material);

        return back()->with('status', 'Learning material updated.');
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
