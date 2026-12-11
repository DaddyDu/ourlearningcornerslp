<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignGroupRequest;
use App\Models\Enrollment;
use App\Models\User;
use App\Models\WorkshopGroup;
use App\Notifications\GroupAssignedNotification;
use App\Services\ActivityLogger;
use App\Services\EnrollmentStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EnrollmentReviewController extends Controller
{
    public function assignGroup(
        AssignGroupRequest $request,
        Enrollment $enrollment,
        EnrollmentStateService $enrollmentStateService,
    ): RedirectResponse {
        /** @var WorkshopGroup $group */
        $group = WorkshopGroup::query()->findOrFail($request->integer('workshop_group_id'));

        /** @var User $reviewer */
        $reviewer = $request->user();

        $assigned = $enrollmentStateService->assignGroup(
            enrollment: $enrollment,
            group: $group,
            reviewer: $reviewer,
            adminNotes: $request->input('admin_notes'),
            recordingAccessDays: $request->filled('recording_access_days')
                ? $request->integer('recording_access_days')
                : null,
        );

        $assigned->load(['user', 'workshop', 'group']);
        $assigned->user->notify(new GroupAssignedNotification($assigned));

        ActivityLogger::log(
            module: 'reviews',
            action: 'assigned',
            description: "Assigned {$assigned->user->name} to {$group->name} ({$assigned->workshop->title})",
            subject: $assigned,
        );

        return back()->with('status', "{$assigned->user->name} assigned to {$group->name}.");
    }

    public function screeningFile(Enrollment $enrollment, int $questionId): BinaryFileResponse|RedirectResponse
    {
        $enrollment->loadMissing('screeningResponse');
        $answers = $enrollment->screeningResponse->answers ?? [];

        $match = collect($answers)->first(fn (array $item): bool => (int) ($item['question_id'] ?? 0) === $questionId);
        $filePath = is_array($match) ? trim((string) ($match['value'] ?? '')) : '';

        if ($filePath === '') {
            abort(404);
        }

        $configuredDisk = (string) config('filesystems.materials_disk', 'local');
        $disk = Storage::disk($configuredDisk)->exists($filePath)
            ? $configuredDisk
            : (Storage::disk('local')->exists($filePath) ? 'local' : null);

        if ($disk === null) {
            abort(404);
        }

        if ($disk === 'local') {
            return response()->file(Storage::disk($disk)->path($filePath));
        }

        return redirect()->away(Storage::disk($disk)->temporaryUrl(
            $filePath,
            now()->addMinutes(15),
        ));
    }
}
