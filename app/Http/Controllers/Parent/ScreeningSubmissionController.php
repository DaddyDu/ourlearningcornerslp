<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Parent\SubmitScreeningRequest;
use App\Models\Enrollment;
use App\Notifications\ScreeningSubmittedNotification;
use App\Services\EnrollmentStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    public function uploadChunk(Request $request, Enrollment $enrollment): JsonResponse
    {
        abort_unless($request->user()?->id === $enrollment->user_id, 403);

        $validated = $request->validate([
            'upload_id' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'chunk_index' => ['required', 'integer', 'min:0'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:500'],
            'original_name' => ['required', 'string', 'max:255'],
            'chunk' => ['required', 'file', 'max:20480'],
        ]);

        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];
        $uploadId = (string) $validated['upload_id'];

        $chunkDir = storage_path("app/private/upload-chunks/screening_{$enrollment->id}_{$uploadId}");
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
        $allowed = ['mp4', 'webm', 'mov', 'm4v', 'ogg', 'ogv', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (! in_array($extension, $allowed, true)) {
            File::deleteDirectory($chunkDir);

            return response()->json(['message' => 'Unsupported file type.'], 422);
        }

        $storedName = Str::random(40).".{$extension}";
        $assembledPath = "{$tmpDir}/{$storedName}";
        $targetPath = "screening-responses/{$enrollment->id}/{$storedName}";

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

        $disk = (string) config('filesystems.materials_disk', 'local');

        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }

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
        } finally {
            File::delete($assembledPath);
        }

        return response()->json([
            'status' => 'ready',
            'path' => $targetPath,
        ]);
    }
}
