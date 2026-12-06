<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\FreeResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FreeResourceController extends Controller
{
    public function index(): Response
    {
        $resources = FreeResource::query()
            ->published()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (FreeResource $resource): array => [
                'id' => $resource->id,
                'type' => $resource->type,
                'title' => $resource->title,
                'description' => $resource->description,
                'button_label' => $resource->button_label,
                'external_url' => $resource->external_url,
                'stream_url' => $resource->file_path !== null
                    ? route('free-resources.file', ['freeResource' => $resource, 'inline' => 1])
                    : null,
                'download_url' => $resource->file_path !== null
                    ? route('free-resources.file', $resource)
                    : null,
            ])
            ->values();

        return Inertia::render('FreeResources', [
            'seminars' => $resources->where('type', FreeResource::TYPE_SEMINAR)->values()->all(),
            'printables' => $resources->where('type', FreeResource::TYPE_PRINTABLE)->values()->all(),
            'professionals' => $resources->where('type', FreeResource::TYPE_PROFESSIONAL)->values()->all(),
        ]);
    }

    public function file(Request $request, FreeResource $freeResource): StreamedResponse|BinaryFileResponse|RedirectResponse
    {
        abort_unless($freeResource->is_published, 404);

        if ($freeResource->file_path !== null) {
            $configuredDisk = (string) config('filesystems.materials_disk', 'local');
            $disk = Storage::disk($configuredDisk)->exists($freeResource->file_path)
                ? $configuredDisk
                : (Storage::disk('local')->exists($freeResource->file_path) ? 'local' : null);

            if ($disk !== null) {
                $extension = pathinfo($freeResource->file_path, PATHINFO_EXTENSION);
                $filename = Str::slug($freeResource->title).($extension !== '' ? ".{$extension}" : '');
                $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

                if ($disk === 'local') {
                    if ($request->boolean('inline')) {
                        return response()->file(Storage::disk($disk)->path($freeResource->file_path), [
                            'Content-Disposition' => "inline; filename=\"{$filename}\"",
                        ]);
                    }

                    return Storage::disk($disk)->download($freeResource->file_path, $filename);
                }

                return redirect()->away(Storage::disk($disk)->temporaryUrl(
                    $freeResource->file_path,
                    now()->addMinutes(15),
                    ['ResponseContentDisposition' => "{$disposition}; filename=\"{$filename}\""],
                ));
            }
        }

        if ($freeResource->external_url !== null) {
            return redirect()->away($freeResource->external_url);
        }

        abort(404);
    }
}
