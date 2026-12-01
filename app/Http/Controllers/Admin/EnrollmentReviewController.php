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
}
