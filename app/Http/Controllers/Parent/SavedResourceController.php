<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Models\SavedResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SavedResourceController extends Controller
{
    public function toggle(Request $request, LearningMaterial $material): RedirectResponse
    {
        Gate::authorize('toggleSave', $material);

        $existing = SavedResource::query()
            ->where('user_id', $request->user()->id)
            ->where('learning_material_id', $material->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $message = 'Removed from Saved Resources.';
        } else {
            SavedResource::query()->create([
                'user_id' => $request->user()->id,
                'learning_material_id' => $material->id,
            ]);
            $message = 'Saved to your Resources!';
        }

        return back()->with('status', $message);
    }
}
