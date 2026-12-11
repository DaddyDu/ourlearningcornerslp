<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Parent\SubmitScreeningRequest;
use App\Models\Enrollment;
use App\Notifications\ScreeningSubmittedNotification;
use App\Services\EnrollmentStateService;
use Illuminate\Http\RedirectResponse;

class ScreeningSubmissionController extends Controller
{
    public function store(
        SubmitScreeningRequest $request,
        Enrollment $enrollment,
        EnrollmentStateService $enrollmentStateService,
    ): RedirectResponse {
        /** @var array<int, array{question_id: int|string, value?: string|null}> $rawAnswers */
        $rawAnswers = $request->validated('answers');
        $disk = (string) config('filesystems.materials_disk', 'local');

        $answers = [];
        foreach ($rawAnswers as $index => $item) {
            $questionId = (int) $item['question_id'];
            $value = trim((string) ($item['value'] ?? ''));

            if ($request->hasFile("answers.{$index}.file")) {
                $stored = $request->file("answers.{$index}.file")?->store("screening-responses/{$enrollment->id}", $disk);
                if ($stored !== null && $stored !== false) {
                    $value = $stored;
                }
            }

            $answers[] = [
                'question_id' => $questionId,
                'value' => $value,
            ];
        }

        $enrollmentStateService->submitScreening($enrollment, $answers);

        $enrollment->load(['user', 'workshop']);
        $enrollment->user->notify(new ScreeningSubmittedNotification($enrollment));

        return redirect()
            ->route('dashboard', ['enrollment' => $enrollment->id])
            ->with('status', "Thank you for completing the screening form! We'll review your responses and assign you to a group soon.");
    }
}
