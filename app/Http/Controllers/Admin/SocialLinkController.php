<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SocialLink;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SocialLinkController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'string', 'max:100'],
            'label' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:1000'],
        ]);

        $socialLink = SocialLink::query()->create([
            'platform' => $validated['platform'],
            'label' => $validated['label'],
            'url' => $validated['url'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        ActivityLogger::log('social_links', 'created', "Added social link {$socialLink->platform} ({$socialLink->label})", $socialLink);

        return back()->with('status', 'Social media link added.');
    }

    public function update(Request $request, SocialLink $socialLink): RedirectResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'string', 'max:100'],
            'label' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:1000'],
        ]);

        $socialLink->update([
            'platform' => $validated['platform'],
            'label' => $validated['label'],
            'url' => $validated['url'],
            'is_active' => (bool) ($validated['is_active'] ?? $socialLink->is_active),
            'sort_order' => (int) ($validated['sort_order'] ?? $socialLink->sort_order),
        ]);

        ActivityLogger::log('social_links', 'updated', "Updated social link {$socialLink->platform} ({$socialLink->label})", $socialLink);

        return back()->with('status', 'Social media link updated.');
    }

    public function destroy(SocialLink $socialLink): RedirectResponse
    {
        $label = "{$socialLink->platform} ({$socialLink->label})";

        ActivityLogger::log('social_links', 'deleted', "Deleted social link {$label}", $socialLink);

        $socialLink->delete();

        return back()->with('status', 'Social media link removed.');
    }
}
