<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialDownloadController extends Controller
{
    public function __invoke(Request $request, LearningMaterial $material): StreamedResponse|BinaryFileResponse|RedirectResponse
    {
        Gate::authorize('download', $material);

        if ($material->file_path !== null) {
            $configuredDisk = (string) config('filesystems.materials_disk', 'local');
            $disk = Storage::disk($configuredDisk)->exists($material->file_path)
                ? $configuredDisk
                : (Storage::disk('local')->exists($material->file_path) ? 'local' : null);

            if ($disk !== null) {
                $extension = pathinfo($material->file_path, PATHINFO_EXTENSION);
                $filename = Str::slug($material->title).($extension !== '' ? ".{$extension}" : '');
                $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

                if ($disk === 'local') {
                    if ($request->boolean('inline')) {
                        return response()->file(Storage::disk($disk)->path($material->file_path), [
                            'Content-Disposition' => "inline; filename=\"{$filename}\"",
                        ]);
                    }

                    return Storage::disk($disk)->download($material->file_path, $filename);
                }

                return redirect()->away(Storage::disk($disk)->temporaryUrl(
                    $material->file_path,
                    now()->addMinutes(15),
                    ['ResponseContentDisposition' => "{$disposition}; filename=\"{$filename}\""],
                ));
            }
        }

        if ($material->external_url !== null) {
            return redirect()->away($material->external_url);
        }

        abort(404);
    }
}
